<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'course_program')) {
                $table->string('course_program', 100)->nullable()->after('scholarship_type');
            }

            if (! Schema::hasColumn('users', 'gender')) {
                $table->string('gender', 50)->nullable()->after('course_program');
            }

            if (! Schema::hasColumn('users', 'faction')) {
                $table->string('faction', 100)->nullable()->after('gender');
            }

            if (! Schema::hasColumn('users', 'scholarship_value')) {
                $table->string('scholarship_value', 50)->nullable()->after('faction');
            }

            if (! Schema::hasColumn('users', 'duty_type')) {
                $table->string('duty_type', 100)->nullable()->after('scholarship_value');
            }

            if (! Schema::hasColumn('users', 'contact_no')) {
                $table->string('contact_no', 50)->nullable()->after('duty_type');
            }

            if (! Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable()->after('contact_no');
            }

            if (! Schema::hasColumn('users', 'church')) {
                $table->string('church', 100)->nullable()->after('address');
            }

            if (! Schema::hasColumn('users', 'fellowship')) {
                $table->string('fellowship', 100)->nullable()->after('church');
            }

            if (! Schema::hasColumn('users', 'caregroup')) {
                $table->string('caregroup', 100)->nullable()->after('fellowship');
            }

            if (! Schema::hasColumn('users', 'gratis')) {
                $table->string('gratis', 100)->nullable()->after('caregroup');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $columns = array_values(array_filter([
            'course_program',
            'gender',
            'faction',
            'scholarship_value',
            'duty_type',
            'contact_no',
            'address',
            'church',
            'fellowship',
            'caregroup',
            'gratis',
        ], fn (string $column): bool => Schema::hasColumn('users', $column)));

        if ($columns === []) {
            return;
        }

        Schema::table('users', fn (Blueprint $table): mixed => $table->dropColumn($columns));
    }
};
