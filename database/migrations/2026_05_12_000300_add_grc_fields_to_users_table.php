<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();

            if (! Schema::hasColumn('users', 'first_name')) {
                $table->string('first_name')->nullable()->after('name');
            }

            if (! Schema::hasColumn('users', 'middle_name')) {
                $table->string('middle_name')->nullable()->after('first_name');
            }

            if (! Schema::hasColumn('users', 'last_name')) {
                $table->string('last_name')->nullable()->after('middle_name');
            }

            if (! Schema::hasColumn('users', 'user_code')) {
                $table->string('user_code')->nullable()->unique()->after('email');
            }

            if (! Schema::hasColumn('users', 'department_id')) {
                $table->foreignId('department_id')->nullable()->after('user_code')->constrained('departments')->nullOnDelete();
            }

            if (! Schema::hasColumn('users', 'status')) {
                $table->enum('status', ['active', 'inactive'])->default('active')->after('department_id');
                $table->index('status');
            }

            if (! Schema::hasColumn('users', 'added_academic_term_id')) {
                $table->foreignId('added_academic_term_id')->nullable()->after('status')->constrained('academic_terms')->nullOnDelete();
                $table->index('added_academic_term_id');
            }

            if (! Schema::hasColumn('users', 'password_decision_required')) {
                $table->boolean('password_decision_required')->default(false)->after('password');
            }

            if (! Schema::hasColumn('users', 'password_decision_made_at')) {
                $table->timestamp('password_decision_made_at')->nullable()->after('password_decision_required');
            }
        });

        DB::table('users')
            ->select(['id', 'name'])
            ->orderBy('id')
            ->chunkById(200, function ($users): void {
                foreach ($users as $user) {
                    [$firstName, $middleName, $lastName] = $this->splitFullName((string) ($user->name ?? ''));

                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'first_name' => $firstName !== '' ? $firstName : null,
                            'middle_name' => $middleName !== '' ? $middleName : null,
                            'last_name' => $lastName !== '' ? $lastName : null,
                            'user_code' => 'USR-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                            'password_decision_required' => false,
                            'password_decision_made_at' => now(),
                        ]);
                }
            });

        $activeAcademicTermId = DB::table('academic_terms')
            ->where('is_active', true)
            ->value('id');

        if ($activeAcademicTermId !== null) {
            DB::table('users')
                ->whereNull('added_academic_term_id')
                ->update(['added_academic_term_id' => $activeAcademicTermId]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $columnsToDrop = [];

            foreach ([
                'first_name',
                'middle_name',
                'last_name',
                'user_code',
                'department_id',
                'status',
                'added_academic_term_id',
                'password_decision_required',
                'password_decision_made_at',
            ] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $columnsToDrop[] = $column;
                }
            }

            if (Schema::hasColumn('users', 'added_academic_term_id')) {
                $table->dropForeign(['added_academic_term_id']);
            }

            if (Schema::hasColumn('users', 'department_id')) {
                $table->dropForeign(['department_id']);
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }

            $table->string('email')->nullable(false)->change();
        });
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function splitFullName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $parts = array_values(array_filter($parts, fn (string $value): bool => $value !== ''));

        if ($parts === []) {
            return ['', '', ''];
        }

        if (count($parts) === 1) {
            $token = (string) Str::of($parts[0])->squish()->title();

            return [$token, '', $token];
        }

        $firstName = (string) Str::of((string) array_shift($parts))->squish()->title();
        $lastName = (string) Str::of((string) array_pop($parts))->squish()->title();
        $middleName = (string) Str::of(implode(' ', $parts))->squish()->title();

        return [$firstName, $middleName, $lastName];
    }
};
