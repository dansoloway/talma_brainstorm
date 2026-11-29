<?php

namespace Database\Factories;

use App\Enums\Language;
use App\Models\Stage;
use Illuminate\Database\Eloquent\Factories\Factory;

class PromptFactory extends Factory
{
    public function definition(): array
    {
        $en = fake()->sentence(10).'?';

        return [
            'stage_id' => Stage::factory(),
            'body' => $en,
            'body_en' => $en,
            'body_he' => 'שאלה לדוגמה בעברית?',
            'details' => fake()->optional(0.6)->sentence(12),
            'details_en' => fake()->optional(0.6)->sentence(12),
            'details_he' => 'פרטים תומכים בעברית.',
            'language' => Language::English,
        ];
    }

    public function hebrew(): static
    {
        return $this->state(fn () => [
            'body' => 'ספרו על רגע שבו הרגשתם שייכות.',
            'body_en' => 'Describe a moment when you felt you belonged.',
            'body_he' => 'ספרו על רגע שבו הרגשתם שייכות.',
            'language' => Language::Hebrew,
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['is_hidden' => true]);
    }
}
