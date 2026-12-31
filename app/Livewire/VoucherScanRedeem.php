<?php

namespace App\Livewire;

use App\Models\ScholarshipVoucherIssue;
use App\Models\User;
use App\Services\ScholarshipVoucherService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Scan & Redeem Vouchers')]
class VoucherScanRedeem extends Component
{
    public string $searchInput = '';

    /** @var array<int, array{id: int, student_name: string, user_code: string, term: string, reference: string, status: string, issue_number: int, expires_at: ?string}> */
    public array $matches = [];

    /** @var array{id: int, student_name: string, user_code: string, term: string, reference: string, status: string, issue_number: int, expires_at: ?string, redeemed_at: ?string}|array{} */
    public array $selectedVoucher = [];

    public ?int $selectedIssueId = null;

    public bool $showRedeemModal = false;

    public string $feedback = '';

    public string $feedbackType = 'info';

    public function mount(): void
    {
        $this->authorizeVoucherStaff();
    }

    public function lookupVoucher(?string $input = null): void
    {
        $this->authorizeVoucherStaff();
        $query = trim($input ?? $this->searchInput);
        $this->searchInput = $query;
        $this->selectedIssueId = null;
        $this->selectedVoucher = [];
        $this->showRedeemModal = false;

        if ($query === '') {
            $this->matches = [];
            $this->setFeedback('Enter a voucher code, reference, student name, or user code.', 'warning');

            return;
        }

        $issues = app(ScholarshipVoucherService::class)
            ->searchQuery($query)
            ->limit(30)
            ->get();
        $this->matches = $issues
            ->map(fn (ScholarshipVoucherIssue $issue): array => $this->presentIssue($issue))
            ->values()
            ->all();

        if ($this->matches === []) {
            $this->setFeedback('No voucher matched that code or search.', 'warning');

            return;
        }

        $this->setFeedback(count($this->matches).' voucher match(es) found.', 'success');

        if (count($this->matches) === 1) {
            $this->selectVoucher($this->matches[0]['id']);
        }
    }

    public function scanVoucher(string $payload): void
    {
        $this->lookupVoucher($payload);
    }

    public function selectVoucher(int $issueId): void
    {
        $this->authorizeVoucherStaff();
        $issue = ScholarshipVoucherIssue::query()
            ->with(['renewalRequest.user:id,name,user_code', 'renewalRequest.academicTerm'])
            ->findOrFail($issueId);
        $this->selectedIssueId = $issue->id;
        $this->selectedVoucher = $this->presentIssue($issue);
        $this->matches = array_map(
            fn (array $match): array => (int) $match['id'] === (int) $issue->id ? $this->selectedVoucher : $match,
            $this->matches,
        );
        $this->showRedeemModal = false;
        $this->setFeedbackForStatus($this->selectedVoucher['status']);
    }

    public function prepareRedemption(): void
    {
        $this->authorizeVoucherStaff();
        $issue = $this->selectedIssueForAction();
        $this->selectedVoucher = $this->presentIssue($issue);

        if ($this->selectedVoucher['status'] !== 'issued') {
            $this->showRedeemModal = false;
            $this->setFeedbackForStatus($this->selectedVoucher['status']);

            return;
        }

        $this->resetValidation();
        $this->showRedeemModal = true;
    }

    public function cancelRedemption(): void
    {
        $this->showRedeemModal = false;
        $this->resetValidation();
    }

    public function confirmRedemption(): void
    {
        $this->authorizeVoucherStaff();
        $issue = $this->selectedIssueForAction();

        try {
            $updated = app(ScholarshipVoucherService::class)->redeemIssue($issue->id, auth()->user());
            $this->selectVoucher($updated->id);
            $this->showRedeemModal = false;
            $this->setFeedback('Voucher redeemed.', 'success');
        } catch (ValidationException $exception) {
            $this->showRedeemModal = false;
            $this->selectVoucher($issue->id);
            $message = (string) (collect($exception->errors())->flatten()->first() ?? 'The voucher could not be redeemed.');
            $this->setFeedback($message, 'danger');
        }
    }

    public function render(): View
    {
        $this->authorizeVoucherStaff();

        return view('livewire.voucher-scan-redeem');
    }

    /** @return array{id: int, student_name: string, user_code: string, term: string, reference: string, status: string, issue_number: int, expires_at: ?string, redeemed_at: ?string} */
    private function presentIssue(ScholarshipVoucherIssue $issue): array
    {
        $issue->loadMissing(['renewalRequest.user:id,name,user_code', 'renewalRequest.academicTerm']);

        return [
            'id' => (int) $issue->id,
            'student_name' => (string) ($issue->renewalRequest?->user?->name ?? 'Unknown scholar'),
            'user_code' => (string) ($issue->renewalRequest?->user?->user_code ?? '—'),
            'term' => (string) ($issue->renewalRequest?->academicTerm?->label ?? '—'),
            'reference' => $issue->code_reference,
            'status' => $issue->effectiveStatus(),
            'issue_number' => (int) $issue->issue_number,
            'expires_at' => $issue->expires_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A'),
            'redeemed_at' => $issue->redeemed_at?->setTimezone('Asia/Manila')->format('M d, Y h:i A'),
        ];
    }

    private function selectedIssueForAction(): ScholarshipVoucherIssue
    {
        abort_if($this->selectedIssueId === null, 404);

        return ScholarshipVoucherIssue::query()->findOrFail($this->selectedIssueId);
    }

    private function authorizeVoucherStaff(): void
    {
        $actor = auth()->user();
        abort_unless(
            $actor instanceof User
                && $actor->canOverrideScholarshipDecisions()
                && $actor->hasEffectivePermission('vouchers.manage'),
            403,
        );
    }

    private function setFeedbackForStatus(string $status): void
    {
        [$message, $type] = match ($status) {
            'issued' => ['Voucher is issued and ready for redemption.', 'success'],
            'redeemed' => ['This voucher has already been redeemed.', 'warning'],
            'void' => ['This voucher has been voided and cannot be redeemed.', 'danger'],
            'expired' => ['This voucher has expired and cannot be redeemed.', 'danger'],
            default => ['The voucher status is unavailable.', 'warning'],
        };

        $this->setFeedback($message, $type);
    }

    private function setFeedback(string $message, string $type): void
    {
        $this->feedback = $message;
        $this->feedbackType = $type;
    }
}
