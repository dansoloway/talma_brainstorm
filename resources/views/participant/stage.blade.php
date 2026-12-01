@php
    use App\Enums\Part;
    $part = $part ?? Part::Part1;
    $overviewRoute = $overviewRoute ?? 'participant.part1';
    $stageRouteName = $stageRoute ?? 'participant.stage';
    $doneRouteName = $doneRoute ?? 'participant.done';
    $stageUrl = function ($s) use ($preview, $viewingAs, $participant, $stageRouteName) {
        if ($viewingAs) {
            return route('admin.view-as.stage', [$participant, $s]);
        }

        return $preview ? route('admin.preview', $s) : route($stageRouteName, $s);
    };
@endphp

<x-layout :title="__('Stage :n', ['n' => $number]).' · '.$stage->titleFor($writingLang)">

@if ($viewingAs)
    <div class="preview-banner">
        {{ __('Viewing as :name (read-only)', ['name' => $participant->name]) }}
        <a href="{{ \App\Filament\Resources\Participants\ParticipantResource::getUrl('view', ['record' => $participant]) }}">{{ __('Leave') }}</a>
    </div>
@elseif ($preview)
    <div class="preview-banner">{{ __('Preview: this is what participants see. Nothing you do here is saved.') }}</div>
@endif

<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="{{ $viewingAs ? route('admin.view-as', $participant) : ($preview ? route('admin.preview', $stage) : route('participant.home')) }}" aria-label="TALMA" @if (! $preview && ! $viewingAs) data-nav @endif>
            <span class="brand-plate" aria-hidden="true">
                <img class="brand-mark" src="{{ asset('brand/blue-a.png') }}" alt="" width="28" height="28">
                <img class="brand-wordmark" src="{{ asset('brand/wordmark.png') }}" alt="">
            </span>
        </a>
        <div class="topbar-end">
            @if ($participant)
                <span class="who">{{ $participant->name }}</span>
            @endif
            @if (! $preview && ! $viewingAs)
                <x-home-link flush />
            @endif
            <nav class="stage-nav" aria-label="{{ __('Stages') }}">
                @foreach ($stages as $i => $s)
                    <a href="{{ $stageUrl($s) }}"
                       class="stage-dot {{ $s->id === $stage->id ? 'is-current' : '' }}"
                       data-nav
                       title="{{ $s->titleFor($writingLang) }}"
                       @if ($s->id === $stage->id) aria-current="page" @endif>{{ $i + 1 }}</a>
                @endforeach
            </nav>
        </div>
    </div>
</header>

