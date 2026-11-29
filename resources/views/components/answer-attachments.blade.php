@props([
    'attachments',
    'language',
    'preview' => false,
])

<div class="attachments" data-attachments data-language="{{ $language }}">
    <ul class="attachment-list">
        @foreach ($attachments as $attachment)
            <li class="attachment-item" data-attachment-id="{{ $attachment->id }}">
                @if ($attachment->isLink())
                    <a href="{{ $attachment->url }}" target="_blank" rel="noopener noreferrer">{{ $attachment->displayName() }}</a>
                @else
                    <a href="{{ route('participant.attachment.download', $attachment) }}">{{ $attachment->displayName() }}</a>
                @endif
                @unless ($preview)
                    <button type="button" class="attachment-remove" data-remove-attachment aria-label="{{ __('Remove') }}">×</button>
                @endunless
            </li>
        @endforeach
    </ul>
    @unless ($preview)
        <div class="attachment-actions">
            <label class="btn btn-secondary attachment-upload-btn">
                {{ __('Upload files') }}
                <input type="file" class="attachment-file" multiple hidden>
            </label>
            <button type="button" class="btn btn-secondary attachment-link-btn">{{ __('Add link') }}</button>
        </div>
        <form class="attachment-link-form" hidden>
            <label class="visually-hidden" for="link-url-{{ $language }}-{{ $attributes->get('id') }}">{{ __('Link URL') }}</label>
            <input type="url" class="attachment-link-url" placeholder="{{ __('https://…') }}" required>
            <input type="text" class="attachment-link-title" placeholder="{{ __('Link title (optional)') }}">
            <button type="submit" class="btn btn-primary">{{ __('Save link') }}</button>
            <button type="button" class="btn btn-secondary attachment-link-cancel">{{ __('Cancel') }}</button>
        </form>
        <p class="attachment-status" aria-live="polite"></p>
    @endunless
</div>
