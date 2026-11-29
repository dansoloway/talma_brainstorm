<x-layout :title="__('Choose a part')">
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="{{ route('participant.home') }}">
            <span class="brand-plate" aria-hidden="true">
                <img class="brand-mark" src="{{ asset('brand/blue-a.png') }}" alt="" width="28" height="28">
                <img class="brand-wordmark" src="{{ asset('brand/wordmark.png') }}" alt="">
            </span>
            <span class="brand-meta">
                <span class="visually-hidden">TALMA</span>
                <span class="brand-tag">English for Change</span>
            </span>
        </a>
        <div class="topbar-end">
            <span class="who">{{ $participant->name }}</span>
        </div>
    </div>
</header>

<main class="page">
    <p class="eyebrow">{{ __('Welcome') }}</p>
    <h1>{{ __('What would you like to do?') }}</h1>
    <p class="intro">{{ __('Part 1 and Part 3 are individual writing. Part 2 is a group activity — only join if you are starting a group.') }}</p>

    <div class="hub-links">
        @if ($canPart1)
            <a class="hub-card" href="{{ route('participant.part1') }}">
                <p class="eyebrow">{{ __('Part 1') }}</p>
                <h2>{{ __('Individual prompts') }}</h2>
                <p>{{ __('Choose prompts and write on your own across three stages.') }}</p>
                @unless ($hasPart1)
                    <p class="hub-note">{{ __('Not ready yet.') }}</p>
                @endunless
            </a>
        @endif

        @if ($canPart2)
            <a class="hub-card" href="{{ route('part2.entry') }}">
                <p class="eyebrow">{{ __('Part 2') }}</p>
                <h2>{{ __('Group writing') }}</h2>
                <p>{{ __('Pick a group leader and members, then answer three shared prompts together.') }}</p>
                @unless ($hasPart2)
                    <p class="hub-note">{{ __('Not ready yet.') }}</p>
                @endunless
            </a>
        @endif

        @if ($canPart3)
            <a class="hub-card" href="{{ route('participant.part3') }}">
                <p class="eyebrow">{{ __('Part 3') }}</p>
                <h2>{{ __('More individual prompts') }}</h2>
                <p>{{ __('Choose prompts and write on your own — same flow as Part 1.') }}</p>
                @unless ($hasPart3)
                    <p class="hub-note">{{ __('Not ready yet.') }}</p>
                @endunless
            </a>
        @endif
    </div>
</main>
</x-layout>
