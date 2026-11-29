<?php

namespace App\Models;

use App\Enums\Language;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Response extends Model
{
    use HasFactory;

    /** participant_id is deliberately NOT fillable: it always comes from the auth guard. */
    protected $fillable = ['body', 'answers', 'answer_save_seqs', 'is_selected', 'last_saved_at'];

    protected $attributes = [
        'body' => '',
        'is_selected' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_selected' => 'boolean',
            'last_saved_at' => 'datetime',
            'answers' => 'array',
            'answer_save_seqs' => 'array',
        ];
    }

    /**
     * @return array{en: string, he: string}
     */
    public function answersMap(): array
    {
        $answers = $this->answers;

        if (is_array($answers) && (array_key_exists('en', $answers) || array_key_exists('he', $answers))) {
            return [
                'en' => (string) ($answers['en'] ?? ''),
                'he' => (string) ($answers['he'] ?? ''),
            ];
        }

        if (is_array($answers) && $answers !== [] && array_is_list($answers)) {
            return [
                'en' => (string) ($answers[0] ?? ''),
                'he' => (string) ($answers[1] ?? ''),
            ];
        }

        $body = (string) $this->body;

        return [
            'en' => $body,
            'he' => '',
        ];
    }

    /**
     * @return array{en: int, he: int}
     */
    public function answerSaveSeqsMap(): array
    {
        $seqs = $this->answer_save_seqs;

        if (is_array($seqs) && (array_key_exists('en', $seqs) || array_key_exists('he', $seqs))) {
            return [
                'en' => (int) ($seqs['en'] ?? 0),
                'he' => (int) ($seqs['he'] ?? 0),
            ];
        }

        if (is_array($seqs) && array_is_list($seqs)) {
            return [
                'en' => (int) ($seqs[0] ?? 0),
                'he' => (int) ($seqs[1] ?? 0),
            ];
        }

        return ['en' => 0, 'he' => 0];
    }

    public function answerFor(Language|string $language): string
    {
        $key = $language instanceof Language ? $language->value : (string) $language;

        return $this->answersMap()[$key] ?? '';
    }

    public function hasText(): bool
    {
        foreach ($this->answersMap() as $answer) {
            if (trim($answer) !== '') {
                return true;
            }
        }

        return false;
    }

    /** Flatten answers for CSV / admin tables. */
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
        $map = [
            'en' => (string) ($answers['en'] ?? ''),
            'he' => (string) ($answers['he'] ?? ''),
        ];

        $this->answers = $map;

        $parts = [];
        if (trim($map['en']) !== '') {
            $parts[] = $map['en'];
        }
        if (trim($map['he']) !== '') {
            $parts[] = $map['he'];
        }

        $this->body = implode("\n\n---\n\n", $parts);
    }

    /** @return array{en: string, he: string} */
    public function promptBodiesFromSnapshot(): array
    {
        $decoded = json_decode((string) $this->prompt_body_snapshot, true);

        if (is_array($decoded) && (isset($decoded['en']) || isset($decoded['he']))) {
            return [
                'en' => (string) ($decoded['en'] ?? ''),
                'he' => (string) ($decoded['he'] ?? ''),
            ];
        }

        return [
            'en' => (string) $this->prompt_body_snapshot,
            'he' => '',
        ];
    }

    /** @return array{en: ?string, he: ?string} */
    public function promptDetailsFromSnapshot(): array
    {
        $decoded = json_decode((string) $this->prompt_details_snapshot, true);

        if (is_array($decoded) && (array_key_exists('en', $decoded) || array_key_exists('he', $decoded))) {
            return [
                'en' => filled($decoded['en'] ?? null) ? (string) $decoded['en'] : null,
                'he' => filled($decoded['he'] ?? null) ? (string) $decoded['he'] : null,
            ];
        }

        $legacy = filled($this->prompt_details_snapshot) ? (string) $this->prompt_details_snapshot : null;

        return ['en' => $legacy, 'he' => null];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function prompt(): BelongsTo
    {
        return $this->belongsTo(Prompt::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ResponseAttachment::class)->orderBy('sort')->orderBy('id');
    }
}
