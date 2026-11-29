<?php

namespace App\Actions;

use App\Models\Part2Group;
use App\Models\Participant;
use App\Models\StaffMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavePart2Group
{
    /**
     * @param  list<int>  $memberIds
     */
    public function __invoke(Participant $participant, int $leaderId, array $memberIds): Part2Group
    {
        $leader = StaffMember::active()->whereKey($leaderId)->first();
        if (! $leader) {
            throw ValidationException::withMessages([
                'leader_id' => __('Choose a group leader from the staff list.'),
            ]);
        }

        $memberIds = array_values(array_unique(array_map('intval', $memberIds)));
        $memberIds = array_values(array_filter($memberIds, fn (int $id) => $id !== $leader->id));

        $validCount = StaffMember::active()->whereIn('id', $memberIds)->count();
        if ($validCount !== count($memberIds)) {
            throw ValidationException::withMessages([
                'member_ids' => __('One or more group members are not on the staff list.'),
            ]);
        }

        return DB::transaction(function () use ($participant, $leader, $memberIds) {
            $group = Part2Group::query()
                ->where('created_by_participant_id', $participant->id)
                ->latest('id')
                ->first();

            if ($group) {
                $group->leader_staff_member_id = $leader->id;
                $group->save();
            } else {
                $group = Part2Group::create([
                    'created_by_participant_id' => $participant->id,
                    'leader_staff_member_id' => $leader->id,
                ]);
            }

            $group->members()->sync($memberIds);

            return $group->load(['leader', 'members']);
        });
    }
}
