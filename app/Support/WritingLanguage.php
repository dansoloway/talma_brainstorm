<?php

namespace App\Support;

use App\Enums\Language;
use Illuminate\Http\Request;

class WritingLanguage
{
    public const SESSION_KEY = 'writing_language';

    public static function fromRequest(Request $request): Language
    {
        $value = $request->session()->get(self::SESSION_KEY);

        return Language::tryFrom((string) $value) ?? Language::English;
    }

    public static function store(Request $request, Language $language): void
    {
        $request->session()->put(self::SESSION_KEY, $language->value);
    }

    public static function tryFrom(?string $value): ?Language
    {
        return Language::tryFrom((string) $value);
    }
}
