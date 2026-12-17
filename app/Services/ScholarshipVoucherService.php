<?php

namespace App\Services;

use App\Events\VoucherIssued;
use App\Events\VoucherRedeemed;
use App\Events\VoucherVoided;
use App\Models\RenewalRequest;
use App\Models\ScholarshipVoucher;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScholarshipVoucherService
{
    public function issueFor(RenewalRequest $request, User $actor): ScholarshipVoucher
    {
        $this->ensureIssuanceAccess($actor);

        return DB::transaction(function () use ($request, $actor): ScholarshipVoucher {
            $lockedRequest = RenewalRequest::query()
                ->with(['user', 'scholarshipRuleSet', 'renewalWindow'])
                ->whereKey($request->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedRequest === null || $lockedRequest->status !== 'approved') {
                throw ValidationException::withMessages([
                    'voucher' => 'A voucher can only be issued for an approved Renewal request.',
                ]);
            }

            app(ScholarshipReviewService::class)->assertRenewalReadyForFinalization($lockedRequest);

            $existing = ScholarshipVoucher::query()
                ->where('renewal_request_id', $lockedRequest->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $code = 'GRC-'.strtoupper(bin2hex(random_bytes(12)));

                try {
                    $voucher = ScholarshipVoucher::query()->create([
                        'renewal_request_id' => $lockedRequest->id,
                        'code_hash' => hash('sha256', $code),
                        'code_ciphertext' => $code,
                        'status' => 'issued',
                        'issued_at' => now(),
                    ]);

                    app(SecurityAuditService::class)->recordRequired(
                        'scholarship',
                        'voucher_issued',
                        $actor,
                        $voucher,
                        ['renewal_request_id' => $lockedRequest->id],
                    );

                    event(new VoucherIssued($voucher, $lockedRequest->user));

                    return $voucher;
                } catch (QueryException $exception) {
                    if (! $this->isUniqueConstraintViolation($exception)) {
                        throw $exception;
                    }
                }
            }

            throw new \RuntimeException('A unique scholarship voucher could not be issued.');
        });
    }

    public function redeem(string $code, User $actor): ScholarshipVoucher
    {
        $this->ensureRedemptionAccess($actor);
        $normalizedCode = strtoupper(trim($code));

        if ($normalizedCode === '') {
            throw ValidationException::withMessages(['code' => 'Enter a voucher code.']);
        }

        $expired = false;
        $redeemed = false;
        $voucher = DB::transaction(function () use ($normalizedCode, $actor, &$expired, &$redeemed): ScholarshipVoucher {
            $voucher = ScholarshipVoucher::query()
                ->where('code_hash', hash('sha256', $normalizedCode))
                ->lockForUpdate()
                ->first();

            if ($voucher === null) {
                throw ValidationException::withMessages(['code' => 'The voucher code is invalid.']);
            }

            if ($voucher->status === 'redeemed') {
                return $voucher;
            }

            if ($voucher->status !== 'issued') {
                throw ValidationException::withMessages(['code' => 'This voucher is no longer redeemable.']);
            }

            if ($voucher->expires_at?->isPast()) {
                $voucher->forceFill(['status' => 'expired'])->save();
                $expired = true;

                return $voucher->fresh();
            }

            $voucher->forceFill([
                'status' => 'redeemed',
                'redeemed_at' => now(),
                'redeemed_by' => $actor->id,
            ])->save();

            $redeemed = true;

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'voucher_redeemed',
                $actor,
                $voucher,
                ['renewal_request_id' => $voucher->renewal_request_id],
            );

            return $voucher->fresh();
        });

        if ($expired) {
            app(SecurityAuditService::class)->record(
                'scholarship',
                'voucher_expired',
                $actor,
                $voucher,
            );

            throw ValidationException::withMessages(['code' => 'This voucher has expired.']);
        }

        if ($redeemed) {
            $voucher->loadMissing('renewalRequest.user');
            if ($voucher->renewalRequest?->user !== null) {
                event(new VoucherRedeemed($voucher, $voucher->renewalRequest->user));
            }
        }

        return $voucher;
    }

    public function void(ScholarshipVoucher $voucher, User $actor, string $reason): ScholarshipVoucher
    {
        $this->ensureIssuanceAccess($actor);
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A reason is required to void a voucher.']);
        }

        $voidedVoucher = DB::transaction(function () use ($voucher, $actor, $reason): ScholarshipVoucher {
            $locked = ScholarshipVoucher::query()->whereKey($voucher->getKey())->lockForUpdate()->first();

            if ($locked === null || $locked->status !== 'issued') {
                throw ValidationException::withMessages(['voucher' => 'Only an issued voucher can be voided.']);
            }

            $locked->forceFill([
                'status' => 'void',
                'void_reason' => $reason,
            ])->save();

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'voucher_voided',
                $actor,
                $locked,
                ['reason' => $reason, 'renewal_request_id' => $locked->renewal_request_id],
            );

            return $locked->fresh(['renewalRequest.user']);
        });

        if ($voidedVoucher->renewalRequest?->user !== null) {
            event(new VoucherVoided($voidedVoucher, $voidedVoucher->renewalRequest->user, $reason));
        }

        return $voidedVoucher;
    }

    private function ensureIssuanceAccess(User $actor): void
    {
        abort_unless(
            $actor->isScholarshipHead() && $actor->hasEffectivePermission('vouchers.manage'),
            403,
        );
    }

    private function ensureRedemptionAccess(User $actor): void
    {
        $this->ensureIssuanceAccess($actor);
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        return in_array((string) $exception->getCode(), ['23000', '23505'], true);
    }
}
