<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('renewal_requests', 'scholarship_rule_set_id')) {
            return;
        }

        Schema::table('renewal_requests', function (Blueprint $table): void {
            $table->foreignId('scholarship_rule_set_id')
                ->nullable()
                ->after('renewal_window_id')
                ->constrained('scholarship_rule_sets')
                ->nullOnDelete();
        });

        $defaultRuleSetId = DB::table('scholarship_rule_sets')
            ->where('version', 1)
            ->value('id');

        if ($defaultRuleSetId !== null) {
            DB::table('renewal_requests')
                ->whereNull('scholarship_rule_set_id')
                ->update(['scholarship_rule_set_id' => $defaultRuleSetId]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('renewal_requests', 'scholarship_rule_set_id')) {
            return;
        }

        Schema::table('renewal_requests', function (Blueprint $table): void {
            $table->dropForeign(['scholarship_rule_set_id']);
            $table->dropColumn('scholarship_rule_set_id');
        });
    }
};
