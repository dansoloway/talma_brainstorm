<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\Part2Controller;
use App\Http\Controllers\ParticipantController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Organizer Google sign-in (Filament admin). Allowlisted emails only.
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirectAdmin'])
    ->middleware('throttle:20,1')
    ->name('auth.google.redirect');
Route::get('/auth/google/participant', [GoogleAuthController::class, 'redirectParticipant'])
    ->middleware('throttle:20,1')
    ->name('auth.google.participant');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware('throttle:20,1')
    ->name('auth.google.callback');

Route::get('/login', function () {
    if (Auth::guard('participant')->check()) {
        return redirect()->route('participant.home');
    }

    return view('participant.login');
})->name('participant.login');

Route::middleware('auth:participant')->group(function () {
    Route::get('/', [ParticipantController::class, 'home'])->name('participant.home');
    Route::get('/part-1', [ParticipantController::class, 'part1'])->name('participant.part1');
    Route::get('/stage/{stage}', [ParticipantController::class, 'stage'])->name('participant.stage');
    Route::post('/done', [ParticipantController::class, 'done'])->name('participant.done');
    Route::get('/finished', [ParticipantController::class, 'finished'])->name('participant.finished');

    Route::get('/part-3', [ParticipantController::class, 'part3'])->name('participant.part3');
    Route::get('/part-3/stage/{stage}', [ParticipantController::class, 'part3Stage'])->name('participant.part3.stage');
    Route::post('/part-3/done', [ParticipantController::class, 'part3Done'])->name('participant.part3.done');
    Route::get('/part-3/finished', [ParticipantController::class, 'part3Finished'])->name('participant.part3.finished');

    Route::get('/part-2', [Part2Controller::class, 'entry'])->name('part2.entry');
    Route::get('/part-2/setup', [Part2Controller::class, 'setup'])->name('part2.setup');
    Route::post('/part-2/setup', [Part2Controller::class, 'storeSetup'])->name('part2.setup.store');
    Route::get('/part-2/page/{prompt}', [Part2Controller::class, 'page'])->name('part2.page');
    Route::post('/part-2/done', [Part2Controller::class, 'done'])->name('part2.done');
    Route::get('/part-2/finished', [Part2Controller::class, 'finished'])->name('part2.finished');

    // Release the session lock after auth so autosaves do not block the next page load.
    Route::prefix('api')->middleware([\App\Http\Middleware\ReleaseSessionLock::class])->group(function () {
        Route::get('/ping', [ParticipantController::class, 'ping'])->name('participant.ping');
        Route::put('/writing-language', [ParticipantController::class, 'setWritingLanguage'])
            ->middleware('throttle:60,1')
            ->name('participant.writing-language');
        Route::post('/prompts/{prompt}/select', [ParticipantController::class, 'select'])->name('participant.select');
        Route::post('/prompts/{prompt}/deselect', [ParticipantController::class, 'deselect'])->name('participant.deselect');
        // Hot path: no route-model binding (saves a query), generous rate limit.
        Route::put('/prompts/{prompt}/response', [ParticipantController::class, 'save'])
            ->whereNumber('prompt')
            ->middleware('throttle:120,1')
            ->name('participant.save');
        Route::post('/prompts/{prompt}/attachments', [ParticipantController::class, 'uploadAttachment'])
            ->middleware('throttle:60,1')
            ->name('participant.attachments.upload');
        Route::post('/prompts/{prompt}/attachment-links', [ParticipantController::class, 'storeAttachmentLink'])
            ->middleware('throttle:60,1')
            ->name('participant.attachments.link');
        Route::delete('/attachments/{attachment}', [ParticipantController::class, 'destroyAttachment'])
            ->middleware('throttle:60,1')
            ->name('participant.attachments.destroy');
        Route::put('/part2/prompts/{prompt}/response', [Part2Controller::class, 'save'])
            ->whereNumber('prompt')
            ->middleware('throttle:120,1')
            ->name('part2.save');
    });
});

// File downloads: participant owner or organizer.
Route::get('/attachments/{attachment}/download', [ParticipantController::class, 'downloadAttachment'])
    ->middleware('web')
    ->name('participant.attachment.download');

// Organizer-only extras (same login as the Filament admin panel).
Route::middleware('auth:web')->group(function () {
    Route::get('/preview/stage/{stage}', [ParticipantController::class, 'preview'])->name('admin.preview');
    Route::get('/view-as/{participant}', [ParticipantController::class, 'viewAs'])->name('admin.view-as');
    Route::get('/view-as/{participant}/stage/{stage}', [ParticipantController::class, 'viewAsStage'])->name('admin.view-as.stage');
    Route::get('/admin-export/responses.csv', ExportController::class)->name('admin.export');
});
