@props(['stage', 'writingLang' => null, 'tag' => 'span'])
@php
    use App\Enums\Language;

    $current = $writingLang instanceof Language
        ? $writingLang
        : (Language::tryFrom((string) $writingLang) ?? Language::English);

    $en = $stage->titleFor(Language::English);
    $he = $stage->titleFor(Language::Hebrew);
@endphp
<{{ $tag }} {{ $attributes->merge(['class' => 'stage-title-bilingual']) }}>
    <span data-lang-panel="en" dir="ltr" lang="en" @if ($current !== Language::English) hidden @endif>{{ $en }}</span>
    <span data-lang-panel="he" dir="rtl" lang="he" @if ($current !== Language::Hebrew) hidden @endif>{{ $he }}</span>
</{{ $tag }}>
