<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarship_cycles', function (Blueprint $table) {
            if (! Schema::hasColumn('scholarship_cycles', 'auto_approve_renewal')) {
                $table->boolean('auto_approve_renewal')->default(false)->after('auto_approve_updating');
            }
        });

        Schema::table('renewal_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('renewal_requests', 'approval_source')) {
                $table->string('approval_source', 30)->default('manual')->after('status')->index();
            }
        });

        Schema::table('renewal_request_attempts', function (Blueprint $table) {
            if (! Schema::hasColumn('renewal_request_attempts', 'decision_source')) {
                $table->string('decision_source', 30)->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('renewal_request_attempts', function (Blueprint $table) {
            if (Schema::hasColumn('renewal_request_attempts', 'decision_source')) {
                $table->dropColumn('decision_source');
            }
        });

        Schema::table('renewal_requests', function (Blueprint $table) {
            if (Schema::hasColumn('renewal_requests', 'approval_source')) {
                $table->dropIndex(['approval_source']);
                $table->dropColumn('approval_source');
            }
        });

        Schema::table('scholarship_cycles', function (Blueprint $table) {
            if (Schema::hasColumn('scholarship_cycles', 'auto_approve_renewal')) {
                $table->dropColumn('auto_approve_renewal');
            }
        });
    }
};