<main class="page">
    <p class="eyebrow">{{ __($part->label()) }} · {{ __('Stage :n of :total', ['n' => $number, 'total' => $stages->count()]) }}</p>
    <x-stage-title :stage="$stage" :writing-lang="$writingLang" tag="h1" />
    <p class="intro">
        {{ __('Choose between 1 and :max prompts and write a response to each. Your writing saves automatically as you type.', ['max' => $maxPerStage]) }}
    </p>

    <x-lang-toggle :writing-lang="$writingLang" />

    <p class="counter" id="counter" aria-live="polite"></p>
    <div class="toast" id="toast" role="alert" hidden></div>

    <ol class="prompts">
        @forelse ($prompts as $prompt)
            @php($r = $responses->get($prompt->id))
            @php($selected = (bool) $r?->is_selected)
            @php($answers = $r ? $r->answersMap() : ['en' => '', 'he' => ''])
            @php($attachments = $r?->attachments ?? collect())
            @php($enAttachments = $attachments->filter(fn ($a) => ($a->answer_language->value ?? $a->answer_language) === 'en')->values())
            @php($heAttachments = $attachments->filter(fn ($a) => ($a->answer_language->value ?? $a->answer_language) === 'he')->values())
            <li class="prompt {{ $selected ? 'is-selected' : '' }}"
                data-prompt-id="{{ $prompt->id }}"
                data-selected="{{ $selected ? 1 : 0 }}"
                data-saved-at="{{ $r?->last_saved_at?->getTimestampMs() ?? 0 }}">
                <label class="pick">
                    <input type="checkbox" class="pick-box" @checked($selected) @disabled($preview)>
                    <x-prompt-text :prompt="$prompt" :writing-lang="$writingLang" />
                </label>
                <div class="writer" @if (! $selected) hidden @endif>
                    <div class="answers">
                        <div class="answer-block" data-answer-lang="en" @if ($writingLang->value !== 'en') hidden @endif>
                            <p class="answer-label">{{ __('English answer') }}</p>
                            <textarea class="answer"
                                      rows="5"
                                      dir="ltr"
                                      lang="en"
                                      aria-label="{{ __('English answer') }}"
                                      placeholder="{{ __('Write here…') }}"
                                      @readonly($preview)>{{ $answers['en'] }}</textarea>
                            <span class="status" aria-live="polite"></span>
                            <x-answer-attachments
                                :attachments="$enAttachments"
                                language="en"
                                :preview="$preview"
                            />
                        </div>
                        <div class="answer-block" data-answer-lang="he" @if ($writingLang->value !== 'he') hidden @endif>
                            <p class="answer-label">{{ __('Hebrew answer') }}</p>
                            <textarea class="answer"
                                      rows="5"
                                      dir="rtl"
                                      lang="he"
                                      aria-label="{{ __('Hebrew answer') }}"
                                      placeholder="{{ __('Write here…') }}"
                                      @readonly($preview)>{{ $answers['he'] }}</textarea>
                            <span class="status" aria-live="polite"></span>
                            <x-answer-attachments
                                :attachments="$heAttachments"
                                language="he"
                                :preview="$preview"
                            />
                        </div>
                    </div>
                </div>
                <p class="kept-note" @if ($selected || ! ($r?->hasText() ?? false)) hidden @endif>
                    {{ __('Your text is kept. Choose this prompt again to bring it back.') }}
                </p>
            </li>
        @empty
            <li class="empty">{{ __('No prompts on this stage yet.') }}</li>
        @endforelse
    </ol>

    <footer class="pager">
        @if ($previous)
            <a class="btn btn-secondary" data-nav href="{{ $stageUrl($previous) }}">{{ __('Back') }}</a>
        @elseif (! $preview)
            <a class="btn btn-secondary" data-nav href="{{ route($overviewRoute) }}">{{ __('Overview') }}</a>
        @else
            <span></span>
        @endif

        @if ($next)
            <a class="btn btn-primary" data-nav href="{{ $stageUrl($next) }}">{{ __('Next') }}</a>
        @elseif (! $preview)
            <form method="post" action="{{ route($doneRouteName) }}" data-done>
                @csrf
                <button class="btn btn-primary" type="submit">{{ __('Done') }}</button>
            </form>
        @endif
    </footer>
</main>

@php($stageConfig = [
    'preview' => $preview,
    'participantId' => $participant?->id,
    'max' => $maxPerStage,
    'writingLang' => $writingLang->value,
    'urls' => [
        'select' => url('/api/prompts/__ID__/select'),
        'deselect' => url('/api/prompts/__ID__/deselect'),
        'save' => url('/api/prompts/__ID__/response'),
        'upload' => url('/api/prompts/__ID__/attachments'),
        'link' => url('/api/prompts/__ID__/attachment-links'),
        'destroyAttachment' => url('/api/attachments/__ID__'),
        'ping' => url('/api/ping'),
        'writingLanguage' => url('/api/writing-language'),
    ],
    'text' => [
        'saving' => __('Saving…'),
        'saved' => __('Saved'),
        'retrying' => __('Not saved, retrying…'),
        'signedOut' => __('Signed out. Sign in with Google again. Your text is kept on this device.'),
        'previewNote' => __('Preview: not saved'),
        'counter' => __(':n of :max chosen'),
        'counterNone' => __('Choose at least one prompt.'),
        'atMax' => __('You can choose up to :max prompts. Drop one before picking another.', ['max' => $maxPerStage]),
        'network' => __('Could not reach the server. Please try again.'),
        'leaveUnsaved' => __('Some text has not reached the server yet. It is kept on this device and will be saved when you come back to this stage. Leave anyway?'),
        'upload' => __('Upload files'),
        'addLink' => __('Add link'),
        'linkUrl' => __('Link URL'),
        'linkTitle' => __('Link title (optional)'),
        'remove' => __('Remove'),
        'uploading' => __('Uploading…'),
        'uploadFailed' => __('Upload failed. Please try again.'),
        'linkFailed' => __('Could not save the link.'),
    ],
])
<script type="application/json" id="stage-config">{!! json_encode($stageConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ asset('js/lang-toggle.js') }}?v={{ filemtime(public_path('js/lang-toggle.js')) }}"></script>
<script src="{{ asset('js/stage.js') }}?v={{ filemtime(public_path('js/stage.js')) }}"></script>
</x-layout>
