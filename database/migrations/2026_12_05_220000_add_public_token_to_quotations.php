<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->string('public_token', 64)->nullable()->unique()->after('quotation_number');
        });

        // Existing quotations get a token too, so every quotation can be shared.
        DB::table('quotations')->whereNull('public_token')->orderBy('id')->each(function ($row) {
            DB::table('quotations')->where('id', $row->id)->update(['public_token' => Str::random(48)]);
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropUnique(['public_token']);
            $table->dropColumn('public_token');
        });
    }
};
