<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedTinyInteger('failed_login_attempts')->default(0)->after('status');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            $table->ipAddress('last_login_ip')->nullable()->after('locked_until');
            $table->timestamp('last_login_at')->nullable()->after('last_login_ip');

            $table->index('locked_until');
        });

        DB::table('users')
            ->whereNull('status')
            ->update(['status' => 'active']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['locked_until']);
            $table->dropColumn([
                'failed_login_attempts',
                'locked_until',
                'last_login_ip',
                'last_login_at',
            ]);
        });
    }
};
