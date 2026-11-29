<?php

namespace App\Models;

use App\Enums\Language;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ResponseAttachment extends Model
{
    public const KIND_FILE = 'file';

    public const KIND_LINK = 'link';

    public const MAX_PER_LANGUAGE = 10;

    public const MAX_FILE_KB = 20480; // 20 MB

    /** @var list<string> */
    public const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain',
        'text/csv',
        'application/zip',
    ];

    protected $fillable = [
        'answer_language',
        'kind',
        'disk',
        'path',
        'original_filename',
        'mime',
        'size',
        'url',
        'title',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'answer_language' => Language::class,
            'size' => 'integer',
            'sort' => 'integer',
        ];
    }

    public function response(): BelongsTo
    {
        return $this->belongsTo(Response::class);
    }

    public function isFile(): bool
    {
        return $this->kind === self::KIND_FILE;
    }

    public function isLink(): bool
    {
        return $this->kind === self::KIND_LINK;
    }

    public function displayName(): string
    {
        if ($this->isLink()) {
            return $this->title ?: $this->url ?: 'Link';
        }

        return $this->original_filename ?: 'File';
    }

    /** @return array<string, mixed> */
    public function toParticipantArray(): array
    {
        return [
            'id' => $this->id,
            'language' => $this->answer_language instanceof Language
                ? $this->answer_language->value
                : (string) $this->answer_language,
            'kind' => $this->kind,
            'name' => $this->displayName(),
            'url' => $this->isLink()
                ? $this->url
                : route('participant.attachment.download', $this),
            'mime' => $this->mime,
            'size' => $this->size,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (ResponseAttachment $attachment) {
            if ($attachment->isFile() && $attachment->path) {
                Storage::disk($attachment->disk ?: 'local')->delete($attachment->path);
            }
        });
    }
}
