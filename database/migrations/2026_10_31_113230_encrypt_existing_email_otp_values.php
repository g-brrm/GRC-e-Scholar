<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('email_otps')
            ->select(['id', 'otp'])
            ->orderBy('id')
            ->chunkById(100, function ($otps): void {
                foreach ($otps as $otp) {
                    if (strlen((string) $otp->otp) !== 6 || ! ctype_digit((string) $otp->otp)) {
                        continue;
                    }

                    DB::table('email_otps')
                        ->where('id', $otp->id)
                        ->update(['otp' => Crypt::encryptString((string) $otp->otp)]);
                }
            });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('email_otps')
            ->select(['id', 'otp'])
            ->orderBy('id')
            ->chunkById(100, function ($otps): void {
                foreach ($otps as $otp) {
                    DB::table('email_otps')
                        ->where('id', $otp->id)
                        ->update(['otp' => Crypt::decryptString((string) $otp->otp)]);
                }
            });

    }
};
