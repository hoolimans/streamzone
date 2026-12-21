<?php

use App\Modules\Friends\Http\Controllers\FriendController;
use App\Modules\Friends\Http\Controllers\FriendRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Friends routes — user interface
|--------------------------------------------------------------------------
| Loaded by FriendsServiceProvider inside the "web" middleware group.
| Everything needs a logged-in, verified user.
*/

Route::middleware(['web', 'auth', 'verified'])->prefix('friends')->name('friends.')->group(function (): void {
    Route::get('/', [FriendController::class, 'index'])->name('index');

    Route::post('requests', [FriendRequestController::class, 'store'])->name('requests.store');
    Route::post('requests/{friendRequest}/accept', [FriendRequestController::class, 'accept'])->name('requests.accept');
    Route::post('requests/{friendRequest}/decline', [FriendRequestController::class, 'decline'])->name('requests.decline');
    Route::delete('requests/{friendRequest}', [FriendRequestController::class, 'cancel'])->name('requests.cancel');

    Route::delete('{friend}', [FriendController::class, 'destroy'])->name('destroy');
});
