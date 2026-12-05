<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LoveNote;
use App\Models\Reward;
use App\Models\Setting;
use App\Support\Love;
use Database\Seeders\LoveSeeder;
use Database\Seeders\ParaEllaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ParaEllaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_loads_renzos_content_replaces_the_examples_and_runs_only_once(): void
    {
        Storage::fake('local');
        $this->seed(LoveSeeder::class);
        $this->seed(ParaEllaSeeder::class);

        $this->assertSame(44, LoveNote::count());
        $this->assertSame(3, LoveNote::where('trigger', 'fecha')->where('is_active', false)->count());
        $this->assertFalse(LoveNote::where('message', 'like', 'Hoy también estoy contigo%')->exists()); // ejemplo retirado

        $this->assertSame(10, Letter::count());
        $this->assertTrue(Letter::all()->every(fn (Letter $l) => $l->hasImage()));
        $this->assertSame('dia_examen', Letter::where('title', 'Ábrela el día de tu examen')->value('unlock_milestone'));

        $this->assertSame(14, Reward::count());
        $this->assertSame(14, Reward::distinct()->count('unlock_milestone'));

        $this->assertSame('Renzo', Love::hisName());
        $this->assertSame('Con todo mi amor, tu enamorado ingeniero', Love::signature());
        $this->assertContains(Love::herName(), ['Amor', 'Gordita', 'Mi vida']);
        $this->assertTrue(Love::hasPhoto());

        // Lo que se edite después en el panel no se pisa al volver a ejecutarlo.
        Letter::first()->update(['title' => 'Editada a mano']);
        $this->seed(ParaEllaSeeder::class);
        $this->assertSame(10, Letter::count());
        $this->assertTrue(Letter::where('title', 'Editada a mano')->exists());
        $this->assertSame(ParaEllaSeeder::VERSION, Setting::get(ParaEllaSeeder::MARK));
    }
}
