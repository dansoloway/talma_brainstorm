<?php

namespace Database\Factories;

use App\Models\Part2Group;
use App\Models\Participant;
use App\Models\StaffMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Part2Group>
 */
class Part2GroupFactory extends Factory
{
    protected $model = Part2Group::class;

    public function definition(): array
    {
        return [
            'created_by_participant_id' => Participant::factory(),
            'leader_staff_member_id' => StaffMember::factory(),
        ];
    }
}
