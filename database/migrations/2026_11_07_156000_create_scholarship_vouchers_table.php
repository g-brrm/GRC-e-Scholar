<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('scholarship_vouchers')) {
            return;
        }

        Schema::create('scholarship_vouchers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('renewal_request_id')
                ->unique('scholarship_vouchers_request_unique')
                ->constrained('renewal_requests')
                ->restrictOnDelete();
            $table->string('code_hash', 64)->unique('scholarship_vouchers_code_hash_unique');
            $table->text('code_ciphertext');
            $table->string('status', 20)->default('issued');
            $table->timestamp('issued_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('redeemed_at')->nullable();
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at'], 'scholarship_vouchers_status_expiry_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_vouchers');
    }
};
