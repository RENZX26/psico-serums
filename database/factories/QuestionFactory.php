<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Enums\EditorialStatus;
use App\Enums\PublicationStatus;
use App\Enums\VerificationStatus;
use App\Models\Question;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'topic_id' => Topic::factory(),
            'area_id' => fn (array $attrs) => Topic::find($attrs['topic_id'])->area_id,
            'type' => Question::TYPE_SINGLE,
            'statement' => fake()->unique()->sentence(12).'?',
            'explanation' => fake()->paragraph(),
            'difficulty' => Difficulty::Intermediate,
            'verification_status' => VerificationStatus::Own,
            'editorial_status' => EditorialStatus::Draft,
            'publication_status' => PublicationStatus::Unpublished,
        ];
    }

    /** Aprobada y publicada. */
    public function published(): static
    {
        return $this->state(fn () => [
            'editorial_status' => EditorialStatus::Approved,
            'publication_status' => PublicationStatus::Published,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn () => ['editorial_status' => EditorialStatus::Approved]);
    }

    /** Crea 4 alternativas (A-D); la correcta es $correct. */
    public function withAlternatives(string $correct = 'A'): static
    {
        return $this->afterCreating(function (Question $question) use ($correct) {
            foreach (['A', 'B', 'C', 'D'] as $i => $label) {
                $question->alternatives()->create([
                    'label' => $label,
                    'text' => "Alternativa {$label}",
                    'is_correct' => $label === $correct,
                    'sort_order' => $i,
                ]);
            }
        });
    }
}
