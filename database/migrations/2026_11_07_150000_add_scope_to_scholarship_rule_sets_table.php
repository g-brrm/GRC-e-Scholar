<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('scholarship_rule_sets', 'academic_term_id')) {
            Schema::table('scholarship_rule_sets', function (Blueprint $table): void {
                $table->foreignId('academic_term_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('academic_terms')
                    ->nullOnDelete();
                $table->string('purpose', 40)->nullable()->after('version');
                $table->timestamp('published_at')->nullable()->after('effective_from');
                $table->json('configuration')->nullable()->after('maximum_gwa');
                $table->index(['academic_term_id', 'purpose', 'is_active'], 'scholarship_rules_scope_active_index');
            });
        }

        DB::table('scholarship_rule_sets')
            ->whereNull('published_at')
            ->update(['published_at' => DB::raw('effective_from')]);

    }

    public function down(): void
    {
        if (! Schema::hasColumn('scholarship_rule_sets', 'academic_term_id')) {
            return;
        }

        Schema::table('scholarship_rule_sets', function (Blueprint $table): void {
            $table->dropIndex('scholarship_rules_scope_active_index');
            $table->dropForeign(['academic_term_id']);
            $table->dropColumn(['academic_term_id', 'purpose', 'published_at', 'configuration']);
        });
    }
};
