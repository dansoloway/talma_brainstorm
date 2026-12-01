<x-layout :title="__('Choose a part')">
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="{{ route('participant.home') }}" aria-label="TALMA">
            <span class="brand-plate" aria-hidden="true">
                <img class="brand-mark" src="{{ asset('brand/blue-a.png') }}" alt="" width="28" height="28">
                <img class="brand-wordmark" src="{{ asset('brand/wordmark.png') }}" alt="">
            </span>
        </a>
        <div class="topbar-end">
            <span class="who">{{ $participant->name }}</span>
            <x-home-link />
        </div>
    </div>
</header>

<main class="page">
    <p class="eyebrow">{{ __('Welcome') }}</p>
    <h1>{{ __('What would you like to do?') }}</h1>
    <p class="intro">{{ __('Part 1 and Part 3 are individual writing. Part 2 is a group activity — only join if you are starting a group.') }}</p>

    <x-lang-toggle :writing-lang="$writingLang" />

    <div class="hub-links">
        @if ($canPart1)
            @php($part1 = $partSettings['part1'])
            <a class="hub-card" href="{{ route('participant.part1') }}">
                <p class="eyebrow">{{ __('Part 1') }}</p>
                <h2>
                    <span data-lang-panel="en" dir="ltr" lang="en" @if ($writingLang->value !== 'en') hidden @endif>{{ $part1->titleFor('en') }}</span>
                    <span data-lang-panel="he" dir="rtl" lang="he" @if ($writingLang->value !== 'he') hidden @endif>{{ $part1->titleFor('he') }}</span>
                </h2>
                <p>
                    <span data-lang-panel="en" dir="ltr" lang="en" @if ($writingLang->value !== 'en') hidden @endif>{{ $part1->descriptionFor('en') }}</span>
                    <span data-lang-panel="he" dir="rtl" lang="he" @if ($writingLang->value !== 'he') hidden @endif>{{ $part1->descriptionFor('he') }}</span>
                </p>
                @unless ($hasPart1)
                    <p class="hub-note">{{ __('Not ready yet.') }}</p>
                @endunless
            </a>
        @endif

        @if ($canPart2)
            @php($part2 = $partSettings['part2'])
            <a class="hub-card" href="{{ route('part2.entry') }}">
                <p class="eyebrow">{{ __('Part 2') }}</p>
                <h2>
                    <span data-lang-panel="en" dir="ltr" lang="en" @if ($writingLang->value !== 'en') hidden @endif>{{ $part2->titleFor('en') }}</span>
                    <span data-lang-panel="he" dir="rtl" lang="he" @if ($writingLang->value !== 'he') hidden @endif>{{ $part2->titleFor('he') }}</span>
                </h2>
                <p>
                    <span data-lang-panel="en" dir="ltr" lang="en" @if ($writingLang->value !== 'en') hidden @endif>{{ $part2->descriptionFor('en') }}</span>
                    <span data-lang-panel="he" dir="rtl" lang="he" @if ($writingLang->value !== 'he') hidden @endif>{{ $part2->descriptionFor('he') }}</span>
                </p>
                @unless ($hasPart2)
                    <p class="hub-note">{{ __('Not ready yet.') }}</p>
                @endunless
            </a>
        @endif

        @if ($canPart3)
            @php($part3 = $partSettings['part3'])
            <a class="hub-card" href="{{ route('participant.part3') }}">
                <p class="eyebrow">{{ __('Part 3') }}</p>
                <h2>
                    <span data-lang-panel="en" dir="ltr" lang="en" @if ($writingLang->value !== 'en') hidden @endif>{{ $part3->titleFor('en') }}</span>
                    <span data-lang-panel="he" dir="rtl" lang="he" @if ($writingLang->value !== 'he') hidden @endif>{{ $part3->titleFor('he') }}</span>
                </h2>
                <p>
                    <span data-lang-panel="en" dir="ltr" lang="en" @if ($writingLang->value !== 'en') hidden @endif>{{ $part3->descriptionFor('en') }}</span>
                    <span data-lang-panel="he" dir="rtl" lang="he" @if ($writingLang->value !== 'he') hidden @endif>{{ $part3->descriptionFor('he') }}</span>
                </p>
                @unless ($hasPart3)
                    <p class="hub-note">{{ __('Not ready yet.') }}</p>
                @endunless
            </a>
        @endif
    </div>
</main>
<x-lang-toggle-scripts :writing-lang="$writingLang" />
</x-layout>
