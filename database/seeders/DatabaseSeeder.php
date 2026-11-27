<?php

namespace Database\Seeders;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $operator = User::query()->updateOrCreate(
            ['email' => 'admin@pixel.test'],
            [
                'name' => 'Pixel Operator',
                'password' => 'password',
                'email_verified_at' => now(),
                'credit_balance' => Money::dollarsToNanodollars(25),
            ],
        );

        Admin::query()->updateOrCreate(
            ['user_id' => $operator->id],
            ['role' => AdminRole::Operator],
        );

        $viewer = User::query()->updateOrCreate(
            ['email' => 'viewer@pixel.test'],
            [
                'name' => 'Pixel Viewer',
                'password' => 'password',
                'email_verified_at' => now(),
                'credit_balance' => Money::dollarsToNanodollars(5),
            ],
        );

        Admin::query()->updateOrCreate(
            ['user_id' => $viewer->id],
            ['role' => AdminRole::Viewer],
        );

        User::query()->updateOrCreate(
            ['email' => 'user@pixel.test'],
            [
                'name' => 'Demo User',
                'password' => 'password',
                'email_verified_at' => now(),
                'credit_balance' => Money::dollarsToNanodollars(10),
            ],
        );
    }
}
