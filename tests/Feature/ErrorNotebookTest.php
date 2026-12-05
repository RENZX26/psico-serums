<?php

namespace Tests\Feature;

use App\Models\ErrorNotebookEntry;
use App\Models\Flashcard;
use App\Models\FlashcardDeck;
use App\Models\SimulationAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorNotebookTest extends TestCase
{
    use RefreshDatabase;

    private function answer(User $user, $question, string $label): void
    {
        $this->actingAs($user)->post(route('practice.answer', $question->uuid), [
            'alternative_id' => $question->alternatives->firstWhere('label', $label)->id,
        ]);
    }

    public function test_wrong_answers_go_to_the_notebook_and_can_be_reinforced(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic, 'B');
        $ok = $this->makeQuestion($topic, 'B');
        $user = User::factory()->create();

        $this->answer($user, $question, 'A');
        $this->answer($user, $question, 'C');
        $this->answer($user, $ok, 'B');

        $entry = ErrorNotebookEntry::firstWhere(['user_id' => $user->id, 'question_id' => $question->id]);
        $this->assertSame(2, $entry->times_wrong);
        $this->assertNull(ErrorNotebookEntry::firstWhere(['question_id' => $ok->id]), 'Las correctas no entran al cuaderno');

        $this->actingAs($user)->get('/cuaderno')->assertOk()
            ->assertSee($question->shortStatement(220))
            ->assertSee('Fallada 2 veces');

        // Correcta después: se indica, pero sigue pendiente hasta marcarla.
        $this->answer($user, $question, 'B');
        $this->assertTrue($entry->fresh()->lastAttemptCorrect());

        $this->actingAs($user)->post(route('notebook.toggle', $question->uuid))->assertSessionHas('success');
        $this->assertTrue($entry->fresh()->isReinforced());
        $this->actingAs($user)->get('/cuaderno')->assertDontSee($question->shortStatement(220));
        $this->actingAs($user)->get('/cuaderno?estado=reforzadas')->assertSee($question->shortStatement(220));

        // Si vuelve a fallarla, regresa a pendientes.
        $this->answer($user, $question, 'D');
        $entry->refresh();
        $this->assertFalse($entry->isReinforced());
        $this->assertSame(3, $entry->times_wrong);

        // Filtro del banco por cuaderno
        $this->actingAs($user)->get('/preguntas?status=cuaderno')->assertSee($question->shortStatement(180))->assertDontSee($ok->shortStatement(180));
    }

    public function test_simulation_errors_are_also_tracked(): void
    {
        [, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic, 'A');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('simulations.store'), ['kind' => 'general', 'count' => 5, 'minutes' => 5]);
        $attempt = SimulationAttempt::firstOrFail();
        $item = $attempt->items->first();
        $wrong = collect($item->question_snapshot['alternatives'])->firstWhere('is_correct', false)['id'];
        $this->actingAs($user)->post(route('simulations.submit', $attempt), ['answers' => [$item->id => $wrong]]);

        $this->assertSame(1, ErrorNotebookEntry::where('user_id', $user->id)->where('question_id', $question->id)->value('times_wrong'));
    }

    public function test_related_flashcards_are_linked_and_users_are_isolated(): void
    {
        [$area, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic, 'B');
        $user = User::factory()->create();
        $other = User::factory()->create();

        $deck = new FlashcardDeck(['title' => 'Normativa']);
        $deck->is_published = true;
        $deck->save();
        $card = new Flashcard(['area_id' => $area->id, 'topic_id' => $topic->id, 'question_id' => $question->id, 'front' => 'Tarjeta vinculada sobre la ley', 'back' => 'Respuesta', 'difficulty' => 'basico']);
        $card->flashcard_deck_id = $deck->id;
        $card->status = Flashcard::PUBLISHED;
        $card->save();

        $this->answer($user, $question, 'A');

        $this->actingAs($user)->get('/cuaderno')->assertSee('Tarjeta vinculada sobre la ley');
        $this->actingAs($other)->get('/cuaderno')->assertDontSee($question->shortStatement(220))->assertSee('Tu cuaderno está vacío');
        $this->actingAs($other)->post(route('notebook.toggle', $question->uuid))->assertNotFound();
    }

    public function test_dashboard_shows_notebook_and_flashcards(): void
    {
        $this->seed();
        $user = User::factory()->create();

        $this->actingAs($user)->get('/inicio')->assertOk()->assertSee('Flashcards')->assertSee('cuaderno de errores');
        $this->actingAs($user)->get('/flashcards')->assertOk()->assertSee('Conceptos clave (demostración)');
    }
}
