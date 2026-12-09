<?php

use App\Http\Controllers\DialogueController;
use App\Http\Controllers\OccurrenceController;
use App\Http\Controllers\RuleController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dialogues');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'show'])->name('login');
    Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:8,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'logout']);
    Route::get('/dialogues', [DialogueController::class, 'index'])->name('dialogues.index');
    Route::get('/dialogues/{dialogue}', [DialogueController::class, 'show'])->whereNumber('dialogue');
    Route::get('/rules', [RuleController::class, 'index']);
    Route::post('/rules', [RuleController::class, 'store']);
    Route::patch('/rules/{rule}', [RuleController::class, 'update'])->whereNumber('rule');
    Route::patch('/rules/{rule}/enabled', [RuleController::class, 'toggle'])->whereNumber('rule');
    Route::patch('/dialogues/{dialogue}/occurrences/{occurrence}', [OccurrenceController::class, 'update'])
        ->whereNumber(['dialogue', 'occurrence']);
    Route::delete('/dialogues/{dialogue}/occurrences/{occurrence}', [OccurrenceController::class, 'destroy'])
        ->whereNumber(['dialogue', 'occurrence']);
});
