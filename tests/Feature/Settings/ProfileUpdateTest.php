<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can update their profile picture', function (): void {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.profile')
        ->set('avatarFile', UploadedFile::fake()->image('profile.jpg'))
        ->call('updateAvatar')
        ->assertHasNoErrors();

    $path = $user->refresh()->avatar;

    expect($path)->toStartWith('avatars/');
    Storage::disk('public')->assertExists($path);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});

test('student cannot change their name or see delete account in profile settings', function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
    $student = User::factory()->create(['name' => 'Official Student Name']);
    $student->assignRole('student');

    $this->actingAs($student);

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Your official name is managed by the Scholarship Office.')
        ->assertDontSee('data-test="delete-user-button"', false);

    Livewire::test('pages::settings.profile')
        ->set('name', 'Tampered Name')
        ->set('email', 'updated-student@example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $student->refresh();

    expect($student->name)->toEqual('Official Student Name');
    expect($student->email)->toEqual('updated-student@example.com');
});

test('student cannot delete their own account even via direct Livewire call', function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
    $student = User::factory()->create();
    $student->assignRole('student');

    $this->actingAs($student);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertForbidden();

    expect($student->fresh())->not->toBeNull();
});
