<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\RevealsGeneratedPassword;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\User;
use App\Services\AttendanceOverrideService;
use App\Services\SecurityAuditService;
use App\Services\UserPasswordResetService;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Title('Scholars')]
class ScholarshipScholars extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use RevealsGeneratedPassword;
    use WithPagination;

    public string $search = '';

    public int $perPage = 15;

    public bool $showEditModal = false;

    public bool $showAttendanceOverrideModal = false;

    public bool $showResetScholarPasswordModal = false;

    public ?int $pendingResetScholarPasswordId = null;

    public ?int $editingScholarId = null;

    public string $studentId = '';

    public string $firstName = '';

    public string $middleName = '';

    public string $lastName = '';

    public string $email = '';

    public string $yearLevel = '';

    public string $courseProgram = '';

    public string $gender = '';

    public string $faction = '';

    public string $scholarshipValue = '';

    public string $scholarshipType = '';

    public string $dutyType = '';

    public string $contactNo = '';

    public string $address = '';

    public string $church = '';

    public string $fellowship = '';

    public string $caregroup = '';

    public string $gratis = '';

    public string $status = 'active';

    public ?int $overrideStudentId = null;

    public string $overrideLogDate = '';

    public string $overrideTimeIn = '';

    public string $overrideTimeOut = '';

    public string $overrideReason = '';

    public function mount(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openEditModal(int $scholarId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $scholar = $this->studentQuery()->findOrFail($scholarId);

        $this->editingScholarId = $scholar->id;
        $this->studentId = (string) ($scholar->user_code ?? '');
        [$firstName, $middleName, $lastName] = $this->scholarNameParts($scholar);
        $this->firstName = $firstName;
        $this->middleName = $middleName;
        $this->lastName = $lastName;
        $this->email = (string) ($scholar->email ?? '');
        $this->yearLevel = (string) ($scholar->year_level ?? '');
        $this->courseProgram = (string) ($scholar->course_program ?: $scholar->department?->name ?? '');
        $this->gender = (string) ($scholar->gender ?? '');
        $this->faction = (string) ($scholar->faction ?? '');
        $this->scholarshipValue = (string) ($scholar->scholarship_value ?? '');
        $this->scholarshipType = (string) ($scholar->scholarship_type ?? '');
        $this->dutyType = (string) ($scholar->duty_type ?? '');
        $this->contactNo = (string) ($scholar->contact_no ?? '');
        $this->address = (string) ($scholar->address ?? '');
        $this->church = (string) ($scholar->church ?? '');
        $this->fellowship = (string) ($scholar->fellowship ?? '');
        $this->caregroup = (string) ($scholar->caregroup ?? '');
        $this->gratis = (string) ($scholar->gratis ?? '');
        $this->status = (string) ($scholar->status ?? 'active');
        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingScholarId = null;
        $this->studentId = '';
        $this->firstName = '';
        $this->middleName = '';
        $this->lastName = '';
        $this->email = '';
        $this->yearLevel = '';
        $this->courseProgram = '';
        $this->gender = '';
        $this->faction = '';
        $this->scholarshipValue = '';
        $this->scholarshipType = '';
        $this->dutyType = '';
        $this->contactNo = '';
        $this->address = '';
        $this->church = '';
        $this->fellowship = '';
        $this->caregroup = '';
        $this->gratis = '';
        $this->status = 'active';
        $this->resetValidation();
    }

    public function openAttendanceOverrideModal(int $scholarId): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        $scholar = $this->studentQuery()->findOrFail($scholarId);
        $timezone = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $today = now($timezone)->toDateString();

        $this->overrideStudentId = $scholar->id;
        $this->overrideLogDate = $today;
        $this->loadAttendanceOverrideForSelectedDate();
        $this->overrideReason = '';
        $this->showOnlyModal('showAttendanceOverrideModal');
    }

    public function updatedOverrideLogDate(): void
    {
        if ($this->overrideStudentId !== null && $this->overrideLogDate !== '') {
            $this->loadAttendanceOverrideForSelectedDate();
        }
    }

    public function closeAttendanceOverrideModal(): void
    {
        $this->showAttendanceOverrideModal = false;
        $this->overrideStudentId = null;
        $this->overrideLogDate = '';
        $this->overrideTimeIn = '';
        $this->overrideTimeOut = '';
        $this->overrideReason = '';
        $this->resetValidation();
    }

    public function saveAttendanceOverride(AttendanceOverrideService $attendanceOverrideService): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        if ($this->overrideStudentId === null) {
            throw ValidationException::withMessages([
                'overrideStudentId' => 'Select a student before correcting attendance.',
            ]);
        }

        $validated = $this->validate([
            'overrideLogDate' => ['required', 'date_format:Y-m-d'],
            'overrideTimeIn' => ['required', 'date_format:H:i'],
            'overrideTimeOut' => ['nullable', 'date_format:H:i'],
            'overrideReason' => ['required', 'string', 'max:255'],
        ]);

        $student = $this->studentQuery()->findOrFail($this->overrideStudentId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        try {
            $attendanceOverrideService->save($student, $actor, [
                'log_date' => $validated['overrideLogDate'],
                'time_in' => $validated['overrideTimeIn'],
                'time_out' => $validated['overrideTimeOut'] ?? null,
                'reason' => $validated['overrideReason'],
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $property = match ($field) {
                    'time_out' => 'overrideTimeOut',
                    default => 'overrideReason',
                };
                $this->addError($property, (string) ($messages[0] ?? 'Invalid attendance override.'));
            }

            return;
        } catch (RuntimeException $exception) {
            $this->addError('overrideLogDate', $exception->getMessage());

            return;
        }

        $this->closeAttendanceOverrideModal();
        $this->dispatch('toast', message: 'Attendance correction saved.', type: 'success');
    }

    public function confirmResetScholarPassword(int $scholarId): void
    {
        $this->ensureSuperAdminAccess();
        $this->studentQuery()->findOrFail($scholarId);
        $this->pendingResetScholarPasswordId = $scholarId;
        $this->showOnlyModal('showResetScholarPasswordModal');
    }

    public function cancelResetScholarPassword(): void
    {
        $this->showResetScholarPasswordModal = false;
        $this->pendingResetScholarPasswordId = null;
    }

    public function proceedResetScholarPassword(UserPasswordResetService $passwordResetService): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingResetScholarPasswordId === null) {
            $this->cancelResetScholarPassword();

            return;
        }

        $scholar = $this->studentQuery()->findOrFail($this->pendingResetScholarPasswordId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $temporaryPassword = $passwordResetService->reset($scholar, $actor);

        $this->cancelResetScholarPassword();
        $this->revealGeneratedPassword($temporaryPassword);
    }

    public function saveScholar(): void
    {
        $this->ensurePermissionAccess('scholarship.scholars.update');

        if ($this->editingScholarId === null) {
            throw ValidationException::withMessages([
                'editingScholarId' => 'Select a scholar before saving.',
            ]);
        }

        $scholar = $this->studentQuery()->findOrFail($this->editingScholarId);

        $validated = $this->validate([
            'studentId' => [
                filled($scholar->user_code) ? 'required' : 'nullable',
                'string',
                'max:255',
                Rule::unique('users', 'user_code')->ignore($this->editingScholarId),
            ],
            'firstName' => ['required', 'string', 'max:255'],
            'middleName' => ['nullable', 'string', 'max:255'],
            'lastName' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingScholarId),
            ],
            'yearLevel' => ['nullable', 'string', 'max:20'],
            'courseProgram' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'max:50'],
            'faction' => ['nullable', 'string', 'max:100'],
            'scholarshipValue' => ['nullable', 'string', 'max:50'],
            'scholarshipType' => ['nullable', 'string', 'max:100'],
            'dutyType' => ['nullable', 'string', 'max:100'],
            'contactNo' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:2000'],
            'church' => ['nullable', 'string', 'max:100'],
            'fellowship' => ['nullable', 'string', 'max:100'],
            'caregroup' => ['nullable', 'string', 'max:100'],
            'gratis' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $scholar->update([
            'user_code' => $this->nullableInput($validated['studentId']),
            'first_name' => trim($validated['firstName']),
            'middle_name' => $this->nullableInput($validated['middleName']),
            'last_name' => $this->nullableInput($validated['lastName']),
            'email' => $this->nullableInput($validated['email']),
            'year_level' => $this->nullableInput($validated['yearLevel']),
            'course_program' => $this->nullableInput($validated['courseProgram']),
            'gender' => $this->nullableInput($validated['gender']),
            'faction' => $this->nullableInput($validated['faction']),
            'scholarship_value' => $this->nullableInput($validated['scholarshipValue']),
            'scholarship_type' => $this->nullableInput($validated['scholarshipType']),
            'duty_type' => $this->nullableInput($validated['dutyType']),
            'contact_no' => $this->nullableInput($validated['contactNo']),
            'address' => $this->nullableInput($validated['address']),
            'church' => $this->nullableInput($validated['church']),
            'fellowship' => $this->nullableInput($validated['fellowship']),
            'caregroup' => $this->nullableInput($validated['caregroup']),
            'gratis' => $this->nullableInput($validated['gratis']),
            'status' => $validated['status'],
        ]);

        app(SecurityAuditService::class)->record(
            'scholarship',
            'scholar_updated',
            auth()->user(),
            $scholar,
            $scholar->only([
                'user_code',
                'name',
                'email',
                'year_level',
                'course_program',
                'gender',
                'faction',
                'scholarship_value',
                'scholarship_type',
                'duty_type',
                'contact_no',
                'address',
                'church',
                'fellowship',
                'caregroup',
                'gratis',
                'status',
            ]),
        );

        $this->closeEditModal();
        $this->dispatch('toast', message: 'Scholar record updated.', type: 'success');
    }

    public function render(): View
    {
        $this->ensurePermissionAccess('scholarship.scholars.view');

        return view('livewire.scholarship-scholars', [
            'scholars' => $this->studentQuery()
                ->when($this->search !== '', function (Builder $query): void {
                    $query->where(function (Builder $searchQuery): void {
                        $searchQuery
                            ->where('name', 'like', '%'.$this->search.'%')
                            ->orWhere('user_code', 'like', '%'.$this->search.'%')
                            ->orWhere('email', 'like', '%'.$this->search.'%');
                    });
                })
                ->orderBy('name')
                ->paginate($this->perPage),
        ]);
    }

    private function studentQuery(): Builder
    {
        return User::query()
            ->visibleTo(auth()->user())
            ->with('department:id,name')
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'student'));
    }

    private function nullableInput(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function loadAttendanceOverrideForSelectedDate(): void
    {
        $this->overrideTimeIn = '';
        $this->overrideTimeOut = '';

        $academicTermId = AcademicTerm::activeId();

        if ($academicTermId === null || $this->overrideStudentId === null) {
            return;
        }

        $attendanceLog = AttendanceLog::query()
            ->where('user_id', $this->overrideStudentId)
            ->where('academic_term_id', $academicTermId)
            ->whereDate('log_date', $this->overrideLogDate)
            ->first();

        if ($attendanceLog === null) {
            return;
        }

        $timezone = SystemSettings::string('app.display_timezone', 'Asia/Manila');
        $this->overrideTimeIn = $attendanceLog->time_in?->setTimezone($timezone)->format('H:i') ?? '';
        $this->overrideTimeOut = $attendanceLog->time_out?->setTimezone($timezone)->format('H:i') ?? '';
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function scholarNameParts(User $scholar): array
    {
        $firstName = trim((string) ($scholar->first_name ?? ''));
        $middleName = trim((string) ($scholar->middle_name ?? ''));
        $lastName = trim((string) ($scholar->last_name ?? ''));

        if ($firstName !== '' || $middleName !== '' || $lastName !== '') {
            return [$firstName, $middleName, $lastName];
        }

        $parts = preg_split('/\s+/', trim((string) ($scholar->name ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return ['', '', ''];
        }

        if (count($parts) === 1) {
            return [$parts[0], '', ''];
        }

        $firstName = array_shift($parts) ?? '';
        $lastName = array_pop($parts) ?? '';

        return [$firstName, implode(' ', $parts), $lastName];
    }
}
