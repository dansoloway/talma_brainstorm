<?php

namespace App\Actions;

use App\Enums\Language;
use App\Models\Participant;
use App\Models\Prompt;
use App\Models\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * The hot path: called every ~2 seconds per person while they type.
 * Keep it to one read and at most one write. No events, mail or extra lookups.
 *
 * @phpstan-type SaveResult array{saved_at: ?Carbon, applied: bool, body: string, answers: array{en: string, he: string}}
 */
class SaveResponse
{
    /**
     * @param  bool  $clear  true only when the person really emptied the box themselves
     * @param  int|null  $clientSeq  monotonic per-language sequence from the browser; older seqs are ignored
     * @return SaveResult
     */
    public function __invoke(
        Participant $participant,
        int $promptId,
        string $body,
        bool $clear = false,
        ?int $clientSeq = null,
        string $language = 'en',
    ): array {
        $lang = Language::tryFrom($language);
        if (! $lang) {
            throw ValidationException::withMessages([
                'language' => __('Choose English or Hebrew.'),
            ]);
        }
        $key = $lang->value;

        $response = Response::where('participant_id', $participant->id)
            ->where('prompt_id', $promptId)
            ->first();

        if ($response) {
            $answers = $response->answersMap();
            $seqs = $response->answerSaveSeqsMap();
            $current = $answers[$key];

            if ($clientSeq !== null && $clientSeq <= $seqs[$key]) {
                return $this->result($response->last_saved_at, false, $current, $answers);
            }

            if ($current === $body) {
                if ($clientSeq !== null && $clientSeq > $seqs[$key]) {
                    $seqs[$key] = $clientSeq;
                    Response::whereKey($response->id)->update([
                        'answer_save_seqs' => $seqs,
                        'save_seq' => max($seqs['en'], $seqs['he']),
                    ]);
                }

                return $this->result($response->last_saved_at, false, $current, $answers);
            }

            if ($body === '' && ! $clear) {
                return $this->result($response->last_saved_at, false, $current, $answers);
            }

            $answers[$key] = $body;
            if ($clientSeq !== null) {
                $seqs[$key] = $clientSeq;
            }

            $response->setAnswersMap($answers);
            $response->answer_save_seqs = $seqs;
            $response->save_seq = max($seqs['en'], $seqs['he']);
            $response->last_saved_at = now();
            $response->save();

            return $this->result($response->last_saved_at, true, $body, $response->answersMap());
        }

        if ($body === '') {
            return $this->result(null, false, '', ['en' => '', 'he' => '']);
        }

        $prompt = Prompt::findOrFail($promptId);
        $answers = ['en' => '', 'he' => ''];
        $answers[$key] = $body;
        $seqs = ['en' => 0, 'he' => 0];
        if ($clientSeq !== null) {
            $seqs[$key] = $clientSeq;
        }

        $now = now();
        $response = new Response(['is_selected' => false, 'last_saved_at' => $now]);
        $response->participant_id = $participant->id;
        $response->prompt_id = $prompt->id;
        $response->stage_id = $prompt->stage_id;
        $response->prompt_body_snapshot = json_encode($prompt->bodiesSnapshot(), JSON_UNESCAPED_UNICODE);
        $response->prompt_details_snapshot = json_encode($prompt->detailsSnapshot(), JSON_UNESCAPED_UNICODE);
        $response->setAnswersMap($answers);
        $response->answer_save_seqs = $seqs;
        $response->save_seq = max($seqs['en'], $seqs['he']);

        try {
            $response->save();
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return $this->__invoke($participant, $promptId, $body, $clear, $clientSeq, $language);
        }

        return $this->result($now, true, $body, $response->answersMap());
    }

    /**
     * @param  array{en: string, he: string}  $answers
     * @return SaveResult
     */
    private function result(?Carbon $savedAt, bool $applied, string $body, array $answers): array
    {
        return [
            'saved_at' => $savedAt,
            'applied' => $applied,
            'body' => $body,
            'answers' => $answers,
        ];
    }
}
