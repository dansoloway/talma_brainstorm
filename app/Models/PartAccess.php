<?php

namespace App\Models;

use App\Enums\Part;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class PartAccess extends Model
{
    protected $fillable = ['part', 'participant_id'];

    protected function casts(): array
    {
        return [
            'part' => Part::class,
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public static function isRestricted(Part|string $part): bool
    {
        $key = $part instanceof Part ? $part->value : (string) $part;

        return Cache::remember("part_access_restricted:{$key}", 5, function () use ($key) {
            return static::query()->where('part', $key)->exists();
        });
    }

    public static function clearCache(?Part $part = null): void
    {
        $parts = $part ? [$part] : Part::cases();

        foreach ($parts as $p) {
            Cache::forget('part_access_restricted:'.$p->value);
        }
    }

    protected static function booted(): void
    {
        static::saved(fn (PartAccess $row) => static::clearCache($row->part instanceof Part ? $row->part : Part::from((string) $row->part)));
        static::deleted(fn (PartAccess $row) => static::clearCache($row->part instanceof Part ? $row->part : Part::from((string) $row->part)));
    }
}
