<?php

namespace Tests\Feature;

use App\Models\CheerMessage;
use App\Models\Letter;
use App\Models\LoveNote;
use App\Models\Reward;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserMilestone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LoveTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $her;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->her = User::factory()->create(['name' => 'Camila Rojas']);
        $this->seed(\Database\Seeders\LoveSeeder::class);
        Setting::put(['her_nickname' => 'Cami', 'his_name' => 'Diego', 'signature' => 'Con amor, Diego']);
    }

    private function answer($question, string $label): void
    {
        $this->actingAs($this->her)->post(route('practice.answer', $question->uuid), [
            'alternative_id' => $question->alternatives->firstWhere('label', $label)->id,
        ]);
    }

    public function test_her_dashboard_greets_her_with_a_daily_note(): void
    {
        $page = $this->actingAs($this->her)->get('/inicio')->assertOk()
            ->assertSee('Cami')
            ->assertSee('Tu nota de hoy')
            ->assertSee('Con amor, Diego')
            ->assertSee('Necesito ánimos')
            ->assertSee('Hecho con', false);

        // La nota del día es la misma durante todo el día.
        $note = LoveNote::whereIn('trigger', ['bienvenida', 'general'])->get()->first(fn ($n) => str_contains($page->getContent(), e($n->message)));
        $this->assertNotNull($note);
        $this->actingAs($this->her)->get('/inicio')->assertSee(e($note->message), false);

        // El administrador no ve el espacio romántico.
        $this->actingAs($this->admin)->get('/inicio')->assertOk()->assertDontSee('Tu nota de hoy');
        $this->actingAs($this->admin)->get('/para-ti')->assertNotFound();
    }

    public function test_special_date_note_takes_priority(): void
    {
        LoveNote::create(['trigger' => 'fecha', 'message' => 'Feliz aniversario, mi vida', 'day' => now()->day, 'month' => now()->month]);

        $this->actingAs($this->her)->get('/inicio')->assertSee('Feliz aniversario, mi vida')->assertSee('Hoy es un día especial');
    }

    public function test_free_letters_open_and_locked_ones_wait_for_their_milestone(): void
    {
        $free = Letter::whereNull('unlock_milestone')->first();
        $locked = Letter::where('unlock_milestone', 'primera_pregunta')->first();

        $this->actingAs($this->her)->get('/para-ti')->assertOk()->assertSee($free->title)->assertSee('Se abre cuando consigas');
        $this->actingAs($this->her)->get(route('foryou.letter', $free))->assertOk()->assertSee('Cami:')->assertSee('Con amor, Diego');
        $this->actingAs($this->her)->get(route('foryou.letter', $locked))->assertRedirect(route('foryou.index'));

        // Responder la primera pregunta desbloquea la carta y celebra.
        [, $topic] = $this->makeCatalog();
        $q = $this->makeQuestion($topic, 'A');
        $this->answer($q, 'A');

        $this->assertTrue(UserMilestone::where('user_id', $this->her->id)->where('milestone', 'primera_pregunta')->exists());
        $celebration = session('celebration');
        $this->assertContains('El primer paso', $celebration['milestones']);
        $this->assertContains($locked->title, $celebration['letters']);

        $this->actingAs($this->her)->get(route('foryou.letter', $locked))->assertOk();
    }

    public function test_rewards_unlock_with_milestones_and_can_be_redeemed_once(): void
    {
        $reward = Reward::create(['title' => 'Vale por un abrazo', 'emoji' => '🤗', 'unlock_milestone' => 'primera_pregunta']);

        $this->actingAs($this->her)->post(route('foryou.redeem', $reward))->assertSessionHas('error');

        [, $topic] = $this->makeCatalog();
        $this->answer($this->makeQuestion($topic), 'B');

        $this->actingAs($this->her)->post(route('foryou.redeem', $reward))->assertSessionHas('success');
        $this->actingAs($this->her)->post(route('foryou.redeem', $reward));
        $this->assertSame(1, $reward->redemptions()->count());

        // Él lo ve y lo marca como cumplido.
        $this->actingAs($this->admin)->get(route('admin.love.together'))->assertOk()->assertSee('Vale por un abrazo');
        $redemption = $reward->redemptions()->first();
        $this->actingAs($this->admin)->post(route('admin.love.fulfill', $redemption));
        $this->assertNotNull($redemption->fresh()->fulfilled_at);
        $this->actingAs($this->her)->get('/para-ti?ver=logros')->assertSee('Cumplido');
    }

    public function test_three_wrong_answers_in_a_row_show_an_encouragement_note(): void
    {
        [, $topic] = $this->makeCatalog();
        $this->answer($this->makeQuestion($topic, 'A'), 'B');
        $this->answer($this->makeQuestion($topic, 'A'), 'B');
        $this->assertNull(session('love_note'));

        $this->answer($this->makeQuestion($topic, 'A'), 'C');
        $this->assertSame('animo', session('love_note')['trigger']);
        $message = session('love_note')['message'];
        $this->assertTrue(LoveNote::where('trigger', 'animo')->pluck('message')->contains($message));

        // Una nota guardada aparece en «Notas guardadas».
        $this->actingAs($this->her)->get('/para-ti?ver=notas')->assertSee(e($message), false);
    }

    public function test_late_night_study_shows_a_rest_note_once(): void
    {
        $this->travelTo(now()->setTime(23, 40));
        [, $topic] = $this->makeCatalog();
        $this->answer($this->makeQuestion($topic, 'A'), 'A');
        $this->assertSame('noche', session('love_note')['trigger'] ?? null);

        $this->answer($this->makeQuestion($topic, 'A'), 'A');
        $this->assertNotSame('noche', session('love_note')['trigger'] ?? null);
    }

    public function test_cheer_request_reaches_him_and_his_reply_reaches_her(): void
    {
        $this->actingAs($this->her)->post(route('foryou.cheer'), ['message' => 'Hoy no me concentro'])->assertSessionHas('success');
        $cheer = CheerMessage::firstOrFail();

        $this->actingAs($this->admin)->get('/admin')->assertSee('Ella te pidió ánimos');
        $this->actingAs($this->admin)->get(route('admin.love.together'))->assertSee('Hoy no me concentro');
        $this->actingAs($this->admin)->post(route('admin.love.reply', $cheer), ['reply' => 'Tú puedes, mi amor. Haz una pausa y vuelve.'])->assertSessionHas('success');

        $this->actingAs($this->her)->get('/inicio')->assertSee('Diego te respondió')->assertSee('Tú puedes, mi amor.');
        $this->actingAs($this->her)->post(route('foryou.seen'));
        $this->actingAs($this->her)->get('/inicio')->assertDontSee('Diego te respondió');
    }

    public function test_admin_manages_love_content_and_settings(): void
    {
        Storage::fake('local');

        foreach (['together', 'notes', 'letters', 'rewards', 'settings'] as $page) {
            $this->actingAs($this->admin)->get(route('admin.love.'.$page))->assertOk();
        }
        $this->actingAs($this->her)->get(route('admin.love.notes'))->assertForbidden();

        $this->actingAs($this->admin)->post(route('admin.love.notes.store'), ['trigger' => 'fecha', 'message' => 'Feliz cumple'])
            ->assertSessionHasErrors(['day', 'month']);
        $this->actingAs($this->admin)->post(route('admin.love.notes.store'), ['trigger' => 'logro', 'message' => 'Eres la mejor', 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(LoveNote::where('message', 'Eres la mejor')->exists());

        $this->actingAs($this->admin)->post(route('admin.love.letters.store'), ['title' => 'Ábrela cuando ganes', 'body' => 'Te amo', 'unlock_milestone' => 'simulacro_70', 'color' => 'rosa'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.love.rewards.store'), ['title' => 'Un viaje', 'unlock_milestone' => 'dia_examen'])
            ->assertSessionHasNoErrors();
        $this->assertSame('🎁', Reward::where('title', 'Un viaje')->value('emoji'));

        $this->actingAs($this->admin)->post(route('admin.love.settings.save'), [
            'her_nickname' => 'Princesa', 'his_name' => 'Diego', 'exam_promise' => 'nos vamos a la playa',
            'together_since' => now()->subDays(400)->toDateString(),
            'photo' => UploadedFile::fake()->image('nosotros.jpg', 400, 400),
        ])->assertSessionHas('success');

        $this->assertSame('Princesa', Setting::get('her_nickname'));
        $this->assertSame('0', Setting::get('registration_open'));
        $this->actingAs($this->her)->get(route('foryou.photo'))->assertOk();

        $this->her->update(['exam_date' => now()->addDays(30)]);
        $this->actingAs($this->her)->get('/inicio')->assertSee('Princesa')->assertSee('nos vamos a la playa')->assertSeeText('400 días juntos');
    }

    public function test_letters_can_carry_a_photo_or_gif_that_only_she_sees_when_unlocked(): void
    {
        Storage::fake('local');
        $this->actingAs($this->admin)->post(route('admin.love.letters.store'), [
            'title' => 'Ábrela cuando apruebes', 'body' => 'Sabía que podías.', 'color' => 'rosa',
            'unlock_milestone' => 'primer_simulacro', 'is_active' => '1',
            'image' => UploadedFile::fake()->create('baile.gif', 300, 'image/gif'),
        ])->assertSessionHasNoErrors();

        $letter = Letter::where('title', 'Ábrela cuando apruebes')->firstOrFail();
        $this->assertTrue($letter->hasImage());
        $this->assertStringEndsWith('.gif', $letter->image_path);
        $this->actingAs($this->admin)->get(route('foryou.letter.image', $letter))->assertOk();

        // Sellada: ella todavía no puede ver la imagen.
        $this->actingAs($this->her)->get(route('foryou.letter.image', $letter))->assertNotFound();

        UserMilestone::create(['user_id' => $this->her->id, 'milestone' => 'primer_simulacro', 'achieved_at' => now()]);
        $this->actingAs($this->her)->get(route('foryou.letter', $letter))->assertOk()->assertSee(route('foryou.letter.image', $letter));
        $this->actingAs($this->her)->get(route('foryou.letter.image', $letter))->assertOk();

        // Quitar la imagen borra el archivo.
        $path = $letter->image_path;
        $this->actingAs($this->admin)->put(route('admin.love.letters.update', $letter), [
            'title' => $letter->title, 'body' => $letter->body, 'color' => 'rosa', 'unlock_milestone' => 'primer_simulacro', 'remove_image' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertNull($letter->refresh()->image_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_custom_message_when_she_asks_for_encouragement(): void
    {
        Setting::put(['cheer_reply' => 'Ya voy, amor. Respira hondo 💗']);
        $this->actingAs($this->her)->from('/inicio')->post(route('foryou.cheer'), ['message' => 'Estoy cansada'])
            ->assertSessionHas('success', 'Ya voy, amor. Respira hondo 💗');
    }

    public function test_registration_can_be_closed(): void
    {
        Setting::put(['registration_open' => '0']);
        auth()->logout();

        $this->get('/registro')->assertRedirect(route('login'));
        $this->post('/registro', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'clave1234', 'password_confirmation' => 'clave1234', 'terms' => '1'])
            ->assertForbidden();
        $this->get('/ingresar')->assertDontSee('Créala aquí');

        Setting::put(['registration_open' => '1']);
        $this->get('/registro')->assertOk();
    }

    public function test_registration_closes_by_itself_when_she_signs_up(): void
    {
        Setting::put(['registration_open' => '1']);
        auth()->logout();

        $this->post('/registro', ['name' => 'Cami', 'email' => 'cami@example.com', 'password' => 'clave1234', 'password_confirmation' => 'clave1234', 'terms' => '1'])
            ->assertRedirect(route('dashboard'));
        $cami = \App\Models\User::where('email', 'cami@example.com')->firstOrFail();
        $this->assertFalse(\App\Support\Love::registrationOpen());
        $this->assertSame((string) $cami->id, Setting::get('partner_user_id'));

        auth()->logout();
        $this->post('/registro', ['name' => 'Otra', 'email' => 'otra@example.com', 'password' => 'clave1234', 'password_confirmation' => 'clave1234', 'terms' => '1'])
            ->assertForbidden();
        $this->assertFalse(\App\Models\User::where('email', 'otra@example.com')->exists());
    }

    public function test_simulation_results_trigger_notes(): void
    {
        [, $topic] = $this->makeCatalog();
        $q = $this->makeQuestion($topic, 'A');

        $this->actingAs($this->her)->post(route('simulations.store'), ['kind' => 'general', 'count' => 5, 'minutes' => 5]);
        $attempt = \App\Models\SimulationAttempt::firstOrFail();
        $item = $attempt->items->first();
        $right = collect($item->question_snapshot['alternatives'])->firstWhere('is_correct', true)['id'];
        $this->actingAs($this->her)->post(route('simulations.submit', $attempt), ['answers' => [$item->id => $right]]);

        $this->assertSame('logro', session('love_note')['trigger']);
        $this->assertContains('Primer simulacro', session('celebration')['milestones']);
    }
}
