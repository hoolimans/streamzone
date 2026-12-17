<?php

// Public landing page, Swagger API docs, and the logged-in StreamZone hub. Module URLs (MovieNight, future Matches…) live in their own module Routes files.

use App\Http\Controllers\UserInvitationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public interface
|--------------------------------------------------------------------------
| Landing page and Fortify auth screens (login, register, password reset…).
| Rendered with the PublicLayout ("public/*" and "public/auth/*" pages).
*/

Route::inertia('/', 'public/Home')->name('home');

// User invite workflow (public): an invited person opens this link, sets a
// name + password and gets a regular StreamZone user account. Invitations
// themselves are created by admins in the Filament panel (User Invitations).
Route::get('invite/{token}', [UserInvitationController::class, 'show'])->name('user-invitations.accept');
Route::post('invite/{token}', [UserInvitationController::class, 'store'])->name('user-invitations.accept.store');

// Interactive API reference (Swagger UI) + the raw OpenAPI spec it loads.
Route::view('api-docs', 'api-docs')->name('api-docs');
Route::get('api-docs/openapi.yaml', fn () => response()->file(
    base_path('docs/api/openapi.yaml'),
    ['Content-Type' => 'application/yaml'],
))->name('api-docs.spec');

/*
|--------------------------------------------------------------------------
| Authenticated user interface
|--------------------------------------------------------------------------
| StreamZone hub + account settings. Module interfaces (MovieNight, …) are
| registered by their own module service providers.
|
| The admin interface is a separate Filament panel (/admin) on the "admin"
| guard with its own Admin accounts.
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
