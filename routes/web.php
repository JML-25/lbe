<?php

use App\Models\LearningSession;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CardExportController;

// ── Routes publiques (sans middleware) ────────────────────────────
Route::get('/login',  [AuthController::class, 'showLogin']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

// ── Routes protégées ──────────────────────────────────────────────
Route::middleware('lbe.auth')->group(function () {
    Route::get('/',             fn() => redirect()->route('cards.index'));
    Route::get('/cards',        fn() => view('cards.index'))->name('cards.index');
    Route::get('/cards/import', fn() => view('cards.import'))->name('cards.import');
    Route::get('/cards/review', fn() => view('cards.review'))->name('cards.review');
    Route::get('/sessions',     fn() => view('sessions.index'))->name('sessions.index');
    Route::get('/sessions/{learningSession}', fn(LearningSession $learningSession) => view('sessions.show', ['session' => $learningSession]))
        ->whereNumber('learningSession')->name('sessions.show');
    Route::get('/offline',      fn() => view('offline.index'))->name('offline');
    Route::get('/cards/export', CardExportController::class)->name('cards.export');
});
