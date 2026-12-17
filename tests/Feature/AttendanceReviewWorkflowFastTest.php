<?php

use App\Livewire\AttendanceReviewTable;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function attendanceFastUser(string $role, ?string $position = null): User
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

test('attendance review table supports approveAllReady, flag with reason, and student notifications', function (): void {
    Notification::fake();
    $this->seed(RolesAndPermissionsSeeder::class);

    $term = AcademicTerm::factory()->create(['is_active' => true]);
    $assistant = attendanceFastUser('admin', 'assistant');
    $studentA = attendanceFastUser('student');
    $studentB = attendanceFastUser('student');

    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Friday Fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);

    $fel = FellowshipAttendance::query()->create([
        'user_id' => $studentA->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
    ]);

    $cg = CaregroupAttendance::query()->create([
        'user_id' => $studentB->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDay()->toDateString(),
        'attended' => true,
    ]);

    // Flag caregroup record with reason + notification
    Livewire::actingAs($assistant)
        ->test(AttendanceReviewTable::class)
        ->call('confirmRejectRecord', 'caregroup', $cg->id)
        ->set('rejectReason', 'Student was not present for the full session.')
        ->call('proceedRejectRecord')
        ->assertHasNoErrors();

    expect($cg->fresh()->attended)->toBeFalse()
        ->and($cg->fresh()->verified_at)->not->toBeNull();
    Notification::assertSentTo($studentB, StudentPortalNotification::class);

    // Approve All Ready verifies remaining fellowship record
    Livewire::actingAs($assistant)
        ->test(AttendanceReviewTable::class)
        ->call('prepareApproveAllReady')
        ->assertSet('showApproveAllReadyModal', true)
        ->assertSet('approveAllReadyCount', 1)
        ->call('approveAllReady')
        ->assertHasNoErrors();

    expect($fel->fresh()->verified_at)->not->toBeNull();
    Notification::assertSentTo($studentA, StudentPortalNotification::class);
});
