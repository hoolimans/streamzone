<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserInvitationTest extends TestCase
{
    use RefreshDatabase;

    private function invitation(array $attributes = []): UserInvitation
    {
        $admin = Admin::query()->firstOrCreate(
            ['email' => 'admin@example.test'],
            ['name' => 'Admin', 'password' => 'password'],
        );

        return UserInvitation::query()->create([
            'email' => 'newfan@example.test',
            'token' => Str::random(48),
            'invited_by' => $admin->id,
            'expires_at' => now()->addWeek(),
            ...$attributes,
        ]);
    }

    public function test_an_invited_person_can_create_a_user_account_and_is_logged_in(): void
    {
        $invitation = $this->invitation();
        $url = route('user-invitations.accept', ['token' => $invitation->token]);

        $this->get($url)->assertOk()->assertSee('newfan@example.test');

        $response = $this->post($url, [
            'name' => 'New Fan',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $response->assertRedirect('/dashboard');

        $user = User::query()->where('email', 'newfan@example.test')->firstOrFail();
        $this->assertSame('New Fan', $user->name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('secret-password', $user->password));

        $this->assertTrue(Auth::guard('web')->check());
        $this->assertSame($user->id, Auth::guard('web')->id());

        // The invitation creates a regular user, never an admin.
        $this->assertDatabaseMissing('admins', ['email' => 'newfan@example.test']);
        $this->assertNotNull($invitation->refresh()->accepted_at);
    }

    public function test_invitation_password_must_be_confirmed(): void
    {
        $invitation = $this->invitation();

        $this->post(route('user-invitations.accept.store', ['token' => $invitation->token]), [
            'name' => 'New Fan',
            'password' => 'secret-password',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'newfan@example.test']);
    }

    public function test_a_used_invitation_cannot_be_reused(): void
    {
        $invitation = $this->invitation(['accepted_at' => now()]);

        $this->get(route('user-invitations.accept', ['token' => $invitation->token]))
            ->assertOk()
            ->assertSee('already been used');
    }

    public function test_an_expired_invitation_is_refused(): void
    {
        $invitation = $this->invitation(['expires_at' => now()->subDay()]);

        $this->get(route('user-invitations.accept', ['token' => $invitation->token]))
            ->assertOk()
            ->assertSee('expired');

        $this->assertDatabaseMissing('users', ['email' => 'newfan@example.test']);
    }

    public function test_an_email_that_already_has_an_account_is_refused(): void
    {
        User::factory()->create(['email' => 'newfan@example.test']);
        $invitation = $this->invitation();

        $this->get(route('user-invitations.accept', ['token' => $invitation->token]))
            ->assertOk()
            ->assertSee('already exists');
    }

    public function test_an_unknown_invite_token_returns_404(): void
    {
        $this->get('/invite/not-a-real-token')->assertNotFound();
    }
}
