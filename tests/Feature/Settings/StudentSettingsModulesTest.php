<?php

use App\Models\AuditLog;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('student can access settings hub and sub-pages without nested tabs', function (): void {
    Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
    $student = User::factory()->create();
    $student->assignRole('student');

    $this->actingAs($student);

    $this->get(route('settings.index'))
        ->assertOk()
        ->assertSee('Account')
        ->assertSee('Preferences')
        ->assertSee("What's New");

    $this->get(route('notifications.edit'))->assertOk()->assertSee('Back to Settings')->assertSee('Deadlines & schedules');
    $this->get(route('activity-logs.show'))->assertOk()->assertSee('Back to Settings')->assertSee('My Activity');
    $this->get(route('version-history.show'))->assertOk()->assertSee('Back to Settings')->assertSee('v'.config('app.version'));
});

test('student can save notification preferences', function (): void {
    Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
    $student = User::factory()->create();
    $student->assignRole('student');

    $this->actingAs($student);

    Livewire::test('pages::settings.notifications')
        ->set('deadlines_and_schedules', false)
        ->set('action_required', true)
        ->call('savePreferences')
        ->assertHasNoErrors();

    $student->refresh();

    expect($student->notification_preferences)->toMatchArray([
        'deadlines_and_schedules' => false,
        'application_and_documents' => true,
        'action_required' => true,
        'security_alerts' => true,
    ]);
});

test('my activity logs only shows the authenticated user records', function (): void {
    Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
    $student = User::factory()->create();
    $student->assignRole('student');
    $otherUser = User::factory()->create();

    AuditLog::query()->create([
        'user_id' => $student->id,
        'module' => 'compliance',
        'action' => 'uploaded_grade_slip',
        'created_at' => now(),
    ]);

    AuditLog::query()->create([
        'user_id' => $otherUser->id,
        'module' => 'admin',
        'action' => 'secret_admin_override',
        'created_at' => now(),
    ]);

    $this->actingAs($student);

    $this->get(route('activity-logs.show'))
        ->assertOk()
        ->assertSee('Uploaded Grade Slip')
        ->assertDontSee('Secret Admin Override');
});
