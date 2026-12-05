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

    /** Terms text that shipped before Dec 5; replaced on deploy, unlike an admin edit. */
    private const LEGACY_TERMS = "مدة التوريد: من 7 إلى 14 يوم عمل حسب توفر المنتجات.\nطريقة الدفع: 50% مقدماً و50% عند التسليم.\nسريان العرض: 30 يوماً من تاريخ الإصدار.\nالضمان: حسب كل منتج.\nيتم تطبيق ضريبة القيمة المضافة وفقاً للقوانين السارية.\nالالتزام بالمواصفات المتفق عليها في هذا العرض.";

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

        // Replace the old built-in terms text on deploy, but never overwrite an admin edit.
        $stored = Setting::value('quotation_terms');
        if (! $stored || $stored === self::LEGACY_TERMS) {
            Setting::put('quotation_terms', SettingController::DEFAULT_TERMS);
        }

        $this->call(CatalogueSeeder::class);
    }
}
