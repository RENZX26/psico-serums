<?php

namespace Tests\Unit;

use App\Enums\Difficulty;
use App\Models\Question;
use PHPUnit\Framework\TestCase;

class QuestionRulesTest extends TestCase
{
    public function test_duplicate_hash_ignores_case_accents_and_punctuation(): void
    {
        $this->assertSame(
            Question::hashStatement('¿Cuál es la LEY de Salud Mental?'),
            Question::hashStatement('cual es la ley   de salud mental')
        );
        $this->assertNotSame(
            Question::hashStatement('Prevención primaria'),
            Question::hashStatement('Prevención secundaria')
        );
    }

    public function test_difficulty_accepts_loose_spanish_values(): void
    {
        $this->assertSame(Difficulty::Basic, Difficulty::fromLoose(' Básico '));
        $this->assertSame(Difficulty::Advanced, Difficulty::fromLoose('AVANZADO'));
        $this->assertNull(Difficulty::fromLoose('fácil'));
    }
}
