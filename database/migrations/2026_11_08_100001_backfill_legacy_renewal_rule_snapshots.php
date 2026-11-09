<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('renewal_requests', 'rule_snapshot')) {
            return;
        }

        DB::table('renewal_requests')
            ->whereNull('rule_snapshot')
            ->whereNotNull('scholarship_rule_set_id')
            ->orderBy('id')
            ->chunkById(100, function ($requests): void {
                foreach ($requests as $request) {
                    $rule = DB::table('scholarship_rule_sets')
                        ->where('id', $request->scholarship_rule_set_id)
                        ->first();

                    if ($rule === null) {
                        continue;
                    }

                    DB::table('renewal_requests')
                        ->where('id', $request->id)
                        ->update([
                            'rule_snapshot' => json_encode([
                                'id' => $rule->id,
                                'version' => $rule->version,
                                'academic_term_id' => $rule->academic_term_id,
                                'purpose' => $rule->purpose,
                                'gratis_required_hours' => $rule->gratis_required_hours,
                                'fellowship_required_count' => $rule->fellowship_required_count,
                                'caregroup_required_count' => $rule->caregroup_required_count,
                                'devotion_required_months' => $rule->devotion_required_months,
                                'maximum_gwa' => $rule->maximum_gwa,
                                'configuration' => $rule->configuration
                                    ? json_decode($rule->configuration, true)
                                    : [],
                                'published_at' => $rule->published_at,
                            ], JSON_THROW_ON_ERROR),
                        ]);
                }
            });
    }

    public function down(): void
    {
        // Snapshot data is retained so a rollback cannot erase historical evidence.
    }
};
