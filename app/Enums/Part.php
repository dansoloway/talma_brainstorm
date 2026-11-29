<?php

namespace App\Enums;

enum Part: string
{
    case Part1 = 'part1';
    case Part2 = 'part2';
    case Part3 = 'part3';

    public function label(): string
    {
        return match ($this) {
            self::Part1 => 'Part 1',
            self::Part2 => 'Part 2',
            self::Part3 => 'Part 3',
        };
    }

    /** Parts that use stages/prompts/responses (individual writing). */
    public function usesStages(): bool
    {
        return $this === self::Part1 || $this === self::Part3;
    }
}
