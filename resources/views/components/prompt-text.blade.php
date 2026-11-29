@props(['prompt', 'writingLang' => null, 'snapshotBodies' => null, 'snapshotDetails' => null])
@php
    use App\Enums\Language;

    $current = $writingLang instanceof Language
        ? $writingLang
        : (Language::tryFrom((string) $writingLang) ?? Language::English);

    $bodies = $snapshotBodies ?? (
        method_exists($prompt, 'bodiesSnapshot')
            ? $prompt->bodiesSnapshot()
            : ['en' => (string) $prompt->body, 'he' => '']
    );
    $details = $snapshotDetails ?? (
        method_exists($prompt, 'detailsSnapshot')
            ? $prompt->detailsSnapshot()
            : ['en' => $prompt->details, 'he' => null]
    );

    $enBody = ($bodies['en'] ?? '') !== '' ? $bodies['en'] : ($bodies['he'] ?? '');
    $heBody = ($bodies['he'] ?? '') !== '' ? $bodies['he'] : ($bodies['en'] ?? '');
    $enDetails = filled($details['en'] ?? null) ? $details['en'] : (
        (($bodies['en'] ?? '') === '' && filled($details['he'] ?? null)) ? $details['he'] : null
    );
    $heDetails = filled($details['he'] ?? null) ? $details['he'] : (
        (($bodies['he'] ?? '') === '' && filled($details['en'] ?? null)) ? $details['en'] : null
    );
@endphp
<span {{ $attributes->merge(['class' => 'prompt-bilingual']) }}>
    <span class="prompt-copy" data-lang-panel="en" dir="ltr" lang="en" @if ($current !== Language::English) hidden @endif>
        <span class="prompt-text">{{ $enBody }}</span>
        @if (filled($enDetails))
            <span class="prompt-details">{{ $enDetails }}</span>
        @endif
    </span>
    <span class="prompt-copy" data-lang-panel="he" dir="rtl" lang="he" @if ($current !== Language::Hebrew) hidden @endif>
        <span class="prompt-text">{{ $heBody }}</span>
        @if (filled($heDetails))
            <span class="prompt-details">{{ $heDetails }}</span>
        @endif
    </span>
</span>
