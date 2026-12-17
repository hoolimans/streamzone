<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * The public side of the user invite workflow: /invite/{token}.
 * An invited person sets their name + password and gets a regular StreamZone
 * user account (the same kind of account people get from /register).
 */
class UserInvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitation = UserInvitation::query()->where('token', $token)->firstOrFail();

        return view('user-invite', [
            'invitation' => $invitation,
            'token' => $token,
            'error' => $this->problemWith($invitation),
        ]);
    }

    public function store(Request $request, string $token): View|RedirectResponse
    {
        $invitation = UserInvitation::query()->where('token', $token)->firstOrFail();
        $problem = $this->problemWith($invitation);

        if ($problem !== null) {
            return view('user-invite', [
                'invitation' => $invitation,
                'token' => $token,
                'error' => $problem,
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $invitation->email,
            'password' => $validated['password'],
        ]);

        // Opening the invite link proves they control this email address,
        // so mark them as verified right away.
        $user->forceFill(['email_verified_at' => now()])->save();

        $invitation->forceFill(['accepted_at' => now()])->save();

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect('/dashboard');
    }

    /**
     * Why this invitation can't be used right now (or null when it's valid).
     */
    private function problemWith(UserInvitation $invitation): ?string
    {
        if ($invitation->isAccepted()) {
            return 'This invitation has already been used.';
        }

        if ($invitation->isExpired()) {
            return 'This invitation has expired. Ask an admin to send you a new one.';
        }

        if (User::query()->where('email', $invitation->email)->exists()) {
            return 'An account with this email already exists. Try logging in instead.';
        }

        return null;
    }
}
