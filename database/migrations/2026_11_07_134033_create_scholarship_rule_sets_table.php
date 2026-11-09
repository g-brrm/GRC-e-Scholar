<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('scholarship_rule_sets')) {
            return;
        }

        Schema::create('scholarship_rule_sets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('version');
            $table->unsignedSmallInteger('gratis_required_hours');
            $table->unsignedSmallInteger('fellowship_required_count');
            $table->unsignedSmallInteger('caregroup_required_count');
            $table->unsignedSmallInteger('devotion_required_months');
            $table->decimal('maximum_gwa', 3, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamp('effective_from')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('version', 'scholarship_rule_sets_version_unique');
            $table->index(['is_active', 'effective_from'], 'scholarship_rule_sets_active_effective_index');
        });

        DB::table('scholarship_rule_sets')->insert([
            'version' => 1,
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 4,
            'caregroup_required_count' => 8,
            'devotion_required_months' => 4,
            'maximum_gwa' => 2.50,
            'is_active' => true,
            'effective_from' => now(),
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_rule_sets');
    }
};
