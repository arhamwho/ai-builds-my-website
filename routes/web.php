<?php

use App\Http\Controllers\EditorController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProjectController::class, 'home'])->name('home');
Route::post('/projects', [ProjectController::class, 'store'])->name('project.store');

// The unguessable ULID in the URL is the "edit link" - keep it private.
Route::prefix('p/{project}')->group(function () {
    Route::get('/', [ProjectController::class, 'show'])->name('project.show');
    Route::post('/research', [ProjectController::class, 'research'])->name('project.research');
    Route::post('/choose', [ProjectController::class, 'choose'])->name('project.choose');
    Route::post('/sources/{source}/paste', [ProjectController::class, 'paste'])->name('project.paste');
    Route::post('/facts', [ProjectController::class, 'facts'])->name('project.facts');

    Route::get('/edit', [EditorController::class, 'edit'])->name('editor.edit');
    Route::post('/generate', [EditorController::class, 'generate'])->name('editor.generate');
    Route::post('/sections/{key}', [EditorController::class, 'update'])->name('editor.update');
    Route::post('/sections/{key}/regenerate', [EditorController::class, 'regenerate'])->name('editor.regenerate');
    Route::post('/publish', [EditorController::class, 'publish'])->name('editor.publish');
    Route::post('/unpublish', [EditorController::class, 'unpublish'])->name('editor.unpublish');
    Route::get('/preview', [EditorController::class, 'preview'])->name('editor.preview');
});

Route::get('/s/{slug}', [PublicSiteController::class, 'show'])->name('site.public');
