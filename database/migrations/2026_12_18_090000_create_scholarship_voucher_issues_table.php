<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('scholarship_voucher_issues')) {
            return;
        }

        Schema::create('scholarship_voucher_issues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('renewal_request_id')
                ->constrained('renewal_requests')
                ->restrictOnDelete();
            $table->foreignId('legacy_voucher_id')->nullable()
                ->constrained('scholarship_vouchers')
                ->nullOnDelete();
            $table->unsignedInteger('issue_number');
            $table->text('code_ciphertext');
            $table->string('code_hash', 64)->unique('scholarship_voucher_issues_code_hash_unique');
            $table->string('code_reference', 8)->index('scholarship_voucher_issues_reference_index');
            $table->string('status', 20)->default('issued');
            $table->timestamp('issued_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('redeemed_at')->nullable();
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->foreignId('replaces_issue_id')->nullable()
                ->constrained('scholarship_voucher_issues')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['renewal_request_id', 'issue_number'], 'scholarship_voucher_issues_number_unique');
            $table->unique('legacy_voucher_id', 'scholarship_voucher_issues_legacy_unique');
            $table->index(['status', 'expires_at'], 'scholarship_voucher_issues_status_expiry_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_voucher_issues');
    }
};
