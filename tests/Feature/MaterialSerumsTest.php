<?php

namespace Tests\Feature;

use App\Enums\VerificationStatus;
use App\Models\Exam;
use App\Models\Question;
use App\Models\User;
use App\Support\OfficialKey;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\MaterialSerumsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class MaterialSerumsTest extends TestCase
{
    use RefreshDatabase;

    private function seedMaterial(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->seed(MaterialSerumsSeeder::class);
    }

    public function test_seeder_loads_both_minsa_exams_and_the_ai_bank_without_duplicates(): void
    {
        $this->seedMaterial();
        $this->seed(MaterialSerumsSeeder::class); // segunda vez: no duplica

        $this->assertSame(400, Question::count());
        $this->assertSame(400, Question::published()->count());

        foreach (['2025-I', '2025-II'] as $call) {
            $exam = Exam::where('call', $call)->firstOrFail();
            $this->assertTrue($exam->is_published);
            $this->assertSame(VerificationStatus::OfficialVerified, $exam->verification_status);
            $this->assertSame(100, $exam->questions()->count());
            $this->assertSame(range(1, 100), $exam->questions()->pluck('exam_question.position')->map(fn ($p) => (int) $p)->all());
        }

        $first = Exam::where('call', '2025-I')->first()->questions()->first();
        $this->assertStringStartsWith('Para elaborar los planos', $first->statement);
        $this->assertStringNotContainsString(OfficialKey::PROPOSED_NOTE, $first->explanation);
        // Clave oficial MINSA 2025-I, pregunta 1: D.
        $this->assertSame(['D'], $first->alternatives()->where('is_correct', true)->pluck('label')->all());
        $this->assertSame([], $first->publicationBlockers());
        // Solo las 200 preguntas MINSA son oficiales y todas tienen fuente; el balotario IA es «Verificada» (no oficial).
        $official = Question::where('verification_status', VerificationStatus::OfficialVerified);
        $this->assertSame(200, $official->count());
        $this->assertSame(0, (clone $official)->whereNull('source_id')->count());
        $this->assertSame(200, Question::where('verification_status', VerificationStatus::Verified)->count());
    }

    public function test_seeder_marks_an_unverified_ai_bank_as_verified(): void
    {
        $this->seedMaterial();
        Question::where('verification_status', VerificationStatus::Verified)
            ->update(['verification_status' => VerificationStatus::Unverified->value]);

        $this->seed(MaterialSerumsSeeder::class);

        $this->assertSame(0, Question::where('verification_status', VerificationStatus::Unverified)->count());
        $this->assertSame(200, Question::where('verification_status', VerificationStatus::Verified)->count());
    }

    public function test_seeder_upgrades_questions_installed_with_the_proposed_key(): void
    {
        $this->seedMaterial();
        $exam = Exam::where('call', '2025-I')->firstOrFail();

        // Simula una instalación anterior: pregunta 1 con la clave propuesta (A) y el aviso.
        $old = $exam->questions()->with('alternatives')->first();
        $old->alternatives()->update(['is_correct' => false]);
        $old->alternatives->firstWhere('label', 'A')->forceFill(['is_correct' => true])->save();
        $old->forceFill([
            'verification_status' => VerificationStatus::Unverified,
            'explanation' => OfficialKey::proposedExplanation('Texto anterior.', true),
        ])->save();

        // Una pregunta ya verificada y editada a mano no se toca.
        $edited = $exam->questions()->get()[2];
        $edited->forceFill(['explanation' => 'Editada por el administrador.'])->save();

        $this->seed(MaterialSerumsSeeder::class);

        $old->refresh()->load('alternatives');
        $this->assertSame(VerificationStatus::OfficialVerified, $old->verification_status);
        $this->assertSame(['D'], $old->alternatives->where('is_correct', true)->pluck('label')->values()->all());
        $this->assertStringContainsString('zona de selección', $old->explanation);
        $this->assertSame(2, $old->version);
        $this->assertSame('Editada por el administrador.', $edited->refresh()->explanation);
        $this->assertSame(400, Question::count());
    }

    public function test_student_can_take_the_official_exam_as_a_simulation(): void
    {
        $this->seedMaterial();
        $student = User::factory()->create();
        $exam = Exam::where('call', '2025-II')->firstOrFail();

        $this->actingAs($student)->get(route('exams.show', $exam))->assertOk()->assertSee('SERUMS 2025-II');
    }

    public function test_parse_keys_accepts_common_formats(): void
    {
        $this->assertSame([1 => 'A', 2 => 'C', 3 => 'D'], OfficialKey::parseKeys('a c d', 3));
        $this->assertSame([1 => 'B', 2 => 'D', 3 => 'A'], OfficialKey::parseKeys('1-B, 2-D, 3-A', 3));
        $this->assertSame([1 => 'B', 2 => 'D', 3 => 'A'], OfficialKey::parseKeys("3) A\n1) B\n2) D", 3));

        $this->expectException(InvalidArgumentException::class);
        OfficialKey::parseKeys('ABCD', 5);
    }

    public function test_applying_the_official_key_corrects_and_verifies(): void
    {
        $this->seedMaterial();
        $exam = Exam::where('call', '2025-I')->firstOrFail();
        $proposed = $exam->questions()->with('alternatives')->get()
            ->map(fn (Question $q) => $q->alternatives->firstWhere('is_correct', true)->label)->all();

        // Clave "oficial" de prueba: igual a la propuesta salvo en la pregunta 2.
        $official = $proposed;
        $official[1] = $proposed[1] === 'A' ? 'B' : 'A';
        $keys = array_combine(range(1, 100), $official);

        $preview = app(OfficialKey::class)->apply('2025-I', $keys, dryRun: true);
        $this->assertSame(99, $preview['confirmed']);
        $this->assertSame(2, $preview['changed'][0]['n']);
        $second = $exam->questions()->get()[1];
        $this->assertSame($proposed[1], $second->alternatives()->where('is_correct', true)->value('label')); // sin guardar

        $this->artisan('serums:clave', ['convocatoria' => '2025-i', 'claves' => implode('', $official)])
            ->expectsOutputToContain('Coinciden: 99')
            ->assertSuccessful();

        $exam->refresh();
        $this->assertSame(VerificationStatus::OfficialVerified, $exam->verification_status);
        $questions = $exam->questions()->with('alternatives')->get();
        $this->assertTrue($questions->every(fn ($q) => $q->verification_status === VerificationStatus::OfficialVerified));

        $changed = $questions[1];
        $this->assertSame($official[1], $changed->alternatives->firstWhere('is_correct', true)->label);
        $this->assertSame(1, $changed->alternatives->where('is_correct', true)->count());
        $this->assertStringContainsString(OfficialKey::REWRITE_NOTE, $changed->explanation);
        $this->assertSame(2, $changed->version);

        $kept = $questions[0];
        $this->assertStringContainsString('confirmada con la clave oficial', $kept->explanation);
        $this->assertStringNotContainsString(OfficialKey::PROPOSED_NOTE, $kept->explanation);
    }

    public function test_command_rejects_incomplete_keys(): void
    {
        $this->seedMaterial();
        $this->artisan('serums:clave', ['convocatoria' => '2025-II', 'claves' => 'ABCD'])
            ->expectsOutputToContain('Se esperaban 100')
            ->assertFailed();
    }
}
