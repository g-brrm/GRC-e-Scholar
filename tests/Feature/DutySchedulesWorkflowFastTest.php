<?php

use App\Livewire\DutySchedules;
use App\Livewire\ReviewQueues\AdvanceDutyQueue;
use App\Models\AcademicTerm;
use App\Models\GratisHour;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function dutyFastUser(string $role, ?string $position = null): User
{
    $tag = uniqid();
    $user = User::factory()->create([
        'email' => "{$role}-{$tag}@grc-attendance.local",
        'user_code' => strtoupper(substr($role, 0, 3)).'-'.strtoupper(substr($tag, -5)),
        'scholarship_position' => $position,
        'status' => 'active',
    ]);
    $user->syncRoles([$role]);

    return $user->fresh();
}

test('duty schedules supports approveAllReady and advance duty reject with reason + notification', function (): void {
    Notification::fake();
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = dutyFastUser('admin', 'assistant');
    $student = dutyFastUser('student');
    $student->academicTerms()->syncWithoutDetaching([$term->id]);

    $adv = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_date' => now()->toDateString(),
        'duty_type' => 'advance_duty',
        'hours' => 4,
    ]);

    $reg = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_date' => now()->toDateString(),
        'duty_type' => 'regular_duty',
        'hours' => 2,
    ]);

    // Reject advance duty requires reason and notifies student
    Livewire::actingAs($assistant)
        ->test(DutySchedules::class)
        ->call('confirmRejectAdvanceDuty', $adv->id)
        ->set('rejectAdvanceReason', '')
        ->call('proceedPendingDutyAction')
        ->assertHasErrors('rejectAdvanceReason');

    Livewire::actingAs($assistant)
        ->test(DutySchedules::class)
        ->call('confirmRejectAdvanceDuty', $adv->id)
        ->set('rejectAdvanceReason', 'Schedule conflict — coordinate with the Scholarship Office.')
        ->call('proceedPendingDutyAction')
        ->assertHasNoErrors();

    expect(GratisHour::query()->whereKey($adv->id)->exists())->toBeFalse();
    Notification::assertSentTo($student, StudentPortalNotification::class);

    // Approve All Ready verifies remaining regular gratis hour
    Livewire::actingAs($assistant)
        ->test(DutySchedules::class)
        ->call('prepareApproveAllReady')
        ->assertSet('showApproveAllReadyModal', true)
        ->assertSet('approveAllReadyCount', 1)
        ->call('approveAllReady')
        ->assertHasNoErrors();

    expect($reg->fresh()->verified_at)->not->toBeNull();
});

test('advance duty queue reject deletes unverified entry, audits, and notifies student', function (): void {
    Notification::fake();
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = dutyFastUser('admin', 'assistant');
    $student = dutyFastUser('student');

    $adv = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_date' => now()->toDateString(),
        'duty_type' => 'advance_duty',
        'hours' => 3,
    ]);

    Livewire::actingAs($assistant)
        ->test(AdvanceDutyQueue::class)
        ->call('openReview', $adv->id)
        ->set('rejectionReason', 'Duplicate or unverified shift entry.')
        ->call('reject')
        ->assertHasNoErrors();

    expect(GratisHour::query()->whereKey($adv->id)->exists())->toBeFalse();
    Notification::assertSentTo($student, StudentPortalNotification::class);
    $this->assertDatabaseHas('audit_logs', [
        'module' => 'scholarship',
        'action' => 'advance_duty_rejected',
        'user_id' => $assistant->id,
    ]);
});
