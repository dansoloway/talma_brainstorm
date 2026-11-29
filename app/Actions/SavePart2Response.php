<?php

namespace App\Actions;

use App\Enums\Language;
use App\Models\Part2Group;
use App\Models\Part2Prompt;
use App\Models\Part2Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type SaveResult array{saved_at: ?Carbon, applied: bool, body: string, answers: array{en: string, he: string}}
 */
class SavePart2Response
{
    /**
     * @return SaveResult
     */
    public function __invoke(
        Part2Group $group,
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
        $seqKey = $key === 'he' ? 'save_seq_he' : 'save_seq_en';

        $response = Part2Response::where('part2_group_id', $group->id)
            ->where('part2_prompt_id', $promptId)
            ->first();

        if ($response) {
            $answers = $response->answersMap();
            $current = $answers[$key];
            $currentSeq = (int) $response->{$seqKey};

            if ($clientSeq !== null && $clientSeq <= $currentSeq) {
                return $this->result($response->last_saved_at, false, $current, $answers);
            }

            if ($current === $body) {
                if ($clientSeq !== null && $clientSeq > $currentSeq) {
                    Part2Response::whereKey($response->id)->update([
                        $seqKey => $clientSeq,
                        'save_seq' => max((int) $response->save_seq_en, (int) $response->save_seq_he, $clientSeq),
                    ]);
                }

                return $this->result($response->last_saved_at, false, $current, $answers);
            }

            if ($body === '' && ! $clear) {
                return $this->result($response->last_saved_at, false, $current, $answers);
            }

            $answers[$key] = $body;
            $response->setAnswersMap($answers);
            if ($clientSeq !== null) {
                $response->{$seqKey} = $clientSeq;
            }
            $response->save_seq = max((int) $response->save_seq_en, (int) $response->save_seq_he);
            $response->last_saved_at = now();
            $response->save();

            return $this->result($response->last_saved_at, true, $body, $response->answersMap());
        }

        if ($body === '') {
            return $this->result(null, false, '', ['en' => '', 'he' => '']);
        }

        $prompt = Part2Prompt::findOrFail($promptId);
        $answers = ['en' => '', 'he' => ''];
        $answers[$key] = $body;
        $now = now();

        $response = new Part2Response([
            'prompt_body_snapshot' => json_encode($prompt->bodiesSnapshot(), JSON_UNESCAPED_UNICODE),
            'last_saved_at' => $now,
            'save_seq_en' => 0,
            'save_seq_he' => 0,
        ]);
        $response->part2_group_id = $group->id;
        $response->part2_prompt_id = $prompt->id;
        $response->setAnswersMap($answers);
        if ($clientSeq !== null) {
            $response->{$seqKey} = $clientSeq;
        }
        $response->save_seq = max((int) $response->save_seq_en, (int) $response->save_seq_he);

        try {
            $response->save();
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return $this->__invoke($group, $promptId, $body, $clear, $clientSeq, $language);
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
