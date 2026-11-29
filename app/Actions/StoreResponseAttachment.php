<?php

namespace App\Actions;

use App\Enums\Language;
use App\Models\Participant;
use App\Models\Prompt;
use App\Models\Response;
use App\Models\ResponseAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreResponseAttachment
{
    public function storeFile(Participant $participant, Prompt $prompt, Language $language, UploadedFile $file): ResponseAttachment
    {
        $this->assertMime($file);

        return DB::transaction(function () use ($participant, $prompt, $language, $file) {
            $response = $this->ensureResponse($participant, $prompt);
            $this->assertUnderLimit($response, $language);

            $path = $file->store(
                "response-attachments/{$response->id}/{$language->value}",
                'local',
            );

            $attachment = new ResponseAttachment([
                'answer_language' => $language,
                'kind' => ResponseAttachment::KIND_FILE,
                'disk' => 'local',
                'path' => $path,
                'original_filename' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType() ?: $file->getClientMimeType(),
                'size' => $file->getSize(),
                'sort' => $this->nextSort($response, $language),
            ]);
            $attachment->response_id = $response->id;
            $attachment->save();

            return $attachment;
        });
    }

    public function storeLink(Participant $participant, Prompt $prompt, Language $language, string $url, ?string $title = null): ResponseAttachment
    {
        $url = trim($url);
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $url)) {
            throw ValidationException::withMessages([
                'url' => __('Enter a valid http or https link.'),
            ]);
        }

        return DB::transaction(function () use ($participant, $prompt, $language, $url, $title) {
            $response = $this->ensureResponse($participant, $prompt);
            $this->assertUnderLimit($response, $language);

            $attachment = new ResponseAttachment([
                'answer_language' => $language,
                'kind' => ResponseAttachment::KIND_LINK,
                'url' => $url,
                'title' => filled($title) ? trim($title) : null,
                'sort' => $this->nextSort($response, $language),
            ]);
            $attachment->response_id = $response->id;
            $attachment->save();

            return $attachment;
        });
    }

    private function ensureResponse(Participant $participant, Prompt $prompt): Response
    {
        $response = Response::where('participant_id', $participant->id)
            ->where('prompt_id', $prompt->id)
            ->lockForUpdate()
            ->first();

        if ($response) {
            return $response;
        }

        $response = new Response(['is_selected' => true]);
        $response->participant_id = $participant->id;
        $response->prompt_id = $prompt->id;
        $response->stage_id = $prompt->stage_id;
        $response->prompt_body_snapshot = json_encode($prompt->bodiesSnapshot(), JSON_UNESCAPED_UNICODE);
        $response->prompt_details_snapshot = json_encode($prompt->detailsSnapshot(), JSON_UNESCAPED_UNICODE);
        $response->setAnswersMap(['en' => '', 'he' => '']);
        $response->answer_save_seqs = ['en' => 0, 'he' => 0];
        $response->save();

        return $response;
    }

    private function assertUnderLimit(Response $response, Language $language): void
    {
        $count = $response->attachments()
            ->where('answer_language', $language->value)
            ->count();

        if ($count >= ResponseAttachment::MAX_PER_LANGUAGE) {
            throw ValidationException::withMessages([
                'file' => __('You can add up to :max files or links per answer.', [
                    'max' => ResponseAttachment::MAX_PER_LANGUAGE,
                ]),
            ]);
        }
    }

    private function nextSort(Response $response, Language $language): int
    {
        return (int) $response->attachments()
            ->where('answer_language', $language->value)
            ->max('sort') + 1;
    }

    private function assertMime(UploadedFile $file): void
    {
        $mime = $file->getMimeType() ?: $file->getClientMimeType();

        if (! in_array($mime, ResponseAttachment::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'file' => __('That file type is not allowed.'),
            ]);
        }
    }
}
