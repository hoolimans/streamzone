<?php

use App\Modules\MovieNight\Http\Controllers\User\MovieController;
use App\Modules\MovieNight\Http\Controllers\User\RoomInvitationController;
use App\Modules\MovieNight\Http\Controllers\User\RoomMessageController;
use App\Modules\MovieNight\Http\Controllers\User\StreamController;
use App\Modules\MovieNight\Http\Controllers\User\WatchRoomController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MovieNight routes — User interface
|--------------------------------------------------------------------------
| Loaded by MovieNightServiceProvider inside the "web" middleware group.
| Bare catalog, personal upload page, and the watch rooms themselves.
|
| The admin interface lives in Filament (/admin, separate "admin" guard).
*/

Route::middleware(['web', 'auth', 'verified'])->group(function (): void {
    Route::prefix('movies')->name('movies.')->controller(MovieController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/upload', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{movie:slug}', 'show')->name('show');
        Route::get('/{movie:slug}/preview', [StreamController::class, 'preview'])->name('preview');
        Route::post('/{movie:slug}/rooms', [WatchRoomController::class, 'store'])->name('rooms.store');
    });

    Route::prefix('rooms')->name('rooms.')->controller(WatchRoomController::class)->group(function (): void {
        Route::get('/{watchRoom}', 'show')->name('show');
        Route::get('/{watchRoom}/stream', [StreamController::class, 'room'])->name('stream');
        Route::patch('/{watchRoom}/playback', 'playback')->name('playback');
        Route::post('/{watchRoom}/end', 'end')->name('end');
        Route::post('/{watchRoom}/messages', [RoomMessageController::class, 'store'])
            ->middleware('throttle:room-chat')
            ->name('messages.store');
    });

    Route::get('invitations/{token}', [RoomInvitationController::class, 'accept'])
        ->name('invitations.accept');
});
