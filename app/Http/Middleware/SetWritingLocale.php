<?php

namespace App\Http\Middleware;

use App\Support\WritingLanguage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetWritingLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // Keep Filament admin on the app default locale; bilingual editing stays dual-field.
        if ($request->is('admin', 'admin/*', 'livewire/*')) {
            return $next($request);
        }

        $language = WritingLanguage::fromRequest($request);
        App::setLocale($language->value);
        View::share('writingLang', $language);

        return $next($request);
    }
}
