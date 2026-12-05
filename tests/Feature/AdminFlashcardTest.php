<?php

namespace Tests\Feature;

use App\Models\Flashcard;
use App\Models\FlashcardDeck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminFlashcardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_decks_and_cards(): void
    {
        $admin = User::factory()->admin()->create();
        [$area, $topic] = $this->makeCatalog();
        $question = $this->makeQuestion($topic);

        $this->actingAs($admin)->get('/admin/mazos')->assertOk();
        $this->actingAs($admin)->post(route('admin.decks.store'), ['title' => 'Normativa peruana', 'area_id' => $area->id])->assertSessionHasNoErrors();
        $deck = FlashcardDeck::firstOrFail();
        $this->assertSame('normativa-peruana', $deck->slug);

        // Sin tarjetas publicadas no se publica el mazo.
        $this->actingAs($admin)->post(route('admin.decks.publish', $deck))->assertSessionHas('error');

        $this->actingAs($admin)->get(route('admin.decks.cards.create', $deck))->assertOk();
        $this->actingAs($admin)->post(route('admin.decks.cards.store', $deck), [
            'front' => '¿Ley de Salud Mental?', 'back' => 'Ley N.° 30947', 'area_id' => $area->id, 'topic_id' => $topic->id,
            'difficulty' => 'basico', 'tags' => 'normativa, ley,  normativa', 'question_uuid' => $question->uuid, 'publish' => '1',
        ])->assertSessionHasNoErrors();

        $card = Flashcard::firstOrFail();
        $this->assertTrue($card->isPublished());
        $this->assertSame(['normativa', 'ley'], $card->tags);
        $this->assertSame($question->id, $card->question_id);

        $this->actingAs($admin)->post(route('admin.decks.publish', $deck))->assertSessionHas('success');
        $this->actingAs($admin)->get(route('admin.decks.show', $deck))->assertOk()->assertSee('¿Ley de Salud Mental?');
        $this->actingAs($admin)->get(route('admin.decks.cards.edit', [$deck, $card]))->assertOk();

        $this->actingAs($admin)->post(route('admin.decks.cards.status', [$deck, $card]), ['status' => 'archivada']);
        $this->assertSame(Flashcard::ARCHIVED, $card->fresh()->status);

        // Validación: tema de otra área
        $other = \App\Models\Area::create(['name' => 'Otra', 'slug' => 'otra']);
        $this->actingAs($admin)->post(route('admin.decks.cards.store', $deck), [
            'front' => 'x', 'back' => 'y', 'area_id' => $other->id, 'topic_id' => $topic->id, 'difficulty' => 'basico',
        ])->assertSessionHasErrors('topic_id');

        // Un estudiante no entra al panel
        $this->actingAs(User::factory()->create())->get('/admin/mazos')->assertForbidden();
    }

    public function test_cards_with_reviews_are_archived_instead_of_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        [$area] = $this->makeCatalog();
        $deck = new FlashcardDeck(['title' => 'D']);
        $deck->is_published = true;
        $deck->save();
        $card = new Flashcard(['area_id' => $area->id, 'front' => 'F', 'back' => 'B', 'difficulty' => 'basico']);
        $card->flashcard_deck_id = $deck->id;
        $card->status = Flashcard::PUBLISHED;
        $card->save();

        $this->actingAs(User::factory()->create())->post(route('flashcards.review', $card), ['rating' => 'lo_se']);

        $this->actingAs($admin)->delete(route('admin.decks.cards.destroy', [$deck, $card]))->assertSessionHas('warning');
        $this->assertSame(Flashcard::ARCHIVED, $card->fresh()->status);

        // Mazo con tarjetas no se elimina
        $this->actingAs($admin)->delete(route('admin.decks.destroy', $deck))->assertSessionHas('error');
    }

    public function test_csv_import_creates_unpublished_cards(): void
    {
        $admin = User::factory()->admin()->create();
        $this->makeCatalog();

        $csv = "\xEF\xBB\xBFmazo;area;tema;frente;reverso;dificultad;etiquetas;fuente\n"
            ."Normativa;Salud mental;Normativa;¿Ley de Salud Mental?;Ley N.° 30947;básico;ley, normativa;MINSA\n"
            ."Normativa;salud mental;Tema nuevo;¿Qué es un CSMC?;Centro de Salud Mental Comunitario;;;\n"
            ."Otro;Área falsa;;Frente;Reverso;;;\n";

        $this->actingAs($admin)->post(route('admin.flashcards.import.preview'), ['file' => UploadedFile::fake()->createWithContent('f.csv', $csv)]);
        $this->assertCount(1, session('flashcard_import')['errors']);
        $this->actingAs($admin)->post(route('admin.flashcards.import.confirm'))->assertSessionHas('error');

        $csv = implode("\n", array_slice(explode("\n", $csv), 0, 3))."\n";
        $this->actingAs($admin)->post(route('admin.flashcards.import.preview'), ['file' => UploadedFile::fake()->createWithContent('f.csv', $csv)]);
        $this->actingAs($admin)->get(route('admin.flashcards.import'))->assertOk()->assertSee('Importar 2 tarjetas');
        $this->actingAs($admin)->post(route('admin.flashcards.import.confirm'))->assertSessionHas('success');

        $this->assertSame(2, Flashcard::where('status', Flashcard::UNPUBLISHED)->count());
        $deck = FlashcardDeck::where('title', 'Normativa')->firstOrFail();
        $this->assertSame(2, $deck->cards()->count());
        $this->assertSame(['ley', 'normativa'], $deck->cards()->first()->tags);

        $this->actingAs($admin)->post(route('admin.decks.publish-cards', $deck));
        $this->assertSame(2, Flashcard::where('status', Flashcard::PUBLISHED)->count());
    }
}
