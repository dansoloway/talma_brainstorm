@props(['writingLang'])
@php($current = $writingLang instanceof \App\Enums\Language ? $writingLang->value : (string) $writingLang)
<div class="lang-toggle" data-lang-toggle role="group" aria-label="{{ __('Prompt language') }}">
    <span class="lang-toggle-label">{{ __('Show prompts in') }}</span>
    <button type="button"
            class="lang-btn {{ $current === 'en' ? 'is-active' : '' }}"
            data-lang="en"
            aria-pressed="{{ $current === 'en' ? 'true' : 'false' }}">{{ __('English') }}</button>
    <button type="button"
            class="lang-btn {{ $current === 'he' ? 'is-active' : '' }}"
            data-lang="he"
            aria-pressed="{{ $current === 'he' ? 'true' : 'false' }}">{{ __('Hebrew') }}</button>
</div>
