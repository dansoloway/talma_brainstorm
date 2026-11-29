<?php

use App\Enums\Part;
use App\Models\PartAccess;
use App\Models\Participant;
use App\Models\Part2Prompt;
use App\Models\Prompt;
use App\Models\Stage;

it('shows Part 3 on the hub when the participant can access it', function () {
    Stage::factory()->part3()->create();
    $p = Participant::factory()->create();

    $this->actingAs($p, 'participant')
        ->get(route('participant.home'))
        ->assertOk()
        ->assertSee(route('participant.part3'), false)
        ->assertSee(__('Part 3'));
});

it('isolates Part 3 stages from Part 1', function () {
    $part1 = Stage::factory()->create([
        'title_en' => 'Part1 Only',
        'title_he' => 'רק חלק 1',
    ]);
    Prompt::factory()->create(['stage_id' => $part1->id, 'body_en' => 'P1 question']);
    $part3 = Stage::factory()->part3()->create([
        'title_en' => 'Part3 Only',
        'title_he' => 'רק חלק 3',
    ]);
    Prompt::factory()->create(['stage_id' => $part3->id, 'body_en' => 'P3 question']);
    $p = Participant::factory()->create();

    $this->actingAs($p, 'participant')
        ->get(route('participant.part1'))
        ->assertOk()
        ->assertSee('Part1 Only')
        ->assertDontSee('Part3 Only');

    $this->actingAs($p, 'participant')
        ->get(route('participant.part3'))
        ->assertOk()
        ->assertSee('Part3 Only')
        ->assertDontSee('Part1 Only');

    $this->actingAs($p, 'participant')
        ->get(route('participant.stage', $part3))
        ->assertNotFound();

    $this->actingAs($p, 'participant')
        ->get(route('participant.part3.stage', $part1))
        ->assertNotFound();
});

it('hides a restricted part from others and blocks the route', function () {
    Stage::factory()->create();
    Part2Prompt::factory()->create();
    Stage::factory()->part3()->create();

    $allowed = Participant::factory()->create([
        'name' => 'Allowed',
        'email' => 'adi@talmaisrael.com',
    ]);
    $blocked = Participant::factory()->create([
        'name' => 'Blocked',
        'email' => 'outsider@talmaisrael.com',
    ]);

    PartAccess::create(['part' => Part::Part3->value, 'email' => 'adi@talmaisrael.com']);

    $this->actingAs($allowed, 'participant')
        ->get(route('participant.home'))
        ->assertOk()
        ->assertSee(route('participant.part3'), false);

    $this->actingAs($blocked, 'participant')
        ->get(route('participant.home'))
        ->assertOk()
        ->assertDontSee(route('participant.part3'), false);

    $this->actingAs($blocked, 'participant')
        ->get(route('participant.part3'))
        ->assertForbidden();
});

it('keeps unrestricted parts visible to everyone', function () {
    Stage::factory()->create();
    $p = Participant::factory()->create();

    expect($p->canAccessPart(Part::Part1))->toBeTrue();

    $this->actingAs($p, 'participant')
        ->get(route('participant.home'))
        ->assertSee(route('participant.part1'), false);
});

it('records part3 finished_at separately', function () {
    Stage::factory()->part3()->create();
    $p = Participant::factory()->create();

    $this->actingAs($p, 'participant')
        ->post(route('participant.part3.done'))
        ->assertRedirect(route('participant.part3.finished'));

    expect($p->fresh()->part3_finished_at)->not->toBeNull()
        ->and($p->fresh()->finished_at)->toBeNull();
});
