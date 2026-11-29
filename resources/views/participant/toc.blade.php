@php
    use App\Enums\Part;
    $part = $part ?? Part::Part1;
    $stageRoute = $part === Part::Part3 ? 'participant.part3.stage' : 'participant.stage';
@endphp
<x-layout :title="__('Overview')">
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
            <a class="topbar-link" href="{{ route('participant.home') }}">{{ __('All parts') }}</a>
            <nav class="stage-nav" aria-label="{{ __('Stages') }}">
                @foreach ($stages as $i => $s)
                    <a href="{{ route($stageRoute, $s) }}"
                       class="stage-dot"
                       title="{{ $s->titleFor($writingLang) }}">{{ $i + 1 }}</a>
                @endforeach
            </nav>
        </div>
    </div>
</header>

<main class="page">
    <p class="eyebrow">{{ __($part->label()) }} · {{ __('Overview') }}</p>
    <h1>{{ __('What you will write') }}</h1>
    <p class="intro">
        {{ __('Here are all the prompts, grouped by stage. This page is read-only — start when you are ready.') }}
    </p>

    <x-lang-toggle :writing-lang="$writingLang" />

    <div class="toc">
        @foreach ($stages as $i => $stage)
            <section class="toc-stage" aria-labelledby="toc-stage-{{ $stage->id }}">
                <header class="toc-stage-head">
                    <p class="eyebrow">{{ __('Stage :n of :total', ['n' => $i + 1, 'total' => $stages->count()]) }}</p>
                    <x-stage-title :stage="$stage" :writing-lang="$writingLang" tag="h2" id="toc-stage-{{ $stage->id }}" />
                </header>

                <ol class="toc-prompts">
                    @forelse ($stage->prompts as $prompt)
                        <li class="toc-prompt">
                            <span class="toc-num" aria-hidden="true">{{ $loop->iteration }}</span>
                            <x-prompt-text :prompt="$prompt" :writing-lang="$writingLang" />
                        </li>
                    @empty
                        <li class="empty">{{ __('No prompts on this stage yet.') }}</li>
                    @endforelse
                </ol>
            </section>
        @endforeach
    </div>

    <footer class="pager">
        <span></span>
        <a class="btn btn-primary" href="{{ route($stageRoute, $firstStage) }}">{{ __('Start writing') }}</a>
    </footer>
</main>
@php($tocConfig = [
    'writingLang' => $writingLang->value,
    'urls' => [
        'writingLanguage' => url('/api/writing-language'),
        'ping' => url('/api/ping'),
    ],
])
<script type="application/json" id="lang-toggle-config">{!! json_encode($tocConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ asset('js/lang-toggle.js') }}?v={{ filemtime(public_path('js/lang-toggle.js')) }}"></script>
</x-layout>
