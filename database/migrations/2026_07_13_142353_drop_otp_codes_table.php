<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    /**
     * Drop the superseded otp_codes table.
     *
     * OTP-based email verification was replaced by Laravel's native
     * MustVerifyEmail + Fortify emailVerification() feature.
     */
    public function up(): void
    {
        Schema::dropIfExists('otp_codes');
    }

    /**
     * Re-create the otp_codes table (rollback safety).
     */
    public function down(): void
    {
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('email', 255);
            $table->string('code_hash', 255);
            $table->string('type', 50)->default('email_verification');
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('resent_at')->nullable();
            $table->unsignedTinyInteger('resend_count')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'type']);
        });
    }
};
