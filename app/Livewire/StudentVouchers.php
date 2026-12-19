<?php

namespace App\Livewire;

use App\Models\ScholarshipVoucherIssue;
use App\Services\UserQrCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;

#[Title('My Vouchers')]
class StudentVouchers extends StudentBaseComponent
{
    public function render(): View
    {
        $this->authorizeStudentAccess();

        $vouchers = ScholarshipVoucherIssue::query()
            ->with(['renewalRequest.academicTerm'])
            ->whereHas('renewalRequest', fn (Builder $query): Builder => $query
                ->where('user_id', auth()->id())
                ->whereIn('status', ['approved', 'reversed']))
            ->orderByDesc('issued_at')
            ->get();

        $qrCodes = $vouchers
            ->filter(fn (ScholarshipVoucherIssue $voucher): bool => $voucher->effectiveStatus() === 'issued')
            ->mapWithKeys(function (ScholarshipVoucherIssue $voucher): array {
                $payload = json_encode([
                    'type' => 'scholarship_voucher',
                    'code' => $voucher->code,
                ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

                return [$voucher->id => app(UserQrCodeService::class)->renderSvg($payload, 280)];
            });

        return view('livewire.student-vouchers', [
            'vouchers' => $vouchers,
            'qrCodes' => $qrCodes,
        ]);
    }
}
