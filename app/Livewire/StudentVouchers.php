<?php

namespace App\Livewire;

use App\Models\ScholarshipVoucher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;

#[Title('My Vouchers')]
class StudentVouchers extends StudentBaseComponent
{
    public function render(): View
    {
        $this->authorizeStudentAccess();

        $vouchers = ScholarshipVoucher::query()
            ->with(['renewalRequest.academicTerm'])
            ->whereHas('renewalRequest', fn (Builder $query): Builder => $query
                ->where('user_id', auth()->id())
                ->where('status', 'approved'))
            ->orderByDesc('issued_at')
            ->get();

        return view('livewire.student-vouchers', ['vouchers' => $vouchers]);
    }
}
