<?php

namespace App\Support;

class PartAccessPeople
{
    /** @return array<string, string> email => name */
    public static function all(): array
    {
        /** @var array<string, string> $people */
        $people = config('part_access_people', []);

        $normalized = [];
        foreach ($people as $email => $name) {
            $key = strtolower(trim((string) $email));
            if ($key === '') {
                continue;
            }
            $normalized[$key] = (string) $name;
        }

        asort($normalized, SORT_NATURAL | SORT_FLAG_CASE);

        return $normalized;
    }

    /** @return array<string, string> email => "Name (email)" */
    public static function options(): array
    {
        $options = [];
        foreach (static::all() as $email => $name) {
            $options[$email] = "{$name} ({$email})";
        }

        return $options;
    }

    public static function has(string $email): bool
    {
        return array_key_exists(strtolower(trim($email)), static::all());
    }
}
