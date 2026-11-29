<?php

namespace App\Models;

use App\Enums\Language;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Part2Response extends Model
{
    use HasFactory;

    protected $table = 'part2_responses';

    protected $fillable = [
        'part2_group_id',
        'part2_prompt_id',
        'prompt_body_snapshot',
        'body',
        'body_en',
        'body_he',
        'save_seq',
        'save_seq_en',
        'save_seq_he',
        'last_saved_at',
    ];

    protected function casts(): array
    {
        return [
            'last_saved_at' => 'datetime',
            'save_seq' => 'integer',
            'save_seq_en' => 'integer',
            'save_seq_he' => 'integer',
        ];
    }

    /**
     * @return array{en: string, he: string}
     */
    public function answersMap(): array
    {
        return [
            'en' => (string) ($this->body_en ?? ''),
            'he' => (string) ($this->body_he ?? ''),
        ];
    }

    public function answerFor(Language|string $language): string
    {
        $key = $language instanceof Language ? $language->value : (string) $language;

        return $this->answersMap()[$key] ?? '';
    }

    public function displayBody(): string
    {
        $map = $this->answersMap();
        $parts = [];

        if (trim($map['en']) !== '') {
            $parts[] = "English:\n".$map['en'];
        }
        if (trim($map['he']) !== '') {
            $parts[] = "Hebrew:\n".$map['he'];
        }

        return implode("\n\n---\n\n", $parts);
    }

    /**
     * @param  array{en?: string, he?: string}  $answers
     */
    public function setAnswersMap(array $answers): void
    {
        $this->body_en = (string) ($answers['en'] ?? '');
        $this->body_he = (string) ($answers['he'] ?? '');

        $parts = [];
        if (trim($this->body_en) !== '') {
            $parts[] = $this->body_en;
        }
        if (trim($this->body_he) !== '') {
            $parts[] = $this->body_he;
        }

        $this->body = implode("\n\n---\n\n", $parts);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Part2Group::class, 'part2_group_id');
    }

    public function prompt(): BelongsTo
    {
        return $this->belongsTo(Part2Prompt::class, 'part2_prompt_id');
    }
}
