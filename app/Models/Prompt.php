<?php

namespace App\Models;

use App\Enums\Language;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prompt extends Model
{
    use HasFactory;

    protected $fillable = [
        'stage_id',
        'body',
        'body_en',
        'body_he',
        'details',
        'details_en',
        'details_he',
        'language',
        'sort',
        'is_hidden',
    ];

    protected function casts(): array
    {
        return [
            'language' => Language::class,
            'is_hidden' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Prompt $prompt) {
            if (! $prompt->sort) {
                $prompt->sort = (int) static::where('stage_id', $prompt->stage_id)->max('sort') + 1;
            }
            $prompt->syncLegacyColumns();
        });

        static::updating(function (Prompt $prompt) {
            $prompt->syncLegacyColumns();
        });
    }

    public function syncLegacyColumns(): void
    {
        $en = trim((string) $this->body_en);
        $he = trim((string) $this->body_he);

        if ($en !== '') {
            $this->body = (string) $this->body_en;
            $this->details = $this->details_en;
            $this->language = Language::English;
        } elseif ($he !== '') {
            $this->body = (string) $this->body_he;
            $this->details = $this->details_he;
            $this->language = Language::Hebrew;
        }
    }

    public function bodyFor(Language|string $language): string
    {
        $lang = $language instanceof Language ? $language : Language::tryFrom($language);

        if ($lang === Language::Hebrew) {
            return filled($this->body_he) ? (string) $this->body_he : (string) ($this->body_en ?: $this->body);
        }

        return filled($this->body_en) ? (string) $this->body_en : (string) ($this->body_he ?: $this->body);
    }

    public function detailsFor(Language|string $language): ?string
    {
        $lang = $language instanceof Language ? $language : Language::tryFrom($language);

        if ($lang === Language::Hebrew) {
            $value = $this->details_he ?: ($this->details_en ?: $this->details);
        } else {
            $value = $this->details_en ?: ($this->details_he ?: $this->details);
        }

        return filled($value) ? (string) $value : null;
    }

    /** @return array{en: string, he: string} */
    public function bodiesSnapshot(): array
    {
        return [
            'en' => (string) ($this->body_en ?: ($this->language === Language::English ? $this->body : '')),
            'he' => (string) ($this->body_he ?: ($this->language === Language::Hebrew ? $this->body : '')),
        ];
    }

    /** @return array{en: ?string, he: ?string} */
    public function detailsSnapshot(): array
    {
        return [
            'en' => filled($this->details_en) ? (string) $this->details_en : ($this->language === Language::English ? $this->details : null),
            'he' => filled($this->details_he) ? (string) $this->details_he : ($this->language === Language::Hebrew ? $this->details : null),
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }

    public function hasResponses(): bool
    {
        return $this->responses()->exists();
    }
}
