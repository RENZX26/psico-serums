<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Exam;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminExamTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_exam_attaches_orders_and_publishes(): void
    {
        $admin = User::factory()->admin()->create();
        [, $topic] = $this->makeCatalog();
        $q1 = $this->makeQuestion($topic);
        $q2 = $this->makeQuestion($topic);

        $this->actingAs($admin)->get('/admin/examenes')->assertOk();
        $this->actingAs($admin)->get('/admin/examenes/crear')->assertOk();

        $this->actingAs($admin)->post(route('admin.exams.store'), [
            'title' => 'SERUMS 2025-I recopilado', 'year' => 2025, 'call' => '2025-I', 'career' => 'Psicología',
            'document_type' => 'recopilado', 'verification_status' => 'no_verificada',
        ])->assertSessionHasNoErrors();

        $exam = Exam::firstOrFail();
        $this->assertSame('serums-2025-i-recopilado', $exam->slug);
        $this->assertFalse($exam->is_published);

        // Sin preguntas no se puede publicar
        $this->actingAs($admin)->post(route('admin.exams.publish', $exam))->assertSessionHas('error');

        $this->actingAs($admin)->post(route('admin.exams.attach', $exam), ['question_ids' => [$q1->id, $q2->id]])->assertSessionHas('success');
        $this->assertSame([$q1->id, $q2->id], $exam->questions()->pluck('questions.id')->all());

        $this->actingAs($admin)->post(route('admin.exams.move', [$exam, $q2]), ['direction' => 'up']);
        $this->assertSame([$q2->id, $q1->id], $exam->questions()->pluck('questions.id')->all());

        $this->actingAs($admin)->get(route('admin.exams.show', ['exam' => $exam, 'q' => 'a']))->assertOk();

        $this->actingAs($admin)->post(route('admin.exams.publish', $exam))->assertSessionHas('success');
        $this->assertTrue($exam->fresh()->is_published);
        $this->assertTrue(AuditLog::where('action', 'examen.publicar')->exists());
    }

    public function test_official_exam_requires_source_and_document_requires_authorization(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $base = ['title' => 'Examen oficial 2023', 'career' => 'Psicología', 'document_type' => 'examen_oficial', 'verification_status' => 'oficial_verificada'];

        $this->actingAs($admin)->post(route('admin.exams.store'), $base)->assertSessionHasErrors('source_id');

        $source = Source::create(['title' => 'Publicación oficial', 'type' => 'examen_oficial']);
        $pdf = UploadedFile::fake()->create('examen.pdf', 100, 'application/pdf');

        $this->actingAs($admin)->post(route('admin.exams.store'), $base + ['source_id' => $source->id, 'document' => $pdf])
            ->assertSessionHasErrors('document_authorized');

        $this->actingAs($admin)->post(route('admin.exams.store'), $base + ['source_id' => $source->id, 'document' => $pdf, 'document_authorized' => '1'])
            ->assertSessionHasNoErrors();

        $exam = Exam::firstOrFail();
        $this->assertNotNull($exam->document_path);
        Storage::disk('local')->assertExists($exam->document_path);

        // Solo usuarios con sesión y solo si está publicada.
        $student = User::factory()->create();
        $this->post('/salir');
        $this->get(route('exams.document', $exam))->assertRedirect(route('login'));
        $this->actingAs($student)->get(route('exams.document', $exam))->assertNotFound();
        $this->actingAs($admin)->get(route('exams.document', $exam))->assertOk();
    }

    public function test_exams_with_attempts_are_unpublished_instead_of_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        [, $topic] = $this->makeCatalog();
        $q = $this->makeQuestion($topic);
        $exam = Exam::create(['title' => 'Demo', 'document_type' => 'simulacro_propio', 'verification_status' => 'propia']);
        $exam->slug = 'demo';
        $exam->is_published = true;
        $exam->save();
        $exam->questions()->attach($q->id, ['position' => 1]);

        $student = User::factory()->create();
        $this->actingAs($student)->post(route('simulations.store'), ['kind' => 'examen', 'exam_id' => $exam->id]);

        $this->actingAs($admin)->delete(route('admin.exams.destroy', $exam))->assertSessionHas('warning');
        $this->assertNotNull($exam->fresh());
        $this->assertFalse($exam->fresh()->is_published);

        // Una pregunta usada en un examen o simulacro se archiva al intentar borrarla.
        $this->actingAs($admin)->delete(route('admin.questions.destroy', $q))->assertSessionHas('warning');
        $this->assertNotNull($q->fresh());
    }
}
