<?php

namespace Database\Factories;

use App\Enums\Language;
use App\Models\Part2Prompt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Part2Prompt>
 */
class Part2PromptFactory extends Factory
{
    protected $model = Part2Prompt::class;

    public function definition(): array
    {
        $en = fake()->sentence().'?';

        return [
            'body' => $en,
            'body_en' => $en,
            'body_he' => 'שאלה קבוצתית לדוגמה?',
            'details' => fake()->optional()->sentence(),
            'details_en' => fake()->optional()->sentence(),
            'details_he' => 'פרטים בעברית.',
            'language' => Language::English,
        ];
    }
}
