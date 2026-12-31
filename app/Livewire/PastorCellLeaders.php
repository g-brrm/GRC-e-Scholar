<?php

namespace App\Livewire;

use App\Models\CellLeaderRequest;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

#[Title('My Cell Leaders')]
class PastorCellLeaders extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $mode = 'manual';

    public bool $showSubmitModal = false;

    public int $expandedIndex = 0;

    public string $statusFilter = 'all';

    /**
     * @var array<int, array{first_name: string, middle_name: string, last_name: string, email: string, contact_no: string, caregroup_name: string}>
     */
    public array $rows = [];

    public mixed $importFile = null;

    public ?int $editingId = null;

    public string $editFirstName = '';

    public string $editMiddleName = '';

    public string $editLastName = '';

    public string $editEmail = '';

    public string $editContactNo = '';

    public string $editCaregroupName = '';

    public string $flashMessage = '';

    public function mount(): void
    {
        $this->authorizeSubmitter();
        $this->resetDraftRows();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function setMode(string $mode): void
    {
        $this->mode = in_array($mode, ['manual', 'upload'], true) ? $mode : 'manual';
        $this->resetErrorBag('importFile');
    }

    public function openSubmitModal(string $mode = 'manual'): void
    {
        $this->authorizeSubmitter();
        $this->mode = in_array($mode, ['manual', 'upload'], true) ? $mode : 'manual';
        $this->expandedIndex = max(0, count($this->rows) - 1);
        $this->showSubmitModal = true;
        $this->resetErrorBag();
    }

    public function closeSubmitModal(): void
    {
        $this->showSubmitModal = false;
        $this->resetErrorBag();
    }

    public function addRow(): void
    {
        if (count($this->rows) >= 50) {
            $this->addError('rows', 'You can submit up to 50 cell leaders at a time.');

            return;
        }

        $this->rows[] = $this->emptyRow();
        $this->expandedIndex = count($this->rows) - 1;
    }

    public function expandRow(int $index): void
    {
        if (isset($this->rows[$index])) {
            $this->expandedIndex = $index;
        }
    }

    public function removeRow(int $index): void
    {
        if (count($this->rows) <= 1) {
            $this->resetDraftRows();

            return;
        }

        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
        $this->expandedIndex = min($this->expandedIndex, max(0, count($this->rows) - 1));
    }

    public function loadImportFile(): void
    {
        $this->authorizeSubmitter();
        $this->flashMessage = '';

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:2048'],
        ]);

        try {
            $sheets = Excel::toArray(new class {}, $this->importFile->getRealPath());
        } catch (Throwable) {
            $this->addError('importFile', 'Could not read that file. Please use the CSV template or a standard .xlsx file.');

            return;
        }

        $sheet = $sheets[0] ?? [];

        if (count($sheet) < 2) {
            $this->addError('importFile', 'The file appears empty. Add at least one row below the header.');

            return;
        }

        $headers = array_map(
            fn (mixed $value): string => Str::snake(trim((string) $value)),
            $sheet[0],
        );

        foreach (['first_name', 'last_name', 'email'] as $requiredHeader) {
            if (! in_array($requiredHeader, $headers, true)) {
                $this->addError('importFile', "Missing required column: {$requiredHeader}. Download the template to match the exact format.");

                return;
            }
        }

        $parsed = [];

        foreach (array_slice($sheet, 1, 50) as $line) {
            $assoc = [];
            foreach ($headers as $idx => $key) {
                if ($key !== '') {
                    $assoc[$key] = trim((string) ($line[$idx] ?? ''));
                }
            }

            if (($assoc['first_name'] ?? '') === '' && ($assoc['last_name'] ?? '') === '' && ($assoc['email'] ?? '') === '') {
                continue;
            }

            $parsed[] = [
                'first_name' => $assoc['first_name'] ?? '',
                'middle_name' => $assoc['middle_name'] ?? '',
                'last_name' => $assoc['last_name'] ?? '',
                'email' => Str::lower($assoc['email'] ?? ''),
                'contact_no' => $assoc['contact_no'] ?? '',
                'caregroup_name' => $assoc['caregroup_name'] ?? '',
            ];
        }

        if ($parsed === []) {
            $this->addError('importFile', 'No leader rows were found in the uploaded file.');

            return;
        }

        $this->rows = $parsed;
        $this->importFile = null;
        $this->mode = 'manual';
        $this->flashMessage = count($parsed).' row(s) loaded. Review them below, then click Submit for Approval.';
    }

    public function downloadTemplate(): StreamedResponse
    {
        $this->authorizeSubmitter();

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['first_name', 'middle_name', 'last_name', 'email', 'contact_no', 'caregroup_name']);
            fputcsv($handle, ['Juan', 'P.', 'Dela Cruz', 'juan.delacruz@example.com', '09171234567', 'Youth Cell A']);
            fclose($handle);
        }, 'cell-leaders-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function submitList(): void
    {
        $user = $this->authorizeSubmitter();
        $this->flashMessage = '';

        $validated = $this->validate([
            'rows' => ['required', 'array', 'min:1', 'max:50'],
            'rows.*.first_name' => ['required', 'string', 'max:100'],
            'rows.*.middle_name' => ['nullable', 'string', 'max:100'],
            'rows.*.last_name' => ['required', 'string', 'max:100'],
            'rows.*.email' => ['required', 'email', 'max:255'],
            'rows.*.contact_no' => ['nullable', 'string', 'max:50'],
            'rows.*.caregroup_name' => ['nullable', 'string', 'max:150'],
        ], [
            'rows.*.first_name.required' => 'First name is required.',
            'rows.*.last_name.required' => 'Last name is required.',
            'rows.*.email.required' => 'Email address is required.',
            'rows.*.email.email' => 'Enter a valid email address.',
        ]);

        $normalizedEmails = [];

        foreach ($validated['rows'] as $index => $row) {
            $email = Str::lower(trim($row['email']));

            if (in_array($email, $normalizedEmails, true)) {
                throw ValidationException::withMessages([
                    "rows.{$index}.email" => 'This email is listed more than once in your submission.',
                ]);
            }

            $normalizedEmails[] = $email;
        }

        $existingUserEmails = User::query()
            ->whereIn(DB::raw('LOWER(email)'), $normalizedEmails)
            ->pluck('email')
            ->map(fn (string $email): string => Str::lower($email))
            ->all();

        $pendingEmails = CellLeaderRequest::query()
            ->where('status', CellLeaderRequest::STATUS_PENDING_REVIEW)
            ->whereIn(DB::raw('LOWER(email)'), $normalizedEmails)
            ->pluck('email')
            ->map(fn (string $email): string => Str::lower($email))
            ->all();

        $errors = [];

        foreach ($normalizedEmails as $index => $email) {
            if (in_array($email, $existingUserEmails, true)) {
                $errors["rows.{$index}.email"] = 'An account with this email already exists.';
            } elseif (in_array($email, $pendingEmails, true)) {
                $errors["rows.{$index}.email"] = 'This email is already waiting for approval.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $createdCount = 0;

        DB::transaction(function () use ($user, $validated, &$createdCount): void {
            foreach ($validated['rows'] as $row) {
                $request = CellLeaderRequest::query()->create([
                    'submitted_by' => $user->id,
                    'church' => filled($user->church) ? (string) $user->church : null,
                    'first_name' => trim($row['first_name']),
                    'middle_name' => filled($row['middle_name'] ?? null) ? trim((string) $row['middle_name']) : null,
                    'last_name' => trim($row['last_name']),
                    'email' => Str::lower(trim($row['email'])),
                    'contact_no' => filled($row['contact_no'] ?? null) ? trim((string) $row['contact_no']) : null,
                    'caregroup_name' => filled($row['caregroup_name'] ?? null) ? trim((string) $row['caregroup_name']) : null,
                    'status' => CellLeaderRequest::STATUS_PENDING_REVIEW,
                ]);

                app(SecurityAuditService::class)->record(
                    'cell_leader_requests',
                    'cell_leader_request_submitted',
                    $user,
                    $request,
                    ['email' => $request->email, 'church' => $request->church],
                );

                $createdCount++;
            }
        });

        $this->resetDraftRows();
        $this->resetPage();
        $this->showSubmitModal = false;
        $this->flashMessage = "Submitted {$createdCount} cell leader(s) for Scholarship Office review.";
    }

    public function startEdit(int $id): void
    {
        $user = $this->authorizeSubmitter();

        $record = CellLeaderRequest::query()
            ->where('id', $id)
            ->where('submitted_by', $user->id)
            ->where('status', CellLeaderRequest::STATUS_RETURNED)
            ->firstOrFail();

        $this->editingId = $record->id;
        $this->editFirstName = $record->first_name;
        $this->editMiddleName = (string) ($record->middle_name ?? '');
        $this->editLastName = $record->last_name;
        $this->editEmail = $record->email;
        $this->editContactNo = (string) ($record->contact_no ?? '');
        $this->editCaregroupName = (string) ($record->caregroup_name ?? '');
        $this->resetErrorBag();
    }

    public function closeEdit(): void
    {
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function resubmit(): void
    {
        $user = $this->authorizeSubmitter();

        if ($this->editingId === null) {
            return;
        }

        $validated = $this->validate([
            'editFirstName' => ['required', 'string', 'max:100'],
            'editMiddleName' => ['nullable', 'string', 'max:100'],
            'editLastName' => ['required', 'string', 'max:100'],
            'editEmail' => ['required', 'email', 'max:255'],
            'editContactNo' => ['nullable', 'string', 'max:50'],
            'editCaregroupName' => ['nullable', 'string', 'max:150'],
        ]);

        $email = Str::lower(trim($validated['editEmail']));

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->addError('editEmail', 'An account with this email already exists.');

            return;
        }

        if (
            CellLeaderRequest::query()
                ->where('status', CellLeaderRequest::STATUS_PENDING_REVIEW)
                ->where('id', '!=', $this->editingId)
                ->whereRaw('LOWER(email) = ?', [$email])
                ->exists()
        ) {
            $this->addError('editEmail', 'This email is already waiting for approval.');

            return;
        }

        DB::transaction(function () use ($user, $validated, $email): void {
            $record = CellLeaderRequest::query()
                ->where('id', $this->editingId)
                ->where('submitted_by', $user->id)
                ->where('status', CellLeaderRequest::STATUS_RETURNED)
                ->lockForUpdate()
                ->firstOrFail();

            $record->update([
                'first_name' => trim($validated['editFirstName']),
                'middle_name' => filled($validated['editMiddleName']) ? trim($validated['editMiddleName']) : null,
                'last_name' => trim($validated['editLastName']),
                'email' => $email,
                'contact_no' => filled($validated['editContactNo']) ? trim($validated['editContactNo']) : null,
                'caregroup_name' => filled($validated['editCaregroupName']) ? trim($validated['editCaregroupName']) : null,
                'status' => CellLeaderRequest::STATUS_PENDING_REVIEW,
                'review_remark' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            app(SecurityAuditService::class)->record(
                'cell_leader_requests',
                'cell_leader_request_resubmitted',
                $user,
                $record,
                ['email' => $record->email],
            );
        });

        $this->editingId = null;
        $this->flashMessage = 'Updated and resubmitted for review.';
    }

    public function cancelRequest(int $id): void
    {
        $user = $this->authorizeSubmitter();

        DB::transaction(function () use ($user, $id): void {
            $record = CellLeaderRequest::query()
                ->where('id', $id)
                ->where('submitted_by', $user->id)
                ->where('status', CellLeaderRequest::STATUS_PENDING_REVIEW)
                ->lockForUpdate()
                ->firstOrFail();

            $record->update([
                'status' => CellLeaderRequest::STATUS_CANCELLED,
            ]);

            app(SecurityAuditService::class)->record(
                'cell_leader_requests',
                'cell_leader_request_cancelled',
                $user,
                $record,
                ['email' => $record->email],
            );
        });

        $this->flashMessage = 'Submission cancelled.';
    }

    public function render(): View
    {
        $user = $this->authorizeSubmitter();

        $baseQuery = CellLeaderRequest::query()->where('submitted_by', $user->id);

        $approvedCount = (clone $baseQuery)->where('status', CellLeaderRequest::STATUS_APPROVED)->count();
        $pendingCount = (clone $baseQuery)->where('status', CellLeaderRequest::STATUS_PENDING_REVIEW)->count();
        $returnedCount = (clone $baseQuery)->where('status', CellLeaderRequest::STATUS_RETURNED)->count();

        $requests = (clone $baseQuery)
            ->when(
                $this->statusFilter !== 'all',
                fn ($q) => $q->where('status', $this->statusFilter),
            )
            ->latest('created_at')
            ->paginate(15);

        return view('livewire.pastor-cell-leaders', [
            'churchLabel' => filled($user->church) ? (string) $user->church : 'Partner Church',
            'approvedCount' => $approvedCount,
            'pendingCount' => $pendingCount,
            'returnedCount' => $returnedCount,
            'requests' => $requests,
        ]);
    }

    private function authorizeSubmitter(): User
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user?->hasEffectivePermission('cell_leader_requests.submit'), 403);

        return $user;
    }

    private function resetDraftRows(): void
    {
        $this->rows = [$this->emptyRow()];
        $this->expandedIndex = 0;
    }

    /**
     * @return array{first_name: string, middle_name: string, last_name: string, email: string, contact_no: string, caregroup_name: string}
     */
    private function emptyRow(): array
    {
        return [
            'first_name' => '',
            'middle_name' => '',
            'last_name' => '',
            'email' => '',
            'contact_no' => '',
            'caregroup_name' => '',
        ];
    }
}
