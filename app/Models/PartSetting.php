<?php

namespace App\Models;

use App\Enums\Language;
use App\Enums\Part;
use Illuminate\Database\Eloquent\Model;

class PartSetting extends Model
{
    protected $fillable = [
        'part',
        'title_en',
        'title_he',
        'description_en',
        'description_he',
    ];

    protected function casts(): array
    {
        return [
            'part' => Part::class,
        ];
    }

    public static function forPart(Part $part): self
    {
        return static::query()->firstOrCreate(
            ['part' => $part->value],
            static::defaultsFor($part),
        );
    }

    /** @return array{title_en: string, title_he: string, description_en: string, description_he: string} */
    public static function defaultsFor(Part $part): array
    {
        return match ($part) {
            Part::Part1 => [
                'title_en' => 'Individual prompts',
                'title_he' => 'שאלות אישיות',
                'description_en' => 'Choose prompts and write on your own across three stages.',
                'description_he' => 'בחרו שאלות וכתבו לבד בשלושה שלבים.',
            ],
            Part::Part2 => [
                'title_en' => 'Group writing',
                'title_he' => 'כתיבה קבוצתית',
                'description_en' => 'Pick a group leader and members, then answer three shared prompts together.',
                'description_he' => 'בחרו מוביל קבוצה וחברים, ואז ענו יחד על שלוש שאלות משותפות.',
            ],
            Part::Part3 => [
                'title_en' => 'More individual prompts',
                'title_he' => 'עוד שאלות אישיות',
                'description_en' => 'Choose prompts and write on your own — same flow as Part 1.',
                'description_he' => 'בחרו שאלות וכתבו לבד — אותו תהליך כמו בחלק 1.',
            ],
        };
    }

    public function titleFor(Language|string $language): string
    {
        $lang = $language instanceof Language ? $language : (Language::tryFrom((string) $language) ?? Language::English);
        $defaults = static::defaultsFor($this->part);

        if ($lang === Language::Hebrew) {
            return filled($this->title_he) ? (string) $this->title_he : (string) ($this->title_en ?: $defaults['title_he']);
        }

        return filled($this->title_en) ? (string) $this->title_en : (string) ($this->title_he ?: $defaults['title_en']);
    }

    public function descriptionFor(Language|string $language): string
    {
        $lang = $language instanceof Language ? $language : (Language::tryFrom((string) $language) ?? Language::English);
        $defaults = static::defaultsFor($this->part);

        if ($lang === Language::Hebrew) {
            return filled($this->description_he) ? (string) $this->description_he : (string) ($this->description_en ?: $defaults['description_he']);
        }

        return filled($this->description_en) ? (string) $this->description_en : (string) ($this->description_he ?: $defaults['description_en']);
    }
}
