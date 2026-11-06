<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('renewal_requests', function (Blueprint $table) {
            $table->date('selected_renewal_date')->nullable()->after('renewal_window_id');
            $table->string('voucher', 100)->nullable()->after('selected_renewal_date');
            $table->string('control_number', 100)->nullable()->after('voucher');
        });
    }

    public function down(): void
    {
        Schema::table('renewal_requests', function (Blueprint $table) {
            $table->dropColumn(['selected_renewal_date', 'voucher', 'control_number']);
        });
    }
};
