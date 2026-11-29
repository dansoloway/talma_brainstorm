<?php

use App\Actions\SelectPrompt;
use App\Models\Participant;
use App\Models\Prompt;
use App\Models\ResponseAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->prompt = Prompt::factory()->create();
    $this->me = Participant::factory()->create();
    app(SelectPrompt::class)($this->me, $this->prompt);
});

it('uploads a file for one answer language', function () {
    $file = UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf');

    $this->actingAs($this->me, 'participant')
        ->post(route('participant.attachments.upload', $this->prompt), [
            'language' => 'en',
            'file' => $file,
        ])
        ->assertOk()
        ->assertJsonPath('attachment.kind', 'file')
        ->assertJsonPath('attachment.language', 'en')
        ->assertJsonPath('attachment.name', 'notes.pdf');

    $attachment = ResponseAttachment::sole();
    expect($attachment->answer_language->value)->toBe('en')
        ->and(Storage::disk('local')->exists($attachment->path))->toBeTrue();
});

it('adds a link for the hebrew answer separately from english files', function () {
    $file = UploadedFile::fake()->create('en.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

    $this->actingAs($this->me, 'participant')
        ->post(route('participant.attachments.upload', $this->prompt), [
            'language' => 'en',
            'file' => $file,
        ])
        ->assertOk();

    $this->actingAs($this->me, 'participant')
        ->postJson(route('participant.attachments.link', $this->prompt), [
            'language' => 'he',
            'url' => 'https://docs.google.com/document/d/abc',
            'title' => 'Drive doc',
        ])
        ->assertOk()
        ->assertJsonPath('attachment.kind', 'link')
        ->assertJsonPath('attachment.language', 'he')
        ->assertJsonPath('attachment.name', 'Drive doc');

    expect(ResponseAttachment::count())->toBe(2)
        ->and(ResponseAttachment::where('answer_language', 'en')->count())->toBe(1)
        ->and(ResponseAttachment::where('answer_language', 'he')->count())->toBe(1);
});

it('lets the owner delete an attachment', function () {
    $this->actingAs($this->me, 'participant')
        ->postJson(route('participant.attachments.link', $this->prompt), [
            'language' => 'en',
            'url' => 'https://example.com/a',
        ])
        ->assertOk();

    $attachment = ResponseAttachment::sole();

    $this->actingAs($this->me, 'participant')
        ->deleteJson(route('participant.attachments.destroy', $attachment))
        ->assertOk();

    expect(ResponseAttachment::count())->toBe(0);
});

it('blocks another participant from deleting an attachment', function () {
    $this->actingAs($this->me, 'participant')
        ->postJson(route('participant.attachments.link', $this->prompt), [
            'language' => 'en',
            'url' => 'https://example.com/a',
        ])
        ->assertOk();

    $attachment = ResponseAttachment::sole();
    $other = Participant::factory()->create();

    $this->actingAs($other, 'participant')
        ->deleteJson(route('participant.attachments.destroy', $attachment))
        ->assertForbidden();

    expect(ResponseAttachment::count())->toBe(1);
});

it('rejects an invalid link', function () {
    $this->actingAs($this->me, 'participant')
        ->postJson(route('participant.attachments.link', $this->prompt), [
            'language' => 'en',
            'url' => 'not-a-url',
        ])
        ->assertUnprocessable();
});
