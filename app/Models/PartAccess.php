<?php

namespace App\Models;

use App\Enums\Part;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PartAccess extends Model
{
    protected $fillable = ['part', 'email'];

    protected function casts(): array
    {
        return [
            'part' => Part::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PartAccess $row) {
            if (is_string($row->email)) {
                $row->email = strtolower(trim($row->email));
            }
        });

        static::saved(fn (PartAccess $row) => static::clearCache($row->part instanceof Part ? $row->part : Part::from((string) $row->part)));
        static::deleted(fn (PartAccess $row) => static::clearCache($row->part instanceof Part ? $row->part : Part::from((string) $row->part)));
    }

    public static function isRestricted(Part|string $part): bool
    {
        $key = $part instanceof Part ? $part->value : (string) $part;

        return Cache::remember("part_access_restricted:{$key}", 5, function () use ($key) {
            return static::query()->where('part', $key)->exists();
        });
    }

    public static function allowsEmail(Part|string $part, ?string $email): bool
    {
        $key = $part instanceof Part ? $part->value : (string) $part;
        $email = is_string($email) ? strtolower(trim($email)) : '';

        if ($email === '') {
            return false;
        }

        return static::query()
            ->where('part', $key)
            ->where('email', $email)
            ->exists();
    }

    public static function clearCache(?Part $part = null): void
    {
        $parts = $part ? [$part] : Part::cases();

        foreach ($parts as $p) {
            Cache::forget('part_access_restricted:'.$p->value);
        }
    }
}
