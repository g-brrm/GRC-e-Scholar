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

        if ($user->hasRole('student')) {
            $validated = $this->validate([
                'email' => $this->emailRules($user->id),
            ]);

            $this->name = $user->name;
            $user->fill(['email' => $validated['email']]);
        } else {
            $validated = $this->validate($this->profileRules($user->id));
            $user->fill($validated);
        }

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
    public function isStudent(): bool
    {
        return (bool) Auth::user()?->hasRole('student');
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        if ($this->isStudent) {
            return false;
        }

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

    <x-pages::settings.layout
        :heading="__('Profile')"
        :subheading="$this->isStudent ? __('Update your profile picture and email address') : __('Update your name and email address')"
    >
        <div class="space-y-4">
            <section class="admin-card p-4 sm:p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-3">
                        @if ($avatarFile)
                            <flux:avatar :src="$avatarFile->temporaryUrl()" :name="$name" :initials="auth()->user()->initials()" size="lg" class="size-12 shrink-0 overflow-hidden" />
                        @else
                            <flux:avatar :src="$this->avatarUrl" :name="$name" :initials="auth()->user()->initials()" size="lg" class="size-12 shrink-0 overflow-hidden" />
                        @endif

                        <div>
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Profile picture') }}</h3>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('JPG, PNG, or WebP up to 2 MB.') }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 sm:ms-auto">
                        <label for="profile-avatar-upload" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 text-xs font-semibold text-zinc-800 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700">
                            {{ __('Choose image') }}
                        </label>
                        <input wire:model="avatarFile" id="profile-avatar-upload" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" />

                        <flux:text wire:loading wire:target="avatarFile" class="text-xs">{{ __('Preparing image…') }}</flux:text>

                        @if (auth()->user()->avatar)
                            <flux:button type="button" size="sm" variant="ghost" wire:click="removeAvatar" wire:loading.attr="disabled" wire:target="removeAvatar">{{ __('Remove') }}</flux:button>
                        @endif

                        @if ($avatarFile)
                            <flux:button type="button" size="sm" variant="primary" wire:click="updateAvatar" wire:loading.attr="disabled" wire:target="updateAvatar">
                                {{ __('Save picture') }}
                            </flux:button>
                        @endif
                    </div>
                </div>

                @error('avatarFile')
                    <flux:text class="mt-3 text-xs !text-red-600 dark:!text-red-400">{{ $message }}</flux:text>
                @enderror
            </section>

            <section class="admin-card p-4 sm:p-5">
                <form wire:submit="updateProfileInformation" class="w-full space-y-4">
                    @if ($this->isStudent)
                        <div>
                            <flux:input :value="$name" :label="__('Name')" type="text" disabled readonly />
                            <flux:text class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                                {{ __('Your official name is managed by the Scholarship Office.') }}
                            </flux:text>
                        </div>
                    @else
                        <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />
                    @endif

                    <div>
                        <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                        @if ($this->hasUnverifiedEmail)
                            <div>
                                <flux:text class="mt-3 text-xs">
                                    {{ __('Your email address is unverified.') }}

                                    <flux:link class="cursor-pointer text-xs" wire:click.prevent="resendVerificationNotification">
                                        {{ __('Click here to re-send the verification email.') }}
                                    </flux:link>
                                </flux:text>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-3 pt-1">
                        <flux:button variant="primary" type="submit" icon="check" wire:loading.attr="disabled" wire:target="updateProfileInformation" data-test="update-profile-button">
                            {{ __('Save') }}
                        </flux:button>
                    </div>
                </form>
            </section>

            @if ($this->showDeleteUser)
                <section class="admin-card p-4 sm:p-5">
                    <livewire:pages::settings.delete-user-form />
                </section>
            @endif
        </div>
    </x-pages::settings.layout>
</section>
