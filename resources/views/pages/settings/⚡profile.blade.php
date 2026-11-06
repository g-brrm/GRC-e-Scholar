<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules;
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public $avatarFile = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email ?? '';
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    public function updateAvatar(): void
    {
        $this->validate([
            'avatarFile' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = Auth::user();
        $oldAvatar = $user->avatar;
        $path = $this->avatarFile->store('avatars', 'public');

        $user->forceFill(['avatar' => $path])->save();

        if ($oldAvatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        $this->reset('avatarFile');
        Flux::toast(variant: 'success', text: __('Profile picture updated.'));
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->forceFill(['avatar' => null])->save();
        }

        Flux::toast(variant: 'success', text: __('Profile picture removed.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Flux::toast(text: __('A new verification link has been sent to your email address.'));
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }

    #[Computed]
    public function avatarUrl(): ?string
    {
        return Auth::user()->avatarUrl();
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <div class="settings-surface my-6 flex flex-col gap-5 p-5 sm:p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                <div class="flex items-center gap-4">
                    @if ($avatarFile)
                        <flux:avatar :src="$avatarFile->temporaryUrl()" :name="$name" :initials="auth()->user()->initials()" size="lg" class="size-12 shrink-0 overflow-hidden" />
                    @else
                        <flux:avatar :src="$this->avatarUrl" :name="$name" :initials="auth()->user()->initials()" size="lg" class="size-12 shrink-0 overflow-hidden" />
                    @endif

                    <div>
                        <flux:heading size="sm">{{ __('Profile picture') }}</flux:heading>
                        <flux:text class="mt-1 text-sm">{{ __('JPG, PNG, or WebP up to 2 MB.') }}</flux:text>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:ms-auto">
                    <label for="profile-avatar-upload" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg bg-zinc-800/5 px-4 text-sm font-medium text-zinc-800 transition hover:bg-zinc-800/10 dark:bg-white/10 dark:text-white dark:hover:bg-white/20">
                        {{ __('Choose image') }}
                    </label>
                    <input wire:model="avatarFile" id="profile-avatar-upload" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" />

                    <flux:text wire:loading wire:target="avatarFile" class="text-sm">{{ __('Preparing image…') }}</flux:text>

                    @if (auth()->user()->avatar)
                        <flux:button type="button" variant="ghost" wire:click="removeAvatar">{{ __('Remove') }}</flux:button>
                    @endif

                    @if ($avatarFile)
                        <flux:button type="button" variant="primary" wire:click="updateAvatar" wire:loading.attr="disabled" wire:target="updateAvatar">
                            {{ __('Save picture') }}
                        </flux:button>
                    @endif
                </div>
            </div>

            @error('avatarFile')
                <flux:text class="text-sm !text-red-600 dark:!text-red-400">{{ $message }}</flux:text>
            @enderror
        </div>

        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>

                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit" icon="check" data-test="update-profile-button">
                    {{ __('Save') }}
                </flux:button>
            </div>
        </form>

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>
</section>
