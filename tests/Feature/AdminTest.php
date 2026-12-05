<?php

namespace Tests\Feature;

use App\Enums\EditorialStatus;
use App\Enums\PublicationStatus;
use App\Models\AuditLog;
use App\Models\Question;
use App\Models\User;
use App\Models\UserAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function questionPayload($area, $topic, array $overrides = []): array
    {
        return array_replace_recursive([
            'area_id' => $area->id,
            'topic_id' => $topic->id,
            'statement' => '¿Cuál es la Ley de Salud Mental del Perú promulgada en 2019?',
            'explanation' => 'La Ley N.° 30947 es la Ley de Salud Mental.',
            'difficulty' => 'basico',
            'verification_status' => 'propia',
            'editorial_status' => 'aprobada',
            'alternatives' => [
                'A' => ['text' => 'Ley N.° 26842'],
                'B' => ['text' => 'Ley N.° 30947', 'justification' => ''],
                'C' => ['text' => 'Ley N.° 29414'],
                'D' => ['text' => ''],
                'E' => ['text' => ''],
            ],
            'correct' => 'B',
        ], $overrides);
    }

    public function test_admin_can_set_a_new_password_for_her(): void
    {
        $her = User::factory()->create();
        $this->actingAs($this->admin)->put(route('admin.users.password', $her), ['password' => 'nueva-clave-123'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('nueva-clave-123', $her->refresh()->password));

        $this->actingAs($this->admin)->put(route('admin.users.password', $her), ['password' => 'corta'])->assertSessionHasErrors('password');
        $this->actingAs($her)->put(route('admin.users.password', $this->admin), ['password' => 'hackeo-123456'])->assertForbidden();
    }

    public function test_every_admin_page_renders(): void
    {
        [$area, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic);

        foreach ([
            '/admin', '/admin/preguntas', '/admin/preguntas/crear', "/admin/preguntas/{$question->id}",
            "/admin/preguntas/{$question->id}/editar", '/admin/preguntas/importar', '/admin/catalogo',
            '/admin/areas/crear', "/admin/areas/{$area->id}/editar", '/admin/temas/crear', "/admin/temas/{$topic->id}/editar",
            '/admin/fuentes', '/admin/fuentes/crear', '/admin/usuarios', '/admin/auditoria',
        ] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_admin_creates_a_question_with_alternatives_and_audit_log(): void
    {
        [$area, $topic] = $this->makeCatalog();

        $this->actingAs($this->admin)
            ->post(route('admin.questions.store'), $this->questionPayload($area, $topic))
            ->assertSessionHasNoErrors();

        $question = Question::with('alternatives')->first();
        $this->assertNotNull($question);
        $this->assertCount(3, $question->alternatives);
        $this->assertSame('B', $question->alternatives->firstWhere('is_correct', true)->label);
        $this->assertSame(PublicationStatus::Unpublished, $question->publication_status);
        $this->assertNotEmpty($question->uuid);
        $this->assertTrue(AuditLog::where('action', 'pregunta.crear')->exists());
    }

    public function test_question_validation_rules(): void
    {
        [$area, $topic] = $this->makeCatalog();

        // Una sola alternativa
        $this->actingAs($this->admin)->post(route('admin.questions.store'), $this->questionPayload($area, $topic, [
            'alternatives' => ['B' => ['text' => ''], 'C' => ['text' => '']],
            'correct' => 'A',
        ]))->assertSessionHasErrors('alternatives');

        // La correcta está vacía
        $this->actingAs($this->admin)->post(route('admin.questions.store'), $this->questionPayload($area, $topic, [
            'correct' => 'D',
        ]))->assertSessionHasErrors('correct');

        // Oficial sin fuente
        $this->actingAs($this->admin)->post(route('admin.questions.store'), $this->questionPayload($area, $topic, [
            'verification_status' => 'oficial_verificada',
        ]))->assertSessionHasErrors('source_id');

        // Tema de otra área
        [$otherArea] = [\App\Models\Area::create(['name' => 'Otra', 'slug' => 'otra'])];
        $this->actingAs($this->admin)->post(route('admin.questions.store'), $this->questionPayload($otherArea, $topic))
            ->assertSessionHasErrors('topic_id');

        $this->assertSame(0, Question::count());
    }

    public function test_publication_requires_approval_and_explanation(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic, published: false);
        $question->update(['explanation' => null]);

        $this->actingAs($this->admin)->post(route('admin.questions.publish', $question))->assertSessionHas('error');
        $this->assertFalse($question->fresh()->isPublished());

        $question->update(['explanation' => 'Explicación revisada.', 'editorial_status' => EditorialStatus::Approved]);
        $this->actingAs($this->admin)->post(route('admin.questions.publish', $question))->assertSessionHas('success');
        $this->assertTrue($question->fresh()->isPublished());
    }

    public function test_editing_content_creates_a_new_version_and_unpublishes_if_rules_break(): void
    {
        [$area, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic, 'A');

        $this->actingAs($this->admin)->put(route('admin.questions.update', $question), $this->questionPayload($area, $topic, [
            'editorial_status' => 'en_revision',
        ]))->assertSessionHas('warning');

        $question->refresh();
        $this->assertSame(2, $question->version);
        $this->assertSame(PublicationStatus::Unpublished, $question->publication_status);
    }

    public function test_questions_with_answers_are_archived_instead_of_deleted(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic);
        $student = User::factory()->create();
        $this->actingAs($student)->post(route('practice.answer', $question->uuid), ['alternative_id' => $question->alternatives->first()->id]);

        $this->actingAs($this->admin)->delete(route('admin.questions.destroy', $question))->assertSessionHas('warning');

        $this->assertSame(PublicationStatus::Archived, $question->fresh()->publication_status);
        $this->assertSame(1, UserAnswer::count());

        $unused = $this->makeQuestion($topic);
        $this->actingAs($this->admin)->delete(route('admin.questions.destroy', $unused))->assertSessionHas('success');
        $this->assertNull(Question::find($unused->id));
    }

    public function test_csv_import_validates_then_imports_as_in_review(): void
    {
        [$area] = $this->makeCatalog();

        $bad = "area;tema;dificultad;enunciado;a;b;correcta;explicacion\n"
            ."Área inexistente;Tema;básico;¿Pregunta uno de prueba?;Sí;No;A;Porque sí\n"
            ."Salud mental;Normativa;facil;¿Pregunta dos de prueba?;Sí;No;C;Porque no\n";

        $this->actingAs($this->admin)->post(route('admin.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('malo.csv', $bad),
        ])->assertRedirect(route('admin.import.index'));

        $report = session('question_import');
        $this->assertCount(2, $report['errors']);
        $this->actingAs($this->admin)->post(route('admin.import.confirm'))->assertSessionHas('error');
        $this->assertSame(0, Question::count());

        $good = "\xEF\xBB\xBFarea;tema;subtema;dificultad;enunciado;a;b;c;correcta;explicacion;fuente\n"
            ."Salud mental;Normativa;Ley 30947;Básico;¿Qué ley regula la salud mental en el Perú?;Ley 26842;Ley 30947;Ley 29414;B;Es la Ley 30947.;Normativa MINSA\n"
            ."salud mental;Tema nuevo;;intermedio;¿Segunda pregunta importada de prueba?;Uno;Dos;;A;Explicación dos.;\n";

        $this->actingAs($this->admin)->post(route('admin.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('bueno.csv', $good),
        ]);
        $this->assertEmpty(session('question_import')['errors']);

        $this->actingAs($this->admin)->post(route('admin.import.confirm'))->assertSessionHas('success');

        $this->assertSame(2, Question::count());
        $first = Question::with(['alternatives', 'subtopic', 'source'])->orderBy('id')->first();
        $this->assertSame(EditorialStatus::InReview, $first->editorial_status);
        $this->assertSame(PublicationStatus::Unpublished, $first->publication_status);
        $this->assertSame('Ley 30947', $first->subtopic->name);
        $this->assertSame('Normativa MINSA', $first->source->title);
        $this->assertSame('B', $first->alternatives->firstWhere('is_correct', true)->label);
        $this->assertTrue($area->topics()->where('name', 'Tema nuevo')->exists());
    }

    public function test_csv_template_downloads(): void
    {
        $this->actingAs($this->admin)->get(route('admin.import.template'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_admin_manages_users_but_cannot_demote_self(): void
    {
        $student = User::factory()->create();

        $this->actingAs($this->admin)->put(route('admin.users.update', $student), ['role' => 'premium', 'is_active' => '0'])
            ->assertSessionHas('success');
        $student->refresh();
        $this->assertSame('premium', $student->role->value);
        $this->assertFalse($student->is_active);
        $this->assertTrue(AuditLog::where('action', 'usuario.actualizar')->exists());

        $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), ['role' => 'student', 'is_active' => '1'])
            ->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_catalog_crud_and_protection(): void
    {
        $this->actingAs($this->admin)->post(route('admin.areas.store'), ['name' => 'Psicología clínica', 'is_active' => '1'])
            ->assertSessionHas('success');
        $area = \App\Models\Area::where('name', 'Psicología clínica')->first();
        $this->assertSame('psicologia-clinica', $area->slug);

        $this->actingAs($this->admin)->post(route('admin.topics.store'), ['area_id' => $area->id, 'name' => 'Psicopatología'])
            ->assertSessionHas('success');
        $topic = $area->topics()->first();

        $this->actingAs($this->admin)->post(route('admin.topics.store'), ['area_id' => $area->id, 'parent_id' => $topic->id, 'name' => 'Trastornos de ansiedad'])
            ->assertSessionHas('success');

        // No se puede eliminar un área con temas
        $this->actingAs($this->admin)->delete(route('admin.areas.destroy', $area))->assertSessionHas('error');
        $this->assertNotNull($area->fresh());
    }

    public function test_seeders_load_catalog_and_demo_questions(): void
    {
        $this->seed();

        $this->assertSame(10, \App\Models\Area::count());
        $this->assertGreaterThanOrEqual(15, Question::published()->count());
        foreach (Question::with('alternatives')->get() as $q) {
            $this->assertSame([], $q->publicationBlockers(), "Pregunta {$q->id} no cumple las reglas");
        }
    }
}
