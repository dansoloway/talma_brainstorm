<?php

namespace Database\Factories;

use App\Models\Participant;
use App\Models\Prompt;
use App\Models\Response;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Response> */
class ResponseFactory extends Factory
{
    public function definition(): array
    {
        $body = fake()->paragraphs(2, true);

        return [
            'body' => $body,
            'answers' => ['en' => $body, 'he' => ''],
            'answer_save_seqs' => ['en' => 0, 'he' => 0],
            'is_selected' => true,
            'last_saved_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Response $response) {
            $response->participant_id ??= Participant::factory()->create()->id;
            $prompt = $response->prompt_id ? Prompt::find($response->prompt_id) : Prompt::factory()->create();
            $response->prompt_id = $prompt->id;
            $response->stage_id = $prompt->stage_id;
            $response->prompt_body_snapshot ??= json_encode($prompt->bodiesSnapshot(), JSON_UNESCAPED_UNICODE);
            $response->prompt_details_snapshot ??= json_encode($prompt->detailsSnapshot(), JSON_UNESCAPED_UNICODE);
            if ($response->answers === null) {
                $response->setAnswersMap(['en' => (string) $response->body, 'he' => '']);
            }
        });
    }

    /** Text that most often breaks CSV: Hebrew, quotes, commas, newlines. */
    public function trickyText(): static
    {
        $text = "שורה ראשונה, עם פסיק\nLine two with \"quotes\"\r\nשורה שלישית; end";

        return $this->state(fn () => [
            'body' => $text,
            'answers' => ['en' => $text, 'he' => ''],
        ]);
    }
}
