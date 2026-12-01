<?php

namespace App\Http\Controllers;

use App\Actions\DeleteResponseAttachment;
use App\Actions\DeselectPrompt;
use App\Actions\SaveResponse;
use App\Actions\SelectPrompt;
use App\Actions\StoreResponseAttachment;
use App\Enums\Language;
use App\Enums\Part;
use App\Models\Participant;
use App\Models\PartSetting;
use App\Models\Prompt;
use App\Models\ResponseAttachment;
use App\Models\Stage;
use App\Support\WritingLanguage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantController extends Controller
{
    public function home(): View
    {
        $participant = $this->participant();

        return view('participant.hub', [
            'participant' => $participant,
            'canPart1' => $participant->canAccessPart(Part::Part1),
            'canPart2' => $participant->canAccessPart(Part::Part2),
            'canPart3' => $participant->canAccessPart(Part::Part3),
            'hasPart1' => Stage::query()->forPart(Part::Part1)->exists(),
            'hasPart2' => \App\Models\Part2Prompt::query()->exists(),
            'hasPart3' => Stage::query()->forPart(Part::Part3)->exists(),
            'partSettings' => [
                Part::Part1->value => PartSetting::forPart(Part::Part1),
                Part::Part2->value => PartSetting::forPart(Part::Part2),
                Part::Part3->value => PartSetting::forPart(Part::Part3),
            ],
        ]);
    }

    public function part1(Request $request): View|RedirectResponse
    {
        $this->ensurePartAccess(Part::Part1);

        return $this->toc($request, Part::Part1);
    }

    public function part3(Request $request): View|RedirectResponse
    {
        $this->ensurePartAccess(Part::Part3);

        return $this->toc($request, Part::Part3);
    }

    public function stage(Request $request, Stage $stage): View
    {
        abort_unless(($stage->part ?? Part::Part1) === Part::Part1, 404);
        $this->ensurePartAccess(Part::Part1);

        return view('participant.stage', $this->stageData($request, $stage, $this->participant()));
    }

    public function part3Stage(Request $request, Stage $stage): View
    {
        abort_unless(($stage->part ?? Part::Part1) === Part::Part3, 404);
        $this->ensurePartAccess(Part::Part3);

        return view('participant.stage', $this->stageData($request, $stage, $this->participant()));
    }

    /** Organizer preview of a stage, exactly as participants see it, without saving anything. */
    public function preview(Request $request, Stage $stage): View
    {
        return view('participant.stage', $this->stageData($request, $stage, null));
    }

    /** Organizer read-only view of a participant's stages (does not use the participant guard). */
    public function viewAs(Participant $participant): RedirectResponse
    {
        $first = Stage::query()->forPart(Part::Part1)->ordered()->first()
            ?? Stage::query()->forPart(Part::Part3)->ordered()->first();

        abort_unless($first, 404, __('No stages have been set up yet.'));

        return redirect()->route('admin.view-as.stage', [$participant, $first]);
    }

    public function viewAsStage(Request $request, Participant $participant, Stage $stage): View
    {
        return view('participant.stage', $this->stageData($request, $stage, $participant, viewingAs: true));
    }

    public function select(Prompt $prompt, SelectPrompt $select): JsonResponse
    {
        $this->ensurePromptAccess($prompt);
        $response = $select($this->participant(), $prompt);

        return response()->json([
            'selected' => true,
            'body' => $response->body,
            'answers' => $response->answersMap(),
            'attachments' => $this->attachmentsPayload($response->id),
            'selected_count' => $this->selectedCount($prompt->stage_id),
        ]);
    }

    public function deselect(Prompt $prompt, DeselectPrompt $deselect): JsonResponse
    {
        $this->ensurePromptAccess($prompt);
        $deselect($this->participant(), $prompt);

        return response()->json([
            'selected' => false,
            'selected_count' => $this->selectedCount($prompt->stage_id),
        ]);
    }

    /** The autosave endpoint. Must stay tiny: see SaveResponse. */
    public function save(Request $request, int $prompt, SaveResponse $save): JsonResponse
    {
        $promptModel = Prompt::query()->with('stage')->findOrFail($prompt);
        $this->ensurePromptAccess($promptModel);

        $data = $request->validate([
            'body' => ['present', 'nullable', 'string', 'max:100000'],
            'clear' => ['sometimes', 'boolean'],
            'client_seq' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'language' => ['required', 'in:en,he'],
        ]);

        $result = $save(
            $this->participant(),
            $prompt,
            (string) ($data['body'] ?? ''),
            (bool) ($data['clear'] ?? false),
            isset($data['client_seq']) ? (int) $data['client_seq'] : null,
            $data['language'],
        );

        return response()
            ->json([
                'saved_at' => $result['saved_at']?->toIso8601String(),
                'applied' => $result['applied'],
                'body' => $result['body'],
                'answers' => $result['answers'],
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function uploadAttachment(Request $request, Prompt $prompt, StoreResponseAttachment $store): JsonResponse
    {
        $this->ensurePromptAccess($prompt);

        $data = $request->validate([
            'language' => ['required', 'in:en,he'],
            'file' => [
                'required',
                'file',
                'max:'.ResponseAttachment::MAX_FILE_KB,
            ],
        ]);

        $attachment = $store->storeFile(
            $this->participant(),
            $prompt,
            Language::from($data['language']),
            $request->file('file'),
        );

        return response()->json([
            'attachment' => $attachment->toParticipantArray(),
        ])->header('Cache-Control', 'no-store');
    }

    public function storeAttachmentLink(Request $request, Prompt $prompt, StoreResponseAttachment $store): JsonResponse
    {
        $this->ensurePromptAccess($prompt);

        $data = $request->validate([
            'language' => ['required', 'in:en,he'],
            'url' => ['required', 'string', 'max:2048'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $attachment = $store->storeLink(
            $this->participant(),
            $prompt,
            Language::from($data['language']),
            $data['url'],
            $data['title'] ?? null,
        );

        return response()->json([
            'attachment' => $attachment->toParticipantArray(),
        ])->header('Cache-Control', 'no-store');
    }

    public function destroyAttachment(ResponseAttachment $attachment, DeleteResponseAttachment $delete): JsonResponse
    {
        $attachment->loadMissing('response.stage');
        $stage = $attachment->response?->stage;
        if ($stage) {
            $this->ensureStageAccess($stage);
        }

        $delete($this->participant(), $attachment);

        return response()->json(['ok' => true])->header('Cache-Control', 'no-store');
    }

    public function downloadAttachment(ResponseAttachment $attachment): StreamedResponse
    {
        $attachment->loadMissing('response');
        $participant = Auth::guard('participant')->user();
        $admin = Auth::guard('web')->user();

        $owns = $participant && (int) $attachment->response->participant_id === (int) $participant->id;
        abort_unless($owns || $admin, 403);
        abort_unless($attachment->isFile() && $attachment->path, 404);

        return Storage::disk($attachment->disk ?: 'local')->download(
            $attachment->path,
            $attachment->original_filename ?: 'attachment',
        );
    }

    public function setWritingLanguage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'language' => ['required', 'in:en,he'],
        ]);

        $language = Language::from($data['language']);
        WritingLanguage::store($request, $language);

        return response()
            ->json(['language' => $language->value])
            ->header('Cache-Control', 'no-store');
    }

    /** Keep-alive: keeps the session fresh and hands back a current CSRF token. */
    public function ping(Request $request): JsonResponse
    {
        return response()
            ->json([
                'csrf' => $request->session()->token(),
                'language' => WritingLanguage::fromRequest($request)->value,
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function done(): RedirectResponse
    {
        $this->ensurePartAccess(Part::Part1);
        $participant = $this->participant();
        $participant->forceFill(['finished_at' => now()])->save();

        return redirect()->route('participant.finished');
    }

    public function finished(): View
    {
        $this->ensurePartAccess(Part::Part1);

        return view('participant.finished', [
            'participant' => $this->participant(),
            'lastStage' => Stage::query()->forPart(Part::Part1)->ordered()->get()->last(),
            'part' => Part::Part1,
        ]);
    }

    public function part3Done(): RedirectResponse
    {
        $this->ensurePartAccess(Part::Part3);
        $participant = $this->participant();
        $participant->forceFill(['part3_finished_at' => now()])->save();

        return redirect()->route('participant.part3.finished');
    }

    public function part3Finished(): View
    {
        $this->ensurePartAccess(Part::Part3);

        return view('participant.finished', [
            'participant' => $this->participant(),
            'lastStage' => Stage::query()->forPart(Part::Part3)->ordered()->get()->last(),
            'part' => Part::Part3,
        ]);
    }

    private function toc(Request $request, Part $part): View
    {
        $stages = Stage::query()
            ->forPart($part)
            ->ordered()
            ->with(['prompts' => fn ($q) => $q->where('is_hidden', false)->orderBy('sort')->orderBy('id')])
            ->get();

        if ($stages->isEmpty()) {
            return view('participant.waiting');
        }

        return view('participant.toc', [
            'participant' => $this->participant(),
            'stages' => $stages,
            'firstStage' => $stages->first(),
            'writingLang' => WritingLanguage::fromRequest($request),
            'part' => $part,
        ]);
    }

    private function participant(): Participant
    {
        /** @var Participant */
        return Auth::guard('participant')->user();
    }

    private function ensurePartAccess(Part $part): void
    {
        abort_unless($this->participant()->canAccessPart($part), 403);
    }

    private function ensureStageAccess(Stage $stage): void
    {
        $part = $stage->part instanceof Part ? $stage->part : Part::Part1;
        abort_unless($part->usesStages(), 404);
        $this->ensurePartAccess($part);
    }

    private function ensurePromptAccess(Prompt $prompt): void
    {
        $prompt->loadMissing('stage');
        abort_unless($prompt->stage, 404);
        $this->ensureStageAccess($prompt->stage);
    }

    private function selectedCount(int $stageId): int
    {
        return $this->participant()->responses()
            ->where('responses.stage_id', $stageId)
            ->where('is_selected', true)
            ->count();
    }

    /** @return list<array<string, mixed>> */
    private function attachmentsPayload(int $responseId): array
    {
        return ResponseAttachment::query()
            ->where('response_id', $responseId)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(fn (ResponseAttachment $a) => $a->toParticipantArray())
            ->all();
    }

    private function stageData(Request $request, Stage $stage, ?Participant $participant, bool $viewingAs = false): array
    {
        $part = $stage->part instanceof Part ? $stage->part : Part::Part1;
        $stages = Stage::query()->forPart($part)->ordered()->get(['id', 'title', 'sort', 'part']);
        $index = $stages->search(fn ($s) => $s->id === $stage->id);

        $responses = $participant
            ? $participant->responses()
                ->where('responses.stage_id', $stage->id)
                ->with('attachments')
                ->get()
                ->keyBy('prompt_id')
            : collect();

        $overviewRoute = $part === Part::Part3 ? 'participant.part3' : 'participant.part1';
        $stageRoute = $part === Part::Part3 ? 'participant.part3.stage' : 'participant.stage';
        $doneRoute = $part === Part::Part3 ? 'participant.part3.done' : 'participant.done';

        return [
            'participant' => $participant,
            'preview' => $viewingAs || $participant === null,
            'viewingAs' => $viewingAs,
            'stage' => $stage,
            'stages' => $stages,
            'number' => $index + 1,
            'previous' => $stages->get($index - 1 >= 0 ? $index - 1 : -1),
            'next' => $stages->get($index + 1),
            'prompts' => $stage->visiblePrompts()->get(),
            'responses' => $responses,
            'maxPerStage' => SelectPrompt::MAX_PER_STAGE,
            'writingLang' => WritingLanguage::fromRequest($request),
            'part' => $part,
            'overviewRoute' => $overviewRoute,
            'stageRoute' => $stageRoute,
            'doneRoute' => $doneRoute,
        ];
    }
}
