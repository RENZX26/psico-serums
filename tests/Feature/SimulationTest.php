<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\SimulationAttempt;
use App\Models\User;
use App\Models\UserAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulationTest extends TestCase
{
    use RefreshDatabase;

    private function startGeneral(User $user, int $count = 5, int $minutes = 10): SimulationAttempt
    {
        $this->actingAs($user)->post(route('simulations.store'), [
            'kind' => 'general', 'count' => $count, 'minutes' => $minutes, 'shuffle_alternatives' => '1',
        ])->assertSessionHasNoErrors();

        return SimulationAttempt::latest('id')->firstOrFail();
    }

    public function test_simulation_pages_render(): void
    {
        [, $topic] = $this->makeCatalog();
        $this->makeQuestion($topic);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/simulacros')->assertOk()->assertSee('Simulacros');
        $this->actingAs($user)->get('/simulacros/nuevo')->assertOk()->assertSee('Configura tu simulacro');
    }

    public function test_a_student_takes_and_submits_a_simulation_with_correct_scoring(): void
    {
        config(['serums.simulation.points_correct' => 2, 'serums.simulation.points_incorrect' => -0.5]);
        [, $topic] = $this->makeCatalog();
        foreach (range(1, 3) as $i) {
            $this->makeQuestion($topic, 'B');
        }
        $draft = $this->makeQuestion($topic, 'B', published: false);
        $user = User::factory()->create();

        $attempt = $this->startGeneral($user);
        $this->assertSame(3, $attempt->total, 'Usa las 3 disponibles aunque se pidan 5');
        $this->assertFalse($attempt->items->pluck('question_id')->contains($draft->id), 'No debe incluir preguntas sin publicar');

        $page = $this->actingAs($user)->get(route('simulations.show', $attempt))->assertOk();
        // Las respuestas y explicaciones no se muestran durante el simulacro.
        $page->assertDontSee('Explicación:')->assertDontSee('· Correcta');

        [$first, $second] = $attempt->items->values();
        $correctId = fn ($item) => collect($item->question_snapshot['alternatives'])->firstWhere('is_correct', true)['id'];
        $wrongId = fn ($item) => collect($item->question_snapshot['alternatives'])->firstWhere('is_correct', false)['id'];

        // Guardado por AJAX
        $this->actingAs($user)->postJson(route('simulations.item', [$attempt, $first]), ['alternative_id' => $correctId($first)])
            ->assertOk()->assertJson(['ok' => true, 'answered' => 1]);
        $this->actingAs($user)->postJson(route('simulations.item', [$attempt, $first]), ['flagged' => true])->assertOk();
        $this->assertTrue($first->fresh()->flagged);

        // La segunda llega con el formulario de entrega; la tercera queda sin responder.
        $this->actingAs($user)->post(route('simulations.submit', $attempt), [
            'answers' => [$second->id => $wrongId($second)],
        ])->assertRedirect(route('simulations.results', $attempt));

        $attempt->refresh();
        $this->assertTrue($attempt->isFinished());
        $this->assertFalse($attempt->auto_submitted);
        $this->assertSame(1, $attempt->correct_count);
        $this->assertSame(1, $attempt->incorrect_count);
        $this->assertSame(1, $attempt->unanswered_count);
        $this->assertSame(1.5, $attempt->score);      // 2 - 0.5
        $this->assertSame(6.0, $attempt->max_score);  // 3 × 2

        // Las respuestas pasan a las estadísticas como modo simulacro.
        $this->assertSame(2, UserAnswer::where('user_id', $user->id)->where('mode', 'simulacro')->count());

        $this->actingAs($user)->get(route('simulations.results', $attempt))
            ->assertOk()
            ->assertSee('Resultado por área')
            ->assertSee('Explicación:');

        // No se puede volver a entregar ni cambiar respuestas.
        $this->actingAs($user)->postJson(route('simulations.item', [$attempt, $first]), ['alternative_id' => $wrongId($first)])
            ->assertStatus(422);
        $this->actingAs($user)->post(route('simulations.submit', $attempt));
        $this->assertSame(1, $attempt->fresh()->correct_count);
    }

    public function test_the_server_rejects_answers_after_time_and_auto_submits(): void
    {
        [, $topic] = $this->makeCatalog();
        $this->makeQuestion($topic);
        $this->makeQuestion($topic);
        $user = User::factory()->create();
        $attempt = $this->startGeneral($user, 5, 1);
        $item = $attempt->items->first();
        $altId = $item->alternative_order[0];

        $this->travel(2)->minutes();

        $this->actingAs($user)->postJson(route('simulations.item', [$attempt, $item]), ['alternative_id' => $altId])
            ->assertStatus(422)->assertJson(['expired' => true]);

        // Una respuesta enviada fuera de tiempo con el formulario tampoco cuenta.
        $this->actingAs($user)->post(route('simulations.submit', $attempt), ['answers' => [$item->id => $altId]]);

        $attempt->refresh();
        $this->assertTrue($attempt->isFinished());
        $this->assertTrue($attempt->auto_submitted);
        $this->assertSame(2, $attempt->unanswered_count);
        $this->assertSame(60, $attempt->time_used_seconds);
    }

    public function test_opening_an_expired_attempt_closes_it(): void
    {
        [, $topic] = $this->makeCatalog();
        $this->makeQuestion($topic);
        $user = User::factory()->create();
        $attempt = $this->startGeneral($user, 5, 1);

        $this->travel(5)->minutes();

        $this->actingAs($user)->get(route('simulations.show', $attempt))->assertRedirect(route('simulations.results', $attempt));
        $this->assertTrue($attempt->fresh()->auto_submitted);
    }

    public function test_scheduled_command_closes_expired_attempts(): void
    {
        [, $topic] = $this->makeCatalog();
        $this->makeQuestion($topic);
        $user = User::factory()->create();
        $attempt = $this->startGeneral($user, 5, 1);

        $this->travel(3)->minutes();
        $this->artisan('simulacros:cerrar-vencidos')->assertSuccessful();

        $this->assertTrue($attempt->fresh()->isFinished());
    }

    public function test_only_one_attempt_in_progress_and_owner_only(): void
    {
        [, $topic] = $this->makeCatalog();
        $this->makeQuestion($topic);
        $user = User::factory()->create();
        $attempt = $this->startGeneral($user, 5);

        $this->actingAs($user)->post(route('simulations.store'), ['kind' => 'general', 'count' => 5, 'minutes' => 5])
            ->assertRedirect(route('simulations.show', $attempt));
        $this->assertSame(1, SimulationAttempt::count());

        $other = User::factory()->create();
        $this->actingAs($other)->get(route('simulations.show', $attempt))->assertNotFound();
        $this->actingAs($other)->postJson(route('simulations.item', [$attempt, $attempt->items->first()]), ['flagged' => true])->assertNotFound();
        $this->actingAs($other)->post(route('simulations.submit', $attempt))->assertNotFound();
    }

    public function test_results_are_reproducible_after_the_question_is_edited(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic, 'A');
        $user = User::factory()->create();
        $attempt = $this->startGeneral($user, 5);
        $item = $attempt->items->first();
        $correct = $question->alternatives->firstWhere('label', 'A');

        $this->actingAs($user)->postJson(route('simulations.item', [$attempt, $item]), ['alternative_id' => $correct->id]);

        // El administrador cambia la clave antes de que el estudiante entregue.
        $question->alternatives()->update(['is_correct' => false]);
        $question->alternatives()->where('label', 'C')->update(['is_correct' => true]);

        $this->actingAs($user)->post(route('simulations.submit', $attempt));
        $this->assertSame(1, $attempt->fresh()->correct_count, 'Se califica con la versión que vio el estudiante');
    }

    public function test_area_simulation_requires_areas_and_uses_only_them(): void
    {
        [$area, $topic] = $this->makeCatalog();
        $other = \App\Models\Area::create(['name' => 'Otra área', 'slug' => 'otra-area']);
        $otherTopic = \App\Models\Topic::create(['area_id' => $other->id, 'name' => 'T', 'slug' => 't']);
        $this->makeQuestion($topic);
        $this->makeQuestion($otherTopic);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('simulations.store'), ['kind' => 'areas', 'count' => 5, 'minutes' => 5])
            ->assertSessionHasErrors('areas');

        $this->actingAs($user)->post(route('simulations.store'), ['kind' => 'areas', 'areas' => [$other->id], 'count' => 5, 'minutes' => 5]);
        $attempt = SimulationAttempt::firstOrFail();
        $this->assertSame(1, $attempt->total);
        $this->assertSame('Otra área', $attempt->items->first()->question_snapshot['area']);
    }

    public function test_exam_archive_and_full_exam_attempt(): void
    {
        [, $topic] = $this->makeCatalog();
        $q1 = $this->makeQuestion($topic);
        $q2 = $this->makeQuestion($topic);
        $draft = $this->makeQuestion($topic, published: false);
        $user = User::factory()->create();

        $exam = Exam::create(['title' => 'Examen 2024-I reconstruido', 'year' => 2024, 'document_type' => 'reconstruido', 'verification_status' => 'reconstruida', 'duration_minutes' => 30]);
        $exam->slug = 'examen-2024-i';
        $exam->save();
        $exam->questions()->attach([$q2->id => ['position' => 1], $q1->id => ['position' => 2], $draft->id => ['position' => 3]]);

        $this->actingAs($user)->get('/examenes')->assertOk()->assertDontSee('Examen 2024-I reconstruido');
        $this->actingAs($user)->get(route('exams.show', $exam))->assertNotFound();

        $exam->forceFill(['is_published' => true])->save();

        $this->actingAs($user)->get('/examenes')->assertOk()->assertSee('Examen 2024-I reconstruido');
        $this->actingAs($user)->get(route('exams.show', $exam))->assertOk()
            ->assertSee('Reconstruida')
            ->assertSee('no está verificada como oficial');

        $this->actingAs($user)->post(route('simulations.store'), ['kind' => 'examen', 'exam_id' => $exam->id]);
        $attempt = SimulationAttempt::firstOrFail();
        $this->assertSame($exam->id, $attempt->exam_id);
        $this->assertSame(30 * 60, $attempt->duration_seconds);
        $this->assertSame([$q2->id, $q1->id], $attempt->items->pluck('question_id')->all(), 'Respeta el orden y omite las no publicadas');

        // Práctica filtrada por examen
        $this->actingAs($user)->get(route('practice.index', ['exam' => $exam->id]))->assertOk()->assertSee($q1->shortStatement(180));
    }
}
