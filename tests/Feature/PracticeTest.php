<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PracticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_only_see_published_questions(): void
    {
        [, $topic] = $this->makeCatalog();
        $published = $this->makeQuestion($topic);
        $draft = $this->makeQuestion($topic, published: false);
        $student = User::factory()->create();

        $this->actingAs($student)->get('/preguntas')
            ->assertOk()
            ->assertSee($published->shortStatement(180))
            ->assertDontSee($draft->shortStatement(180));

        $this->actingAs($student)->get(route('practice.show', $published->uuid))->assertOk();
        $this->actingAs($student)->get(route('practice.show', $draft->uuid))->assertNotFound();
    }

    public function test_the_correct_answer_is_hidden_until_the_student_answers(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic);
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('practice.show', $question->uuid))
            ->assertOk()
            ->assertDontSee($question->explanation);
    }

    public function test_answering_records_result_snapshot_and_attempt_number(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic, 'B');
        $student = User::factory()->create();
        $wrong = $question->alternatives->firstWhere('label', 'A');
        $right = $question->alternatives->firstWhere('label', 'B');

        $response = $this->actingAs($student)
            ->post(route('practice.answer', $question->uuid), ['alternative_id' => $wrong->id]);

        $first = UserAnswer::first();
        $response->assertRedirect(route('practice.result', $first));
        $this->assertFalse($first->is_correct);
        $this->assertSame(1, $first->attempt_number);
        $this->assertSame('A', $first->selected_label);
        $this->assertSame($question->statement, $first->question_snapshot['statement']);

        $this->actingAs($student)->get(route('practice.result', $first))
            ->assertOk()
            ->assertSee('Respuesta incorrecta')
            ->assertSee($question->explanation);

        $this->actingAs($student)->post(route('practice.answer', $question->uuid), ['alternative_id' => $right->id]);
        $second = UserAnswer::latest('id')->first();
        $this->assertTrue($second->is_correct);
        $this->assertSame(2, $second->attempt_number);
    }

    public function test_an_alternative_from_another_question_is_rejected(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic);
        $other = $this->makeQuestion($topic);
        $student = User::factory()->create();

        $this->actingAs($student)
            ->post(route('practice.answer', $question->uuid), ['alternative_id' => $other->alternatives->first()->id])
            ->assertSessionHasErrors('alternative_id');

        $this->assertSame(0, UserAnswer::count());
    }

    public function test_a_student_cannot_see_another_students_result(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic);
        $ana = User::factory()->create();
        $luis = User::factory()->create();

        $this->actingAs($ana)->post(route('practice.answer', $question->uuid), ['alternative_id' => $question->alternatives->first()->id]);
        $answer = UserAnswer::first();

        $this->actingAs($luis)->get(route('practice.result', $answer))->assertNotFound();
    }

    public function test_history_is_preserved_when_the_question_is_edited_later(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic);
        $student = User::factory()->create();
        $original = $question->statement;

        $this->actingAs($student)->post(route('practice.answer', $question->uuid), ['alternative_id' => $question->alternatives->first()->id]);

        $question->update(['statement' => 'Enunciado corregido por el equipo editorial, versión dos.']);

        $answer = UserAnswer::first();
        $this->assertSame($original, $answer->fresh()->question_snapshot['statement']);
        $this->actingAs($student)->get(route('practice.result', $answer))->assertSee($original);
    }

    public function test_filter_by_incorrect_uses_the_last_attempt(): void
    {
        [, $topic] = $this->makeCatalog();
        $fixed = $this->makeQuestion($topic, 'A');
        $stillWrong = $this->makeQuestion($topic, 'A');
        $student = User::factory()->create();

        $wrongFixed = $fixed->alternatives->firstWhere('label', 'C')->id;
        $rightFixed = $fixed->alternatives->firstWhere('label', 'A')->id;
        $this->actingAs($student)->post(route('practice.answer', $fixed->uuid), ['alternative_id' => $wrongFixed]);
        $this->actingAs($student)->post(route('practice.answer', $fixed->uuid), ['alternative_id' => $rightFixed]);
        $this->actingAs($student)->post(route('practice.answer', $stillWrong->uuid), ['alternative_id' => $stillWrong->alternatives->firstWhere('label', 'D')->id]);

        $this->actingAs($student)->get('/preguntas?status=incorrecta')
            ->assertOk()
            ->assertSee($stillWrong->shortStatement(180))
            ->assertDontSee($fixed->shortStatement(180));

        $this->actingAs($student)->get('/preguntas?status=correcta')
            ->assertSee($fixed->shortStatement(180))
            ->assertDontSee($stillWrong->shortStatement(180));
    }

    public function test_favorites_and_random_start(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic);
        $student = User::factory()->create();

        $this->actingAs($student)->post(route('practice.favorite', $question->uuid))->assertSessionHas('success');
        $this->assertTrue($student->favoriteQuestions()->whereKey($question->id)->exists());

        $this->actingAs($student)->get('/preguntas?status=favorita')->assertSee($question->shortStatement(180));

        $this->actingAs($student)->get(route('practice.start'))
            ->assertRedirect(route('practice.show', $question->uuid));
    }

    public function test_dashboard_history_and_profile_render_with_activity(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic);
        $student = User::factory()->create();

        $this->actingAs($student)->get('/inicio')->assertOk()->assertSee('Pregunta del día');

        $this->actingAs($student)->post(route('practice.answer', $question->uuid), ['alternative_id' => $question->alternatives->first()->id]);

        $this->actingAs($student)->get('/inicio')->assertOk()->assertSee('Rendimiento por área');
        $this->actingAs($student)->get('/historial')->assertOk()->assertSee(mb_substr($question->statement, 0, 40));
        $this->actingAs($student)->get('/perfil')->assertOk();

        $this->actingAs($student)->put('/perfil', ['name' => 'Nuevo Nombre', 'email' => $student->email, 'weekly_goal' => 80])
            ->assertSessionHas('success');
        $this->assertSame(80, $student->fresh()->weekly_goal);
    }
}
