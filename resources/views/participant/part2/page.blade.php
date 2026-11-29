<x-layout :title="__('Part 2 · Page :n', ['n' => $number])">
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="{{ route('participant.home') }}" data-nav>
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
            <nav class="stage-nav" aria-label="{{ __('Part 2 pages') }}">
                @foreach ($prompts as $i => $p)
                    <a href="{{ route('part2.page', $p) }}"
                       class="stage-dot {{ $p->id === $prompt->id ? 'is-current' : '' }}"
                       data-nav
                       title="{{ __('Page :n', ['n' => $i + 1]) }}"
                       @if ($p->id === $prompt->id) aria-current="page" @endif>{{ $i + 1 }}</a>
                @endforeach
            </nav>
        </div>
    </div>
</header>

<main class="page">
    <p class="eyebrow">{{ __('Part 2') }} · {{ __('Page :n of :total', ['n' => $number, 'total' => $prompts->count()]) }}</p>
    <p class="group-meta">
        {{ __('Leader: :name', ['name' => $group->leader->name]) }}
        @if ($group->members->isNotEmpty())
            · {{ __('Members: :names', ['names' => $group->members->pluck('name')->join(', ')]) }}
        @endif
        · <a href="{{ route('part2.setup') }}" data-nav>{{ __('Edit group') }}</a>
    </p>

    <x-lang-toggle :writing-lang="$writingLang" />

    <article class="part2-prompt">
        <x-prompt-text :prompt="$prompt" :writing-lang="$writingLang" class="part2-prompt-text" />
    </article>

    <div class="toast" id="toast" role="alert" hidden></div>

    <div class="part2-writer">
        <div class="answer-block" data-answer-lang="en">
            <p class="answer-label">{{ __('English answer') }}</p>
            <label class="visually-hidden" for="part2-answer-en">{{ __('English answer') }}</label>
            <textarea id="part2-answer-en"
                      class="answer part2-answer"
                      rows="10"
                      dir="ltr"
                      lang="en"
                      placeholder="Write here…">{{ $answers['en'] }}</textarea>
            <p class="status" data-status aria-live="polite"></p>
        </div>
        <div class="answer-block" data-answer-lang="he">
            <p class="answer-label">{{ __('Hebrew answer') }}</p>
            <label class="visually-hidden" for="part2-answer-he">{{ __('Hebrew answer') }}</label>
            <textarea id="part2-answer-he"
                      class="answer part2-answer"
                      rows="10"
                      dir="rtl"
                      lang="he"
                      placeholder="כתבו כאן…">{{ $answers['he'] }}</textarea>
            <p class="status" data-status aria-live="polite"></p>
        </div>
    </div>

    <footer class="pager">
        @if ($previous)
            <a class="btn btn-secondary" data-nav href="{{ route('part2.page', $previous) }}">{{ __('Back') }}</a>
        @else
            <a class="btn btn-secondary" data-nav href="{{ route('part2.setup') }}">{{ __('Group setup') }}</a>
        @endif

        @if ($next)
            <a class="btn btn-primary" data-nav href="{{ route('part2.page', $next) }}">{{ __('Next') }}</a>
        @else
            <form method="post" action="{{ route('part2.done') }}" data-done>
                @csrf
                <button class="btn btn-primary" type="submit">{{ __('Done') }}</button>
            </form>
        @endif
    </footer>
</main>

@php($part2Config = [
    'participantId' => $participant->id,
    'groupId' => $group->id,
    'promptId' => $prompt->id,
    'savedAt' => $savedAt?->getTimestampMs() ?? 0,
    'writingLang' => $writingLang->value,
    'urls' => [
        'save' => url('/api/part2/prompts/__ID__/response'),
        'ping' => url('/api/ping'),
        'writingLanguage' => url('/api/writing-language'),
    ],
    'text' => [
        'saving' => __('Saving…'),
        'saved' => __('Saved'),
        'retrying' => __('Not saved, retrying…'),
        'signedOut' => __('Signed out. Sign in with Google again. Your text is kept on this device.'),
        'network' => __('Could not reach the server. Please try again.'),
        'leaveUnsaved' => __('Some text has not reached the server yet. It is kept on this device and will be saved when you come back. Leave anyway?'),
    ],
])
<script type="application/json" id="part2-config">{!! json_encode($part2Config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ asset('js/lang-toggle.js') }}?v={{ filemtime(public_path('js/lang-toggle.js')) }}"></script>
<script src="{{ asset('js/part2.js') }}?v={{ filemtime(public_path('js/part2.js')) }}"></script>
</x-layout>
