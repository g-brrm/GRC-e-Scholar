<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('renewal_requests', 'scholarship_cycle_id')) {
            Schema::table('renewal_requests', function (Blueprint $table): void {
                $table->foreignId('scholarship_cycle_id')
                    ->nullable()
                    ->after('renewal_window_id')
                    ->constrained('scholarship_cycles')
                    ->nullOnDelete();
                $table->json('rule_snapshot')->nullable()->after('scholarship_rule_set_id');
                $table->json('compliance_snapshot')->nullable()->after('rule_snapshot');
                $table->timestamp('submitted_at')->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('renewal_requests', 'scholarship_cycle_id')) {
            return;
        }

        Schema::table('renewal_requests', function (Blueprint $table): void {
            $table->dropForeign(['scholarship_cycle_id']);
            $table->dropColumn(['scholarship_cycle_id', 'rule_snapshot', 'compliance_snapshot', 'submitted_at']);
        });
    }
};
