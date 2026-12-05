<?php

namespace Database\Seeders;

use App\Models\User;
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
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'deomra8@gmail.com',
            'password' => '12345678',
        ]);

        \App\Models\Setting::put('quotation_terms', \App\Http\Controllers\Admin\SettingController::DEFAULT_TERMS);
    }
}
