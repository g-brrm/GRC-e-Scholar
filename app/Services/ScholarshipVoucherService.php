<?php

namespace App\Services;

use App\Events\VoucherIssued;
use App\Events\VoucherRedeemed;
use App\Events\VoucherVoided;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\ScholarshipVoucher;
use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScholarshipVoucherService
{
    public function issueFor(RenewalRequest $request, User $actor): ScholarshipVoucher
    {
        $this->ensureVoucherAccess($actor);

        return $this->issueForActor($request, $actor, 'manual');
    }

    public function issueForSystemAuto(RenewalRequest $request): ScholarshipVoucher
    {
        return $this->issueForActor($request, null, 'system_auto');
    }

    private function issueForActor(RenewalRequest $request, ?User $actor, string $source): ScholarshipVoucher
    {
        return DB::transaction(function () use ($request, $actor, $source): ScholarshipVoucher {
            $lockedRequest = RenewalRequest::query()
                ->with(['user', 'scholarshipCycle', 'scholarshipRuleSet', 'renewalWindow', 'renewalDocuments'])
                ->whereKey($request->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedRequest === null || $lockedRequest->status !== 'approved') {
                throw ValidationException::withMessages([
                    'voucher' => 'A voucher can only be issued for an approved Renewal request.',
                ]);
            }

            if ($source === 'system_auto') {
                if ($lockedRequest->scholarshipCycle?->isRenewal() !== true
                    || $lockedRequest->scholarshipCycle->auto_approve_renewal !== true
                    || $lockedRequest->approval_source !== 'system_auto') {
                    throw ValidationException::withMessages([
                        'voucher' => 'System voucher issuance is not enabled for this Renewal cycle.',
                    ]);
                }

                if ($lockedRequest->renewalDocuments->contains(
                    fn (RenewalDocument $document): bool => in_array($document->status, ['pending', 'rejected'], true),
                )) {
                    throw ValidationException::withMessages([
                        'voucher' => 'Pending or rejected documents require manual review before system voucher issuance.',
                    ]);
                }
            }

            app(ScholarshipReviewService::class)->assertRenewalReadyForFinalization($lockedRequest);

            $existing = ScholarshipVoucher::query()
                ->where('renewal_request_id', $lockedRequest->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $this->createIssueFromLegacyLocked($existing);

                return $existing;
            }

            $code = $this->newCode();
            $voucher = ScholarshipVoucher::query()->create([
                'renewal_request_id' => $lockedRequest->id,
                'code_hash' => hash('sha256', $code),
                'code_ciphertext' => $code,
                'status' => 'issued',
                'issued_at' => now(),
            ]);
            $issue = ScholarshipVoucherIssue::query()->create([
                'renewal_request_id' => $lockedRequest->id,
                'legacy_voucher_id' => $voucher->id,
                'issue_number' => 1,
                'code_ciphertext' => $code,
                'code_hash' => $voucher->code_hash,
                'code_reference' => $this->referenceFor($code),
                'status' => 'issued',
                'issued_at' => $voucher->issued_at,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'voucher_issued',
                $actor,
                $voucher,
                [
                    'renewal_request_id' => $lockedRequest->id,
                    'voucher_issue_id' => $issue->id,
                    'actor_type' => $source === 'system_auto' ? 'system' : 'user',
                    'approval_source' => $source,
                ],
            );

            event(new VoucherIssued($voucher, $lockedRequest->user));

            return $voucher;
        });
    }

    public function backfillLegacyIssues(): int
    {
        $created = 0;

        ScholarshipVoucher::query()
            ->select(['id', 'renewal_request_id'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $vouchers) use (&$created): void {
                foreach ($vouchers as $voucher) {
                    $created += (int) DB::transaction(function () use ($voucher): bool {
                        $request = RenewalRequest::query()
                            ->whereKey($voucher->renewal_request_id)
                            ->lockForUpdate()
                            ->firstOrFail();
                        $legacy = ScholarshipVoucher::query()
                            ->whereKey($voucher->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if ($legacy->issue()->exists()
                            || ScholarshipVoucherIssue::query()
                                ->where('renewal_request_id', $request->id)
                                ->where('issue_number', 1)
                                ->exists()) {
                            return false;
                        }

                        $this->createIssueFromLegacyLocked($legacy);

                        return true;
                    });
                }
            });

        return $created;
    }

    public function searchQuery(string $search): Builder
    {
        $term = trim($search);
        $normalizedCode = $this->normalizeCode($term);
        $compactTerm = strtoupper((string) preg_replace('/[^A-Z0-9]/i', '', $normalizedCode));
        $referenceSearch = substr($compactTerm, -8);
        $escapedReference = addcslashes($referenceSearch, '\\%_');

        return ScholarshipVoucherIssue::query()
            ->with([
                'renewalRequest.user:id,name,user_code',
                'renewalRequest.academicTerm:id,academic_year_start,academic_year_end,semester',
            ])
            ->when($term !== '', function (Builder $query) use ($normalizedCode, $term, $escapedReference): void {
                $codeHash = hash('sha256', $normalizedCode);
                $query->where(function (Builder $searchQuery) use ($codeHash, $term, $escapedReference): void {
                    $searchQuery
                        ->where('code_hash', $codeHash)
                        ->orWhere('code_reference', 'like', '%'.$escapedReference.'%')
                        ->orWhereHas('renewalRequest.user', function (Builder $userQuery) use ($term): void {
                            $userQuery
                                ->where('name', 'like', '%'.$term.'%')
                                ->orWhere('user_code', 'like', '%'.$term.'%');
                        });
                });
            })
            ->latest('issued_at')
            ->latest('id');
    }

    public function redeem(string $code, User $actor): ScholarshipVoucher
    {
        $this->ensureVoucherAccess($actor);
        $normalizedCode = $this->normalizeCode($code);

        if ($normalizedCode === '') {
            throw ValidationException::withMessages(['code' => 'Enter a voucher code.']);
        }

        $issue = ScholarshipVoucherIssue::query()
            ->where('code_hash', hash('sha256', $normalizedCode))
            ->first();

        if ($issue === null) {
            $legacy = ScholarshipVoucher::query()
                ->where('code_hash', hash('sha256', $normalizedCode))
                ->first();

            if ($legacy === null) {
                throw ValidationException::withMessages(['code' => 'The voucher code is invalid.']);
            }

            $issue = $this->bridgeLegacyVoucher($legacy);
        }

        if ($issue->status === 'redeemed') {
            $legacyVoucher = $issue->legacyVoucher()->first();

            if ($legacyVoucher !== null) {
                return $legacyVoucher;
            }

            throw ValidationException::withMessages(['code' => 'This voucher has already been redeemed.']);
        }

        $updatedIssue = $this->redeemIssue((int) $issue->id, $actor);

        if ($updatedIssue->status !== 'redeemed') {
            $message = match ($updatedIssue->effectiveStatus()) {
                'expired' => 'This voucher has expired.',
                'void' => 'This voucher has been voided.',
                default => 'This voucher is no longer redeemable.',
            };

            throw ValidationException::withMessages(['code' => $message]);
        }

        $legacyVoucher = $updatedIssue->legacyVoucher()->first();

        if ($legacyVoucher === null) {
            throw ValidationException::withMessages([
                'code' => 'Use the voucher scan page to redeem this reissued voucher.',
            ]);
        }

        return $legacyVoucher;
    }

    public function redeemIssue(int $issueId, User $actor): ScholarshipVoucherIssue
    {
        $this->ensureVoucherAccess($actor);
        $snapshot = ScholarshipVoucherIssue::query()->findOrFail($issueId);
        $didRedeem = false;

        $issue = DB::transaction(function () use ($snapshot, $actor, &$didRedeem): ScholarshipVoucherIssue {
            $request = RenewalRequest::query()
                ->with('user')
                ->whereKey($snapshot->renewal_request_id)
                ->lockForUpdate()
                ->firstOrFail();
            $locked = ScholarshipVoucherIssue::query()
                ->whereKey($snapshot->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'issued') {
                if ($locked->status === 'redeemed') {
                    throw ValidationException::withMessages(['voucher' => 'This voucher has already been redeemed.']);
                }

                if ($locked->status === 'void') {
                    throw ValidationException::withMessages(['voucher' => 'This voucher has been voided.']);
                }

                return $locked->fresh();
            }

            if ($locked->expires_at !== null && $locked->expires_at->lessThanOrEqualTo(now())) {
                $locked->forceFill(['status' => 'expired'])->save();
                $this->syncLegacyState($locked, ['status' => 'expired']);

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    'voucher_expired',
                    $actor,
                    $locked,
                    ['renewal_request_id' => $locked->renewal_request_id, 'source' => 'redemption_check'],
                );

                return $locked->fresh();
            }

            $locked->forceFill([
                'status' => 'redeemed',
                'redeemed_at' => now(),
                'redeemed_by' => $actor->id,
            ])->save();
            $this->syncLegacyState($locked, [
                'status' => 'redeemed',
                'redeemed_at' => $locked->redeemed_at,
                'redeemed_by' => $actor->id,
            ]);
            $didRedeem = true;

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'voucher_redeemed',
                $actor,
                $locked,
                ['renewal_request_id' => $locked->renewal_request_id, 'issue_number' => $locked->issue_number],
            );

            return $locked->fresh(['renewalRequest.user']);
        });

        if ($didRedeem && $requestUser = $issue->renewalRequest?->user) {
            event(new VoucherRedeemed($issue, $requestUser));
        }

        return $issue;
    }

    public function void(ScholarshipVoucher $voucher, User $actor, string $reason): ScholarshipVoucher
    {
        $this->ensureVoucherAccess($actor);
        $reason = $this->validatedReason($reason, 'reason');
        $issue = $voucher->issue()->first() ?? $this->bridgeLegacyVoucher($voucher);
        $voided = $this->voidIssue((int) $issue->id, $actor, $reason);

        return $voided->legacyVoucher()->firstOrFail();
    }

    public function voidIssue(int $issueId, User $actor, string $reason): ScholarshipVoucherIssue
    {
        $this->ensureVoucherAccess($actor);
        $reason = $this->validatedReason($reason, 'reason');
        $snapshot = ScholarshipVoucherIssue::query()->findOrFail($issueId);

        $issue = DB::transaction(function () use ($snapshot, $actor, $reason): ScholarshipVoucherIssue {
            RenewalRequest::query()
                ->whereKey($snapshot->renewal_request_id)
                ->lockForUpdate()
                ->firstOrFail();
            $locked = ScholarshipVoucherIssue::query()
                ->whereKey($snapshot->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'issued') {
                throw ValidationException::withMessages(['voucher' => 'Only an issued voucher can be voided.']);
            }

            $locked->forceFill([
                'status' => 'void',
                'void_reason' => $reason,
            ])->save();
            $this->syncLegacyState($locked, ['status' => 'void', 'void_reason' => $reason]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'voucher_voided',
                $actor,
                $locked,
                ['reason' => $reason, 'renewal_request_id' => $locked->renewal_request_id],
            );

            return $locked->fresh(['renewalRequest.user']);
        });

        if ($issue->renewalRequest?->user !== null) {
            event(new VoucherVoided($issue, $issue->renewalRequest->user, $reason));
        }

        return $issue;
    }

    public function reissueForRenewal(
        RenewalRequest $request,
        User $actor,
        string $reason,
    ): ScholarshipVoucherIssue {
        $this->ensureVoucherAccess($actor);
        $reason = $this->validatedReason($reason, 'reason');

        $issue = DB::transaction(function () use ($request, $actor, $reason): ScholarshipVoucherIssue {
            $lockedRequest = RenewalRequest::query()
                ->with('user')
                ->whereKey($request->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== 'approved') {
                throw ValidationException::withMessages([
                    'voucher' => 'A voucher can only be reissued for an approved Renewal request.',
                ]);
            }

            $previous = $this->currentIssueForLockedRequest($lockedRequest);

            if ($previous === null || $previous->status !== 'void') {
                throw ValidationException::withMessages([
                    'voucher' => 'A new voucher can be issued only after the current voucher has been voided.',
                ]);
            }

            $code = $this->newCode();
            $newIssue = ScholarshipVoucherIssue::query()->create([
                'renewal_request_id' => $lockedRequest->id,
                'issue_number' => $previous->issue_number + 1,
                'code_ciphertext' => $code,
                'code_hash' => hash('sha256', $code),
                'code_reference' => $this->referenceFor($code),
                'status' => 'issued',
                'issued_at' => now(),
                'replaces_issue_id' => $previous->id,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'voucher_reissued',
                $actor,
                $newIssue,
                [
                    'reason' => $reason,
                    'renewal_request_id' => $lockedRequest->id,
                    'previous_issue_id' => $previous->id,
                    'issue_number' => $newIssue->issue_number,
                ],
            );

            return $newIssue->fresh(['renewalRequest.user']);
        });

        if ($issue->renewalRequest?->user !== null) {
            event(new VoucherIssued($issue, $issue->renewalRequest->user));
        }

        return $issue;
    }

    public function voidForRenewalReversal(
        RenewalRequest $request,
        User $actor,
        string $reason,
    ): ?ScholarshipVoucherIssue {
        $this->ensureVoucherAccess($actor);
        $reason = $this->validatedReason($reason, 'reason');
        $didVoid = false;

        $issue = DB::transaction(function () use ($request, $actor, $reason, &$didVoid): ?ScholarshipVoucherIssue {
            $lockedRequest = RenewalRequest::query()
                ->with('user')
                ->whereKey($request->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $locked = $this->currentIssueForLockedRequest($lockedRequest);

            if ($locked === null) {
                return null;
            }

            if ($locked->status === 'redeemed') {
                throw ValidationException::withMessages([
                    'renewal' => 'This approved renewal cannot be reversed because its voucher has already been redeemed.',
                ]);
            }

            if ($locked->status === 'void') {
                return $locked->fresh(['renewalRequest.user']);
            }

            if (! in_array($locked->status, ['issued', 'expired'], true)) {
                throw ValidationException::withMessages([
                    'renewal' => 'The voucher state does not allow renewal reversal.',
                ]);
            }

            $locked->forceFill([
                'status' => 'void',
                'void_reason' => $reason,
            ])->save();
            $this->syncLegacyState($locked, ['status' => 'void', 'void_reason' => $reason]);
            $didVoid = true;

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'voucher_voided',
                $actor,
                $locked,
                [
                    'reason' => $reason,
                    'reason_source' => 'renewal_reversal',
                    'renewal_request_id' => $locked->renewal_request_id,
                    'issue_number' => $locked->issue_number,
                ],
            );

            return $locked->fresh(['renewalRequest.user']);
        });

        if ($didVoid && $issue?->renewalRequest?->user !== null) {
            event(new VoucherVoided($issue, $issue->renewalRequest->user, $reason));
        }

        return $issue;
    }

    public function expireDue(): int
    {
        $now = now();
        $expired = 0;

        ScholarshipVoucherIssue::query()
            ->where('status', 'issued')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->select(['id', 'renewal_request_id'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $issues) use (&$expired, $now): void {
                foreach ($issues as $issue) {
                    $expired += (int) DB::transaction(function () use ($issue, $now): bool {
                        RenewalRequest::query()
                            ->whereKey($issue->renewal_request_id)
                            ->lockForUpdate()
                            ->firstOrFail();
                        $locked = ScholarshipVoucherIssue::query()
                            ->whereKey($issue->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if ($locked->status !== 'issued'
                            || $locked->expires_at === null
                            || $locked->expires_at->greaterThan($now)) {
                            return false;
                        }

                        $locked->forceFill(['status' => 'expired'])->save();
                        $this->syncLegacyState($locked, ['status' => 'expired']);

                        app(SecurityAuditService::class)->recordRequired(
                            'scholarship',
                            'voucher_expired',
                            null,
                            $locked,
                            [
                                'renewal_request_id' => $locked->renewal_request_id,
                                'issue_number' => $locked->issue_number,
                                'source' => 'scheduled_expiry',
                            ],
                        );

                        return true;
                    });
                }
            });

        return $expired;
    }

    public function bridgeLegacyVoucher(ScholarshipVoucher $voucher): ScholarshipVoucherIssue
    {
        return DB::transaction(function () use ($voucher): ScholarshipVoucherIssue {
            $request = RenewalRequest::query()
                ->whereKey($voucher->renewal_request_id)
                ->lockForUpdate()
                ->firstOrFail();
            $legacy = ScholarshipVoucher::query()
                ->whereKey($voucher->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            return $this->createIssueFromLegacyLocked($legacy, $request);
        });
    }

    private function currentIssueForLockedRequest(RenewalRequest $request): ?ScholarshipVoucherIssue
    {
        $issue = ScholarshipVoucherIssue::query()
            ->where('renewal_request_id', $request->id)
            ->orderByDesc('issue_number')
            ->lockForUpdate()
            ->first();

        if ($issue !== null) {
            return $issue;
        }

        $legacy = ScholarshipVoucher::query()
            ->where('renewal_request_id', $request->id)
            ->lockForUpdate()
            ->first();

        return $legacy === null ? null : $this->createIssueFromLegacyLocked($legacy, $request);
    }

    private function createIssueFromLegacyLocked(
        ScholarshipVoucher $legacy,
        ?RenewalRequest $request = null,
    ): ScholarshipVoucherIssue {
        $existing = ScholarshipVoucherIssue::query()
            ->where('legacy_voucher_id', $legacy->id)
            ->orWhere(function (Builder $query) use ($legacy): void {
                $query->where('renewal_request_id', $legacy->renewal_request_id)
                    ->where('issue_number', 1);
            })
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            if ($existing->legacy_voucher_id === null) {
                $existing->forceFill(['legacy_voucher_id' => $legacy->id])->save();
            }

            return $existing;
        }

        $code = $legacy->code;

        if ($code === '') {
            throw new \RuntimeException("Legacy voucher {$legacy->id} decrypted to an empty code.");
        }

        $now = now();
        $id = DB::table('scholarship_voucher_issues')->insertGetId([
            'renewal_request_id' => $legacy->renewal_request_id,
            'legacy_voucher_id' => $legacy->id,
            'issue_number' => 1,
            'code_ciphertext' => $legacy->getRawOriginal('code_ciphertext'),
            'code_hash' => $legacy->code_hash,
            'code_reference' => $this->referenceFor($code),
            'status' => $legacy->status,
            'issued_at' => $legacy->issued_at,
            'expires_at' => $legacy->expires_at,
            'redeemed_at' => $legacy->redeemed_at,
            'redeemed_by' => $legacy->redeemed_by,
            'void_reason' => $legacy->void_reason,
            'replaces_issue_id' => null,
            'created_at' => $legacy->created_at ?? $now,
            'updated_at' => $legacy->updated_at ?? $now,
        ]);
        $issue = ScholarshipVoucherIssue::query()->findOrFail($id);

        app(SecurityAuditService::class)->recordRequired(
            'scholarship',
            'voucher_issue_backfilled',
            null,
            $issue,
            [
                'legacy_voucher_id' => $legacy->id,
                'renewal_request_id' => ($request ?? $legacy->renewalRequest()->first())?->id,
            ],
        );

        return $issue;
    }

    private function syncLegacyState(ScholarshipVoucherIssue $issue, array $attributes): void
    {
        if ($issue->legacy_voucher_id === null) {
            return;
        }

        $legacy = ScholarshipVoucher::query()
            ->whereKey($issue->legacy_voucher_id)
            ->lockForUpdate()
            ->first();

        if ($legacy !== null) {
            $legacy->forceFill($attributes)->save();
        }
    }

    private function ensureVoucherAccess(User $actor): void
    {
        abort_unless(
            $actor->canOverrideScholarshipDecisions()
                && $actor->hasEffectivePermission('vouchers.manage'),
            403,
        );
    }

    private function validatedReason(string $reason, string $field): string
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages([$field => 'A written reason of at least 3 characters is required.']);
        }

        return $reason;
    }

    private function newCode(): string
    {
        return 'GRC-'.strtoupper(bin2hex(random_bytes(12)));
    }

    private function referenceFor(string $code): string
    {
        return substr((string) preg_replace('/[^A-Z0-9]/', '', strtoupper($code)), -8);
    }

    private function normalizeCode(string $code): string
    {
        $trimmed = trim($code);
        $payload = json_decode($trimmed, true);

        if (is_array($payload)
            && ($payload['type'] ?? null) === 'scholarship_voucher'
            && is_string($payload['code'] ?? null)) {
            $trimmed = $payload['code'];
        }

        return strtoupper((string) preg_replace('/\s+/', '', trim($trimmed)));
    }
}
