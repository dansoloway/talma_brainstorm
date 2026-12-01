<?php

use App\Enums\Language;
use App\Filament\Pages\PartHubCopy;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Filament\Resources\Participants\RelationManagers\ResponsesRelationManager as ParticipantResponsesRelationManager;
use App\Filament\Resources\Prompts\Pages\ListPrompts;
use App\Filament\Resources\Prompts\PromptResource;
use App\Filament\Resources\Stages\RelationManagers\PromptsRelationManager;
use App\Filament\Resources\Stages\Pages\EditStage;
use App\Filament\Resources\Stages\StageResource;
use App\Models\PartSetting;
use App\Models\Prompt;
use App\Models\Response;
use App\Models\ResponseAttachment;
use App\Models\Stage;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create([
        'email' => 'daniel@talmaisrael.com',
    ]));
    $this->response = Response::factory()->create();
});

it('renders every admin page', function () {
    $this->get('/admin')->assertOk();
    $this->get(StageResource::getUrl('index'))->assertOk();
    $this->get(StageResource::getUrl('edit', ['record' => $this->response->stage_id]))->assertOk();
    $this->get(PromptResource::getUrl('index'))->assertOk();
    $this->get(PromptResource::getUrl('view', ['record' => $this->response->prompt_id]))->assertOk();
    $this->get(ParticipantResource::getUrl('index'))->assertOk();
    $this->get(ParticipantResource::getUrl('view', ['record' => $this->response->participant_id]))->assertOk();
    $this->get(PartHubCopy::getUrl())->assertOk()->assertSee('Part descriptions');
});

it('saves bilingual part hub titles and descriptions', function () {
    Livewire::test(PartHubCopy::class)
        ->fillForm([
            'part1' => [
                'title_en' => 'Part 1 title EN',
                'title_he' => 'כותרת חלק 1',
                'description_en' => 'Part 1 description EN',
                'description_he' => 'תיאור חלק 1',
            ],
            'part2' => [
                'title_en' => 'Part 2 title EN',
                'title_he' => 'כותרת חלק 2',
                'description_en' => 'Part 2 description EN',
                'description_he' => 'תיאור חלק 2',
            ],
            'part3' => [
                'title_en' => 'Part 3 title EN',
                'title_he' => 'כותרת חלק 3',
                'description_en' => 'Part 3 description EN',
                'description_he' => 'תיאור חלק 3',
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $part1 = PartSetting::query()->where('part', 'part1')->first();
    expect($part1->title_en)->toBe('Part 1 title EN')
        ->and($part1->title_he)->toBe('כותרת חלק 1')
        ->and($part1->description_en)->toBe('Part 1 description EN')
        ->and($part1->description_he)->toBe('תיאור חלק 1');
});

it('filters responses-by-prompt list to prompts a participant chose', function () {
    $chosen = Response::factory()->create(['is_selected' => true]);
    $other = Prompt::factory()->create(['stage_id' => $chosen->stage_id]);

    Livewire::test(ListPrompts::class)
        ->assertCanSeeTableRecords([$chosen->prompt, $other])
        ->filterTable('participant_id', $chosen->participant_id)
        ->assertCanSeeTableRecords([$chosen->prompt])
        ->assertCanNotSeeTableRecords([$other]);
});

it('shows responses for a prompt and for a participant', function () {
    Livewire::test(\App\Filament\Resources\Prompts\RelationManagers\ResponsesRelationManager::class, [
        'ownerRecord' => $this->response->prompt, 'pageClass' => \App\Filament\Resources\Prompts\Pages\ViewPrompt::class,
    ])->assertOk()->assertSee($this->response->participant->name)->assertCanSeeTableRecords([$this->response]);

    Livewire::test(ParticipantResponsesRelationManager::class, [
        'ownerRecord' => $this->response->participant, 'pageClass' => \App\Filament\Resources\Participants\Pages\ViewParticipant::class,
    ])->assertOk()->assertCanSeeTableRecords([$this->response]);
});

it('shows accordion answer text with openable link and downloadable file on participant view', function () {
    $response = Response::factory()->create([
        'answers' => [
            'en' => 'English accordion answer text',
            'he' => 'תשובה בעברית לאקורדיון',
        ],
        'body' => "English accordion answer text\n\n---\n\nתשובה בעברית לאקורדיון",
        'is_selected' => true,
    ]);

    $link = $response->attachments()->make([
        'answer_language' => Language::English,
        'kind' => ResponseAttachment::KIND_LINK,
        'url' => 'https://example.com/shared-doc',
        'title' => 'Shared doc link',
        'sort' => 1,
    ]);
    $link->save();

    $file = $response->attachments()->make([
        'answer_language' => Language::Hebrew,
        'kind' => ResponseAttachment::KIND_FILE,
        'disk' => 'local',
        'path' => 'attachments/demo.pdf',
        'original_filename' => 'demo.pdf',
        'mime' => 'application/pdf',
        'size' => 1234,
        'sort' => 1,
    ]);
    $file->save();

    Livewire::test(ParticipantResponsesRelationManager::class, [
        'ownerRecord' => $response->participant,
        'pageClass' => \App\Filament\Resources\Participants\Pages\ViewParticipant::class,
    ])
        ->assertOk()
        ->assertCanSeeTableRecords([$response])
        ->assertSee('English accordion answer text')
        ->assertSee('תשובה בעברית לאקורדיון')
        ->assertSee('Shared doc link')
        ->assertSee('https://example.com/shared-doc', false)
        ->assertSee('Download demo.pdf')
        ->assertSee(route('participant.attachment.download', $file), false)
        ->assertSee($link->url, false);
});

it('bulk adds prompts, one per line, skipping blank lines', function () {
    $stage = Stage::factory()->create();

    Livewire::test(PromptsRelationManager::class, ['ownerRecord' => $stage, 'pageClass' => EditStage::class])
        ->callTableAction('bulkAdd', data: [
            'lines' => "First prompt\n\n  שאלה שנייה  \nThird",
        ])
        ->assertHasNoTableActionErrors();

    expect($stage->prompts()->pluck('body_en')->all())->toBe(['First prompt', 'שאלה שנייה', 'Third']);
});
