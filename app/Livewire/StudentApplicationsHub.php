<?php

namespace App\Livewire;

use App\Livewire\Concerns\AuthorizesStudentAccess;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Applications')]
class StudentApplicationsHub extends Component
{
    use AuthorizesStudentAccess;

    #[Url(as: 'tab', history: true)]
    public string $tab = 'updating';

    /** @var array<int, string> */
    private const VALID_TABS = ['updating', 'renewal'];

    public function mount(): void
    {
        $this->authorizeStudentAccess();

        if (! in_array($this->tab, self::VALID_TABS, true)) {
            $this->tab = 'updating';
        }
    }

    public function selectTab(string $tab): void
    {
        if (in_array($tab, self::VALID_TABS, true)) {
            $this->tab = $tab;
        }
    }

    public function render()
    {
        $renewalProgress = null;
        $termId = AcademicTerm::activeId();

        if ($termId !== null) {
            $request = RenewalRequest::query()
                ->with(['renewalDocuments', 'scholarshipVoucher'])
                ->where('user_id', auth()->id())
                ->where('academic_term_id', $termId)
                ->latest('id')
                ->first();

            if ($request !== null) {
                $documents = $request->renewalDocuments->keyBy('type');
                $voucherExists = $request->scholarshipVoucher !== null;
                $requestSubmitted = $request->submitted_at !== null
                    || in_array($request->status, ['submitted', 'pending_review', 'approved', 'rejected'], true);
                $documentsVerified = collect(['old_cor', 'gradeslip'])
                    ->every(fn (string $type): bool => $documents->get($type)?->status === 'verified');

                $renewalProgress = [
                    'submitted' => $requestSubmitted,
                    'documents_verified' => $documentsVerified,
                    'approved' => $request->status === 'approved',
                    'voucher_issued' => $voucherExists,
                ];
            }
        }

        return view('livewire.student-applications-hub', compact('renewalProgress'));
    }
}
