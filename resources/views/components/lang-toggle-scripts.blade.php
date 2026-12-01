@props(['writingLang'])
@php
    $current = $writingLang instanceof \App\Enums\Language
        ? $writingLang->value
        : (string) $writingLang;
    $config = [
        'writingLang' => $current,
        'urls' => [
            'writingLanguage' => url('/api/writing-language'),
        ],
    ];
@endphp
<script type="application/json" id="lang-toggle-config">{!! json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ asset('js/lang-toggle.js') }}?v={{ filemtime(public_path('js/lang-toggle.js')) }}"></script>
