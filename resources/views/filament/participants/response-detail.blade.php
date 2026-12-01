@php
    /** @var \App\Models\Response $record */
    $record = $getRecord();
    $prompts = $record->promptBodiesFromSnapshot();
    $details = $record->promptDetailsFromSnapshot();
    $answers = $record->answersMap();
    $attachments = $record->attachments;
    $enAttachments = $attachments->filter(fn ($a) => ($a->answer_language->value ?? $a->answer_language) === 'en')->values();
    $heAttachments = $attachments->filter(fn ($a) => ($a->answer_language->value ?? $a->answer_language) === 'he')->values();
@endphp

<div class="space-y-4 rounded-xl bg-gray-50 p-4 text-sm dark:bg-white/5">
    <div class="grid gap-4 md:grid-cols-2">
        <section class="space-y-2">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">English</h3>
            <div>
                <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Prompt</p>
                <p class="whitespace-pre-line text-gray-950 dark:text-white" dir="ltr" lang="en">{{ $prompts['en'] !== '' ? $prompts['en'] : '—' }}</p>
                @if (filled($details['en'] ?? null))
                    <p class="mt-1 whitespace-pre-line text-gray-600 dark:text-gray-300" dir="ltr" lang="en">{{ $details['en'] }}</p>
                @endif
            </div>
            <div>
                <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Answer</p>
                <p class="whitespace-pre-line text-gray-950 dark:text-white" dir="ltr" lang="en">{{ $answers['en'] !== '' ? $answers['en'] : '—' }}</p>
            </div>
            <div>
                <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Files / links</p>
                @if ($enAttachments->isEmpty())
                    <p class="text-gray-500 dark:text-gray-400">—</p>
                @else
                    <ul class="space-y-1">
                        @foreach ($enAttachments as $attachment)
                            <li>
                                @if ($attachment->isLink())
                                    <a
                                        href="{{ $attachment->url }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="font-medium text-primary-600 underline decoration-primary-600/30 underline-offset-2 hover:decoration-primary-600 dark:text-primary-400"
                                    >{{ $attachment->displayName() }}</a>
                                @else
                                    <a
                                        href="{{ route('participant.attachment.download', $attachment) }}"
                                        class="font-medium text-primary-600 underline decoration-primary-600/30 underline-offset-2 hover:decoration-primary-600 dark:text-primary-400"
                                    >Download {{ $attachment->displayName() }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <section class="space-y-2">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Hebrew</h3>
            <div>
                <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Prompt</p>
                <p class="whitespace-pre-line text-gray-950 dark:text-white" dir="rtl" lang="he">{{ $prompts['he'] !== '' ? $prompts['he'] : '—' }}</p>
                @if (filled($details['he'] ?? null))
                    <p class="mt-1 whitespace-pre-line text-gray-600 dark:text-gray-300" dir="rtl" lang="he">{{ $details['he'] }}</p>
                @endif
            </div>
            <div>
                <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Answer</p>
                <p class="whitespace-pre-line text-gray-950 dark:text-white" dir="rtl" lang="he">{{ $answers['he'] !== '' ? $answers['he'] : '—' }}</p>
            </div>
            <div>
                <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Files / links</p>
                @if ($heAttachments->isEmpty())
                    <p class="text-gray-500 dark:text-gray-400">—</p>
                @else
                    <ul class="space-y-1">
                        @foreach ($heAttachments as $attachment)
                            <li>
                                @if ($attachment->isLink())
                                    <a
                                        href="{{ $attachment->url }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="font-medium text-primary-600 underline decoration-primary-600/30 underline-offset-2 hover:decoration-primary-600 dark:text-primary-400"
                                    >{{ $attachment->displayName() }}</a>
                                @else
                                    <a
                                        href="{{ route('participant.attachment.download', $attachment) }}"
                                        class="font-medium text-primary-600 underline decoration-primary-600/30 underline-offset-2 hover:decoration-primary-600 dark:text-primary-400"
                                    >Download {{ $attachment->displayName() }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
</div>
