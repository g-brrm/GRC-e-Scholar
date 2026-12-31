<?php

namespace App\Livewire\ReviewQueues;

use App\Models\Caregroup;
use App\Models\CellLeaderRequest;
use App\Models\User;
use App\Services\SecurityAuditService;
use App\Support\UserPasswordGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Title('Cell Leader Requests')]
class CellLeaderRequestsQueue extends Component
{
    use WithPagination;

    public string $statusFilter = 'pending_review';

    public string $search = '';

    public ?int $returningId = null;

    public string $returnRemark = '';

    public ?string $revealedName = null;

    public ?string $revealedEmail = null;

    public ?string $revealedPassword = null;

    public string $flashMessage = '';

    public function mount(): void
    {
        $this->authorizeReviewer();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function approve(int $id): void
    {
        $reviewer = $this->authorizeReviewer();
        $this->flashMessage = '';
        $this->clearRevealedCredentials();

        $result = DB::transaction(function () use ($reviewer, $id): array {
            $record = CellLeaderRequest::query()
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->status !== CellLeaderRequest::STATUS_PENDING_REVIEW) {
                return ['error' => 'This request has already been processed.'];
            }

            $email = Str::lower(trim($record->email));

            if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return ['error' => "Cannot approve: an account already exists for {$email}."];
            }

            $role = Role::query()
                ->where('name', 'cell_group_leader')
                ->where('guard_name', 'web')
                ->firstOrFail();

            $temporaryPassword = UserPasswordGenerator::generateForEmailOnlyRole($record->last_name);

            $user = User::query()->create([
                'first_name' => $record->first_name,
                'middle_name' => $record->middle_name,
                'last_name' => $record->last_name,
                'name' => $record->full_name,
                'email' => $email,
                'contact_no' => $record->contact_no,
                'church' => $record->church,
                'status' => 'active',
                'password' => Hash::make($temporaryPassword),
            ]);

            $user->forceFill([
                'password_decision_required' => true,
                'onboarding_completed_at' => null,
            ])->save();

            $user->syncRoles([$role]);

            // Attach to an existing caregroup under the submitting pastor if names match.
            if (filled($record->caregroup_name)) {
                $caregroup = Caregroup::query()
                    ->whereRaw('LOWER(name) = ?', [Str::lower(trim((string) $record->caregroup_name))])
                    ->whereHas('fellowshipSchedule.pastors', fn ($q) => $q->where('users.id', $record->submitted_by))
                    ->first();

                if ($caregroup !== null) {
                    $caregroup->leaders()->syncWithoutDetaching([$user->id]);
                }
            }

            $record->update([
                'status' => CellLeaderRequest::STATUS_APPROVED,
                'review_remark' => null,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'created_user_id' => $user->id,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'cell_leader_requests',
                'cell_leader_request_approved',
                $reviewer,
                $record,
                [
                    'created_user_id' => $user->id,
                    'email' => $email,
                    'church' => $record->church,
                ],
            );

            return [
                'name' => $user->name,
                'email' => $email,
                'password' => $temporaryPassword,
            ];
        });

        if (isset($result['error'])) {
            $this->addError('review', $result['error']);

            return;
        }

        $this->revealedName = $result['name'];
        $this->revealedEmail = $result['email'];
        $this->revealedPassword = $result['password'];
        $this->flashMessage = "Approved {$result['name']} and created their Cell Group Leader account.";
    }

    public function startReturn(int $id): void
    {
        $this->authorizeReviewer();
        $this->returningId = $id;
        $this->returnRemark = '';
        $this->resetErrorBag('returnRemark');
    }

    public function closeReturn(): void
    {
        $this->returningId = null;
        $this->returnRemark = '';
        $this->resetErrorBag('returnRemark');
    }

    public function confirmReturn(): void
    {
        $reviewer = $this->authorizeReviewer();
        $this->flashMessage = '';

        if ($this->returningId === null) {
            return;
        }

        $validated = $this->validate([
            'returnRemark' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'returnRemark.required' => 'Please tell the pastor what needs to be fixed.',
        ]);

        $error = DB::transaction(function () use ($reviewer, $validated): ?string {
            $record = CellLeaderRequest::query()
                ->whereKey($this->returningId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($record->status !== CellLeaderRequest::STATUS_PENDING_REVIEW) {
                return 'This request is no longer waiting for review.';
            }

            $remark = trim($validated['returnRemark']);

            $record->update([
                'status' => CellLeaderRequest::STATUS_RETURNED,
                'review_remark' => $remark,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'cell_leader_requests',
                'cell_leader_request_returned',
                $reviewer,
                $record,
                ['email' => $record->email, 'remark' => $remark],
            );

            return null;
        });

        if ($error !== null) {
            $this->addError('review', $error);
            $this->closeReturn();

            return;
        }

        $this->closeReturn();
        $this->flashMessage = 'Request returned to the pastor with your remark.';
    }

    public function clearRevealedCredentials(): void
    {
        $this->revealedName = null;
        $this->revealedEmail = null;
        $this->revealedPassword = null;
    }

    public function render(): View
    {
        $this->authorizeReviewer();

        $pendingCount = CellLeaderRequest::query()
            ->where('status', CellLeaderRequest::STATUS_PENDING_REVIEW)
            ->count();

        $searchTerm = trim($this->search);

        $requests = CellLeaderRequest::query()
            ->with(['submitter:id,name,church', 'reviewer:id,name'])
            ->when(
                $this->statusFilter !== 'all',
                fn ($q) => $q->where('status', $this->statusFilter),
            )
            ->when($searchTerm !== '', function ($q) use ($searchTerm): void {
                $like = '%'.$searchTerm.'%';
                $q->where(function ($nested) use ($like): void {
                    $nested->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('church', 'like', $like);
                });
            })
            ->latest('created_at')
            ->paginate(15);

        return view('livewire.review-queues.cell-leader-requests-queue', [
            'pendingCount' => $pendingCount,
            'requests' => $requests,
        ]);
    }

    private function authorizeReviewer(): User
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user?->hasEffectivePermission('users.cell_group_leaders.manage'), 403);

        return $user;
    }
}
