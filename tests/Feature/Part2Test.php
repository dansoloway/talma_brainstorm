<?php

use App\Models\Part2Group;
use App\Models\Part2Prompt;
use App\Models\Part2Response;
use App\Models\Participant;
use App\Models\StaffMember;

it('sends Part 2 entry to setup when the participant has no group yet', function () {
    Part2Prompt::factory()->create();
    $p = Participant::factory()->create();

    $this->actingAs($p, 'participant')
        ->get(route('part2.entry'))
        ->assertRedirect(route('part2.setup'));
});

it('creates a group with leader and members then opens page 1', function () {
    $leader = StaffMember::factory()->create(['name' => 'Leader Person']);
    $member = StaffMember::factory()->create(['name' => 'Member Person']);
    $prompt = Part2Prompt::factory()->create(['body' => 'First group question?']);
    Part2Prompt::factory()->create(['body' => 'Second group question?']);
    Part2Prompt::factory()->create(['body' => 'Third group question?']);
    $p = Participant::factory()->create();

    $this->actingAs($p, 'participant')
        ->post(route('part2.setup.store'), [
            'leader_id' => $leader->id,
            'member_ids' => [$member->id, $leader->id],
        ])
        ->assertRedirect(route('part2.page', $prompt));

    $group = Part2Group::where('created_by_participant_id', $p->id)->first();
    expect($group)->not->toBeNull()
        ->and($group->leader_staff_member_id)->toBe($leader->id)
        ->and($group->members->pluck('id')->all())->toBe([$member->id]);
});

it('autosaves shared bilingual answers and ignores stale sequences', function () {
    $group = Part2Group::factory()->create();
    $member = StaffMember::factory()->create();
    $group->members()->attach($member);
    $prompt = Part2Prompt::factory()->create();
    $p = $group->creator;

    $this->actingAs($p, 'participant')
        ->putJson(route('part2.save', $prompt->id), [
            'body' => 'Shared draft',
            'client_seq' => 2,
            'language' => 'en',
        ])
        ->assertOk()
        ->assertJson([
            'applied' => true,
            'body' => 'Shared draft',
        ]);

    $this->actingAs($p, 'participant')
        ->putJson(route('part2.save', $prompt->id), [
            'body' => 'Older draft',
            'client_seq' => 1,
            'language' => 'en',
        ])
        ->assertOk()
        ->assertJson([
            'applied' => false,
            'body' => 'Shared draft',
        ]);

    $this->actingAs($p, 'participant')
        ->putJson(route('part2.save', $prompt->id), [
            'body' => 'טיוטה משותפת',
            'client_seq' => 1,
            'language' => 'he',
        ])
        ->assertOk()
        ->assertJsonPath('answers.en', 'Shared draft')
        ->assertJsonPath('answers.he', 'טיוטה משותפת');

    $row = Part2Response::where('part2_group_id', $group->id)->where('part2_prompt_id', $prompt->id)->first();
    expect($row->body_en)->toBe('Shared draft')
        ->and($row->body_he)->toBe('טיוטה משותפת');
});

it('does not let another participant save into a group they did not create', function () {
    $group = Part2Group::factory()->create();
    $prompt = Part2Prompt::factory()->create();
    $other = Participant::factory()->create();

    $this->actingAs($other, 'participant')
        ->putJson(route('part2.save', $prompt->id), ['body' => 'Hijack', 'language' => 'en'])
        ->assertNotFound();

    expect(Part2Response::count())->toBe(0);
});

it('shows the writing page with group metadata and one answer box at a time', function () {
    $leader = StaffMember::factory()->create(['name' => 'Ada Leader']);
    $member = StaffMember::factory()->create(['name' => 'Bea Member']);
    $prompt = Part2Prompt::factory()->create([
        'body_en' => 'What will we build?',
        'body_he' => 'מה נבנה?',
    ]);
    $p = Participant::factory()->create();
    $group = Part2Group::factory()->create([
        'created_by_participant_id' => $p->id,
        'leader_staff_member_id' => $leader->id,
    ]);
    $group->members()->attach($member);

    $response = $this->actingAs($p, 'participant')
        ->get(route('part2.page', $prompt))
        ->assertOk()
        ->assertSee('What will we build?')
        ->assertSee('מה נבנה?')
        ->assertSee('Ada Leader')
        ->assertSee('Bea Member')
        ->assertSee(__('English answer'))
        ->assertSee(__('Hebrew answer'))
        ->assertSee(__('Language'));

    expect($response->getContent())->toMatch('/data-answer-lang="he"\s+hidden\b/');
});

it('remembers writing language across pages via the session', function () {
    $p = Participant::factory()->create();

    $this->actingAs($p, 'participant')
        ->putJson(route('participant.writing-language'), ['language' => 'he'])
        ->assertOk()
        ->assertJson(['language' => 'he']);

    $this->actingAs($p, 'participant')
        ->get(route('participant.home'))
        ->assertOk()
        ->assertSee('lang="he"', false)
        ->assertSee('dir="rtl"', false);

    expect(session('writing_language'))->toBe('he');
});
