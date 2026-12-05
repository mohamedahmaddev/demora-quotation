<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->string('project_name')->nullable()->after('company_id');
            $table->string('contact_person')->nullable()->after('project_name');
            $table->string('contact_phone')->nullable()->after('contact_person');
            $table->string('delivery_lead_time')->nullable()->after('validity_days');
            $table->string('payment_terms')->nullable()->after('delivery_lead_time');
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropColumn(['project_name', 'contact_person', 'contact_phone', 'delivery_lead_time', 'payment_terms']);
        });
    }
};
