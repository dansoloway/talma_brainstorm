<?php

namespace App\Http\Controllers;

use App\Actions\SavePart2Group;
use App\Actions\SavePart2Response;
use App\Enums\Part;
use App\Models\Part2Group;
use App\Models\Part2Prompt;
use App\Models\Participant;
use App\Models\StaffMember;
use App\Support\WritingLanguage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class Part2Controller extends Controller
{
    public function entry(): RedirectResponse
    {
        $this->ensurePartAccess();

        $group = $this->latestGroup();
        $first = Part2Prompt::ordered()->first();

        if (! $first) {
            return redirect()->route('participant.home')
                ->with('status', __('Part 2 prompts are not ready yet.'));
        }

        if ($group) {
            return redirect()->route('part2.page', $first);
        }

        return redirect()->route('part2.setup');
    }

    public function setup(): View
    {
        $this->ensurePartAccess();
        $group = $this->latestGroup();

        return view('participant.part2.setup', [
            'participant' => $this->participant(),
            'staff' => StaffMember::active()->ordered()->get(),
            'group' => $group,
            'selectedMemberIds' => $group?->members->pluck('id')->all() ?? [],
            'promptsReady' => Part2Prompt::query()->exists(),
        ]);
    }

    public function storeSetup(Request $request, SavePart2Group $save): RedirectResponse
    {
        $this->ensurePartAccess();
        $data = $request->validate([
            'leader_id' => ['required', 'integer'],
            'member_ids' => ['sometimes', 'array'],
            'member_ids.*' => ['integer'],
        ]);

        $save(
            $this->participant(),
            (int) $data['leader_id'],
            $data['member_ids'] ?? [],
        );

        $first = Part2Prompt::ordered()->firstOrFail();

        return redirect()->route('part2.page', $first);
    }

    public function page(Request $request, Part2Prompt $prompt): View|RedirectResponse
    {
        $this->ensurePartAccess();
        $group = $this->latestGroup();
        if (! $group) {
            return redirect()->route('part2.setup');
        }

        $prompts = Part2Prompt::ordered()->get();
        abort_unless($prompts->contains('id', $prompt->id), 404);

        $index = $prompts->search(fn ($p) => $p->id === $prompt->id);
        $response = $group->responses()->where('part2_prompt_id', $prompt->id)->first();
        $answers = $response?->answersMap() ?? ['en' => '', 'he' => ''];

        return view('participant.part2.page', [
            'participant' => $this->participant(),
            'group' => $group->load(['leader', 'members']),
            'prompt' => $prompt,
            'prompts' => $prompts,
            'number' => $index + 1,
            'previous' => $prompts->get($index - 1 >= 0 ? $index - 1 : -1),
            'next' => $prompts->get($index + 1),
            'answers' => $answers,
            'savedAt' => $response?->last_saved_at,
            'writingLang' => WritingLanguage::fromRequest($request),
        ]);
    }

    public function save(Request $request, int $prompt, SavePart2Response $save): JsonResponse
    {
        $this->ensurePartAccess();
        $group = $this->latestGroup();
        abort_unless($group, 404);

        $data = $request->validate([
            'body' => ['present', 'nullable', 'string', 'max:100000'],
            'clear' => ['sometimes', 'boolean'],
            'client_seq' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'language' => ['required', 'in:en,he'],
        ]);

        abort_unless(Part2Prompt::whereKey($prompt)->exists(), 404);

        $result = $save(
            $group,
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

    public function done(): RedirectResponse
    {
        $this->ensurePartAccess();
        $group = $this->latestGroup();
        abort_unless($group, 404);

        $group->forceFill(['finished_at' => now()])->save();

        return redirect()->route('part2.finished');
    }

    public function finished(): View
    {
        $this->ensurePartAccess();

        return view('participant.part2.finished', [
            'participant' => $this->participant(),
            'group' => $this->latestGroup()?->load(['leader', 'members']),
            'lastPrompt' => Part2Prompt::ordered()->get()->last(),
        ]);
    }

    private function participant(): Participant
    {
        /** @var Participant */
        return Auth::guard('participant')->user();
    }

    private function latestGroup(): ?Part2Group
    {
        return Part2Group::query()
            ->where('created_by_participant_id', $this->participant()->id)
            ->latest('id')
            ->first();
    }

    private function ensurePartAccess(): void
    {
        abort_unless($this->participant()->canAccessPart(Part::Part2), 403);
    }
}
