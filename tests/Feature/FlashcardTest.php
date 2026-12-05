<?php

namespace Tests\Feature;

use App\Enums\Rating;
use App\Models\Flashcard;
use App\Models\FlashcardDeck;
use App\Models\FlashcardProgress;
use App\Models\FlashcardReview;
use App\Models\User;
use App\Support\SpacedRepetition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlashcardTest extends TestCase
{
    use RefreshDatabase;

    private function deckWithCards(int $n = 3, bool $published = true): FlashcardDeck
    {
        [$area] = $this->makeCatalog();
        $deck = new FlashcardDeck(['title' => 'Mazo de prueba', 'area_id' => $area->id]);
        $deck->is_published = $published;
        $deck->save();
        foreach (range(1, $n) as $i) {
            $card = new Flashcard(['area_id' => $area->id, 'front' => "Frente {$i}", 'back' => "Reverso {$i}", 'difficulty' => 'basico', 'sort_order' => $i]);
            $card->flashcard_deck_id = $deck->id;
            $card->status = Flashcard::PUBLISHED;
            $card->save();
        }

        return $deck;
    }

    public function test_spaced_repetition_intervals(): void
    {
        $srs = app(SpacedRepetition::class);
        $now = now()->setTime(10, 0);

        $good1 = $srs->schedule(null, Rating::Good, $now);
        $this->assertSame(2, $good1['interval_days']);
        $this->assertSame(2.6, $good1['ease']);
        $this->assertTrue($good1['due_at']->equalTo($now->copy()->startOfDay()->addDays(2)));

        $p = new FlashcardProgress($good1);
        $good2 = $srs->schedule($p, Rating::Good, $now);
        $this->assertSame(5, $good2['interval_days']);

        $p = new FlashcardProgress($good2);
        $good3 = $srs->schedule($p, Rating::Good, $now);
        $this->assertSame((int) round(5 * 2.7), $good3['interval_days']);

        $hard = $srs->schedule(new FlashcardProgress($good3), Rating::Hard, $now);
        $this->assertSame(max(14, (int) round(14 * 1.2)), $hard['interval_days']);
        $this->assertLessThan($good3['ease'], $hard['ease']);

        $again = $srs->schedule(new FlashcardProgress($good3), Rating::Again, $now);
        $this->assertSame(0, $again['interval_days']);
        $this->assertSame(0, $again['repetitions']);
        $this->assertSame(1, $again['lapses']);
        $this->assertTrue($again['due_at']->equalTo($now->copy()->addMinutes(10)));

        // La facilidad nunca baja del mínimo.
        $p = new FlashcardProgress(['ease' => 1.35, 'repetitions' => 0, 'interval_days' => 0, 'lapses' => 0]);
        $this->assertSame(1.3, $srs->schedule($p, Rating::Again, $now)['ease']);
    }

    public function test_student_studies_a_deck_and_progress_is_scheduled(): void
    {
        $deck = $this->deckWithCards(2);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/flashcards')->assertOk()->assertSee('Mazo de prueba');

        $this->actingAs($user)->get(route('flashcards.study', ['mazo' => $deck->slug, 'nueva' => 1]))
            ->assertRedirect(route('flashcards.study', ['modo' => 'pendientes', 'mazo' => $deck->slug]));

        $first = $deck->cards()->first();
        $this->actingAs($user)->get(route('flashcards.study', ['mazo' => $deck->slug]))
            ->assertOk()->assertSee('Frente 1')->assertSee('Lo sé')->assertSee('2 días');

        $this->actingAs($user)->post(route('flashcards.review', ['flashcard' => $first, 'mazo' => $deck->slug]), ['rating' => 'lo_se'])
            ->assertRedirect();

        $progress = FlashcardProgress::where('user_id', $user->id)->where('flashcard_id', $first->id)->first();
        $this->assertSame(2, $progress->interval_days);
        $this->assertSame(1, FlashcardReview::count());

        // La siguiente es la tarjeta 2; la 1 no vuelve hoy.
        $this->actingAs($user)->get(route('flashcards.study', ['mazo' => $deck->slug]))->assertSee('Frente 2');

        $second = $deck->cards()->skip(1)->first();
        $this->actingAs($user)->post(route('flashcards.review', ['flashcard' => $second, 'mazo' => $deck->slug]), ['rating' => 'no_lo_se']);

        // «No lo sé» vuelve después de unos minutos, no de inmediato.
        $this->actingAs($user)->get(route('flashcards.study', ['mazo' => $deck->slug]))->assertSee('próximo repaso')->assertDontSee('Frente 2');
        $this->travel(11)->minutes();
        $this->actingAs($user)->get(route('flashcards.study', ['mazo' => $deck->slug]))->assertSee('Frente 2');

        // Aparece entre las difíciles.
        $this->assertSame(1, app(SpacedRepetition::class)->counts($user, $deck)['difficult']);
    }

    public function test_daily_new_card_limit(): void
    {
        config(['serums.flashcards.new_per_day' => 1]);
        $deck = $this->deckWithCards(3);
        $user = User::factory()->create();

        $card = $deck->cards()->first();
        $this->actingAs($user)->post(route('flashcards.review', ['flashcard' => $card]), ['rating' => 'lo_se']);

        $this->actingAs($user)->get(route('flashcards.study'))->assertOk()->assertSee('tarjetas nuevas de hoy');

        // Repaso libre sigue disponible.
        $this->actingAs($user)->get(route('flashcards.study', ['modo' => 'libre', 'nueva' => 1]));
        $this->actingAs($user)->get(route('flashcards.study', ['modo' => 'libre']))->assertSee('Frente 1');
    }

    public function test_unpublished_decks_and_cards_are_hidden(): void
    {
        $deck = $this->deckWithCards(1, published: false);
        $user = User::factory()->create();
        $card = $deck->cards()->first();

        $this->actingAs($user)->get('/flashcards')->assertDontSee('Mazo de prueba');
        $this->actingAs($user)->post(route('flashcards.review', ['flashcard' => $card]), ['rating' => 'lo_se'])->assertNotFound();
        $this->actingAs($user)->get(route('flashcards.study', ['mazo' => $deck->slug]))->assertNotFound();
    }
}
