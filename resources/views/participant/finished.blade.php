@php
    use App\Enums\Part;
    $part = $part ?? Part::Part1;
    $stageRoute = $part === Part::Part3 ? 'participant.part3.stage' : 'participant.stage';
@endphp
<x-layout :title="__('Thank you')">
<main class="page page-center">
    <div class="brand-hero">
        <div class="brand-plate">
            <img class="brand-mark" src="{{ asset('brand/blue-a.png') }}" alt="" width="64" height="64">
            <img class="brand-wordmark" src="{{ asset('brand/wordmark-logo.png') }}" alt="TALMA · English for Change">
        </div>
    </div>
    <h1>{{ __('Thank you, :name!', ['name' => $participant->name]) }}</h1>
    <p class="intro">{{ __('Your responses are saved. You can still go back and change anything until the session ends.') }}</p>
    <x-lang-toggle :writing-lang="$writingLang" />
    @if ($lastStage)
        <a class="btn btn-secondary" href="{{ route($stageRoute, $lastStage) }}">{{ __('Back to my responses') }}</a>
    @endif
</main>
<x-lang-toggle-scripts :writing-lang="$writingLang" />
</x-layout>
