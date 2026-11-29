<?php

namespace Database\Factories;

use App\Enums\Part;
use Illuminate\Database\Eloquent\Factories\Factory;

class StageFactory extends Factory
{
    public function definition(): array
    {
        $en = fake()->sentence(3);

        return [
            'title' => $en,
            'title_en' => $en,
            'title_he' => 'שלב לדוגמה',
            'part' => Part::Part1->value,
        ];
    }

    public function part3(): static
    {
        return $this->state(fn () => ['part' => Part::Part3->value]);
    }
}
