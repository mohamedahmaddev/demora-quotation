<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marks the rows created by the demo seeder so they can be listed and removed
 * in one go, without touching anything typed in by hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['companies', 'products', 'categories', 'quotations'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->boolean('is_demo')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['companies', 'products', 'categories', 'quotations'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('is_demo');
            });
        }
    }
};
