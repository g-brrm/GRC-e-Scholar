<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gratis_hours', function (Blueprint $table) {
            $table->string('duty_type', 20)->default('regular_duty')->after('hours');
            $table->index('duty_type');
        });
    }

    public function down(): void
    {
        Schema::table('gratis_hours', function (Blueprint $table) {
            $table->dropIndex(['duty_type']);
            $table->dropColumn('duty_type');
        });
    }
};
