<?php

namespace Tests;

use App\Models\Area;
use App\Models\Question;
use App\Models\Topic;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Las vistas usan @vite; en pruebas no hace falta compilar los assets.
        $this->withoutVite();
    }

    /** Crea un área con un tema y devuelve [area, topic]. */
    protected function makeCatalog(): array
    {
        $area = Area::create(['name' => 'Salud mental', 'slug' => 'salud-mental', 'is_active' => true]);
        $topic = Topic::create(['area_id' => $area->id, 'name' => 'Normativa', 'slug' => 'normativa']);

        return [$area, $topic];
    }

    /** Pregunta publicada con alternativas A-D; la correcta es $correct. */
    protected function makeQuestion(Topic $topic, string $correct = 'B', bool $published = true): Question
    {
        $factory = Question::factory()->withAlternatives($correct);
        $factory = $published ? $factory->published() : $factory;

        return $factory->create(['topic_id' => $topic->id, 'area_id' => $topic->area_id]);
    }
}
