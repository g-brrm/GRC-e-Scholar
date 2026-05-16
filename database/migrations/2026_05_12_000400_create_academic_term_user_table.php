<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('academic_term_user')) {
            return;
        }

        Schema::create('academic_term_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['academic_term_id', 'user_id']);
            $table->index('user_id');
        });

        $defaultTermId = DB::table('academic_terms')
            ->where('is_active', true)
            ->value('id');

        if ($defaultTermId === null) {
            return;
        }

        $timestamp = now();

        $termAssignments = DB::table('users')
            ->selectRaw('id as user_id, COALESCE(added_academic_term_id, ?) as academic_term_id', [$defaultTermId])
            ->get()
            ->map(fn (object $row): array => [
                'academic_term_id' => (int) $row->academic_term_id,
                'user_id' => (int) $row->user_id,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])
            ->all();

        if ($termAssignments !== []) {
            DB::table('academic_term_user')->insert($termAssignments);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('academic_term_user')) {
            Schema::drop('academic_term_user');
        }
    }
};
