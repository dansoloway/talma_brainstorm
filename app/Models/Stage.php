<?php

namespace App\Models;

use App\Enums\Language;
use App\Enums\Part;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stage extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'title_en', 'title_he', 'sort', 'part'];

    protected function casts(): array
    {
        return [
            'part' => Part::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Stage $stage) {
            $stage->part ??= Part::Part1;
            $stage->syncLegacyTitle();

            if (! $stage->sort) {
                $part = $stage->part instanceof Part ? $stage->part->value : (string) $stage->part;
                $stage->sort = (int) static::query()->where('part', $part)->max('sort') + 1;
            }
        });

        static::updating(function (Stage $stage) {
            $stage->syncLegacyTitle();
        });
    }

    public function syncLegacyTitle(): void
    {
        $en = trim((string) $this->title_en);
        $he = trim((string) $this->title_he);
        $legacy = trim((string) $this->title);

        if ($en === '' && $legacy !== '') {
            $this->title_en = $legacy;
            $en = $legacy;
        }

        if ($en !== '') {
            $this->title = $en;
        } elseif ($he !== '') {
            $this->title = $he;
        }
    }

    public function titleFor(Language|string|null $language = null): string
    {
        $lang = $language instanceof Language
            ? $language
            : (Language::tryFrom((string) $language) ?? Language::English);

        if ($lang === Language::Hebrew) {
            return filled($this->title_he) ? (string) $this->title_he : (string) ($this->title_en ?: $this->title);
        }

        return filled($this->title_en) ? (string) $this->title_en : (string) ($this->title_he ?: $this->title);
    }

    public function prompts(): HasMany
    {
        return $this->hasMany(Prompt::class)->orderBy('sort')->orderBy('id');
    }

    public function visiblePrompts(): HasMany
    {
        return $this->prompts()->where('is_hidden', false);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort')->orderBy('id');
    }

    public function scopeForPart(Builder $query, Part|string $part): Builder
    {
        $value = $part instanceof Part ? $part->value : (string) $part;

        return $query->where('part', $value);
    }

    /** 1-based position of this stage among stages of the same part. */
    public function number(): int
    {
        $part = $this->part instanceof Part ? $this->part : Part::Part1;

        return static::query()->forPart($part)->ordered()->pluck('id')->search($this->id) + 1;
    }
}
