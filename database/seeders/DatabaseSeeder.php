<?php

// The main seeder: creates the local dev user accounts, the admin accounts for the team, and calls MovieNightSeeder for the demo catalog.

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\User;
use App\Modules\MovieNight\Database\Seeders\MovieNightSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Local development user accounts (password: "password", verified).
        $accounts = [
            ['name' => 'Test User', 'email' => 'test@example.com'],
            ['name' => 'Pempho', 'email' => 'pemphomacksonkapulula@gmail.com'],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->firstOrNew(['email' => $account['email']]);
            $user->name = $account['name'];
            $user->password = 'password';
            $user->email_verified_at = now();
            $user->save();
        }

        // Admin panel accounts (separate "admins" table, password: "password").
        $admins = [
            ['name' => 'Pempho (Admin)', 'email' => 'pemphomacksonkapulula@gmail.com'],
            ['name' => 'Yankho Kamphandule', 'email' => 'yancokamphandule@gmail.com'],
            ['name' => 'Rowland Gumulira', 'email' => 'gumulirarowland001@gmail.com'],
            ['name' => 'Prince Kamanga', 'email' => 'princekamanga1@gmail.com'],
            ['name' => 'Nelson', 'email' => '167939211+Nlerealest@users.noreply.github.com'],
        ];

        foreach ($admins as $admin) {
            $account = Admin::query()->firstOrNew(['email' => $admin['email']]);
            $account->name = $admin['name'];
            $account->password = 'password';
            $account->save();
        }

        $this->call(MovieNightSeeder::class);
    }
}
