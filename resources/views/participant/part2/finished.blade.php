<x-layout :title="__('Thank you')">
<main class="page page-center">
    <div class="brand-hero">
        <div class="brand-plate">
            <img class="brand-mark" src="{{ asset('brand/blue-a.png') }}" alt="" width="64" height="64">
            <img class="brand-wordmark" src="{{ asset('brand/wordmark-logo.png') }}" alt="TALMA · English for Change">
        </div>
    </div>
    <h1>{{ __('Thank you, :name!', ['name' => $participant->name]) }}</h1>
    <p class="intro">{{ __('Your group responses are saved. You can still go back and change anything until the session ends.') }}</p>
    <x-lang-toggle :writing-lang="$writingLang" />
    @if ($group)
        <p class="group-meta">
            {{ __('Leader: :name', ['name' => $group->leader->name]) }}
            @if ($group->members->isNotEmpty())
                · {{ __('Members: :names', ['names' => $group->members->pluck('name')->join(', ')]) }}
            @endif
        </p>
    @endif
    <div class="hub-links hub-links-inline">
        @if ($lastPrompt)
            <a class="btn btn-secondary" href="{{ route('part2.page', $lastPrompt) }}">{{ __('Back to group responses') }}</a>
        @endif
        <a class="btn btn-primary" href="{{ route('participant.home') }}">{{ __('All parts') }}</a>
    </div>
</main>
<x-lang-toggle-scripts :writing-lang="$writingLang" />
</x-layout>
