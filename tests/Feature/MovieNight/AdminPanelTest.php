<?php

namespace Tests\Feature\MovieNight;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::query()->create([
            'name' => 'Test Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
        ]);
    }

    public function test_regular_users_cannot_enter_the_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs($user)->get('/admin/movies')->assertRedirect('/admin/login');
        $this->actingAs($user)->get('/admin/user-invitations')->assertRedirect('/admin/login');
    }

    public function test_guests_are_redirected_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/movies')->assertRedirect('/admin/login');
    }

    public function test_an_admin_can_open_the_filament_pages(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get('/admin')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/movies')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/movies/create')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/user-invitations')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/user-invitations/create')->assertOk();
    }

    public function test_an_admin_account_is_not_a_regular_user_account(): void
    {
        $admin = $this->admin();

        // Logging in on the admin guard means nothing on the user side (web guard).
        Auth::guard('admin')->login($admin);

        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/movies')->assertRedirect('/login');
    }
}
