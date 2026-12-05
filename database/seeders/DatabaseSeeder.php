<?php

namespace Database\Seeders;

use App\Http\Controllers\Admin\SettingController;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@demora-furniture.com');

        if (User::where('email', $email)->doesntExist()) {
            $password = env('ADMIN_PASSWORD') ?: Str::random(16);

            User::create([
                'name' => env('ADMIN_NAME', 'DEMORA Admin'),
                'email' => $email,
                'password' => Hash::make($password),
            ]);

            if (! env('ADMIN_PASSWORD')) {
                // Never ship a guessable password: with no ADMIN_PASSWORD configured
                // a random one is generated and only visible in the deploy logs.
                $this->command?->warn("Admin user {$email} created with a random password; set ADMIN_PASSWORD to choose it.");
            }
        }

        Setting::put('quotation_terms', SettingController::DEFAULT_TERMS);
    }
}
