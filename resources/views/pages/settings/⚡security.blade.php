<?php

use App\Concerns\PasswordValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use App\Services\SecurityAuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Security settings')] class extends Component {
    use PasswordValidationRules;

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public bool $canManageTwoFactor;

    public bool $twoFactorEnabled;

    public bool $requiresConfirmation;

    /**
     * Mount the component.
     */
    public function mount(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $this->canManageTwoFactor = Features::canManageTwoFactorAuthentication();

        if ($this->canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null(auth()->user()->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication(auth()->user());
            }

            $this->twoFactorEnabled = auth()->user()->hasEnabledTwoFactorAuthentication();
            $this->requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }
    }

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        $user = Auth::user();
        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->getAuthIdentifier())
                ->where('id', '!=', session()->getId())
                ->delete();
        }

        app(SecurityAuditService::class)->record('auth', 'password_changed', $user, $user);

        $this->reset('current_password', 'password', 'password_confirmation');

        Flux::toast(variant: 'success', text: __('Password updated.'));
    }

    /**
     * Handle the two-factor authentication enabled event.
     */
    #[On('two-factor-enabled')]
    public function onTwoFactorEnabled(): void
    {
        $this->twoFactorEnabled = true;
    }

    /**
     * Disable two-factor authentication for the user.
     */
    public function disable(DisableTwoFactorAuthentication $disableTwoFactorAuthentication): void
    {
        $disableTwoFactorAuthentication(auth()->user());

        $this->twoFactorEnabled = false;
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Security settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Security')" :subheading="__('Manage your password and two-factor authentication.')">
        <div class="space-y-4">
            <section class="admin-card p-4 sm:p-5">
                <div class="mb-4">
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Update password') }}</h3>
                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Use a strong password that you do not reuse on other sites.') }}</p>
                </div>

                <form method="POST" wire:submit="updatePassword" class="space-y-4">
                    <flux:input
                        wire:model="current_password"
                        :label="__('Current password')"
                        type="password"
                        required
                        autocomplete="current-password"
                        viewable
                    />
                    <flux:input
                        wire:model="password"
                        :label="__('New password')"
                        type="password"
                        required
                        autocomplete="new-password"
                        viewable
                    />
                    <flux:input
                        wire:model="password_confirmation"
                        :label="__('Confirm password')"
                        type="password"
                        required
                        autocomplete="new-password"
                        viewable
                    />

                    <div class="flex items-center gap-3 pt-1">
                        <flux:button variant="primary" type="submit" icon="check" wire:loading.attr="disabled" wire:target="updatePassword" data-test="update-password-button">
                            {{ __('Save password') }}
                        </flux:button>
                    </div>
                </form>
            </section>

            @if ($canManageTwoFactor)
                <section class="admin-card p-4 sm:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Two-factor authentication') }}</h3>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('Add an extra layer of protection to your account.') }}</p>
                        </div>
                        <flux:badge class="grc-tag" :color="$twoFactorEnabled ? 'emerald' : 'zinc'" size="sm">
                            {{ $twoFactorEnabled ? __('Enabled') : __('Off') }}
                        </flux:badge>
                    </div>

                    <div class="mt-4 flex w-full flex-col space-y-4 text-sm" wire:cloak>
                        @if ($twoFactorEnabled)
                            <div class="space-y-4">
                                <p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                                    {{ __('You will be prompted for a secure code from your authenticator app during sign-in.') }}
                                </p>

                                <div class="flex justify-start">
                                    <flux:button
                                        variant="danger"
                                        size="sm"
                                        icon="x-circle"
                                        wire:click="disable"
                                    >
                                        {{ __('Disable 2FA') }}
                                    </flux:button>
                                </div>

                                <livewire:pages::settings.two-factor.recovery-codes :$requiresConfirmation />
                            </div>
                        @else
                            <div class="space-y-4">
                                <p class="text-xs leading-5 text-zinc-500 dark:text-zinc-400">
                                    {{ __('When enabled, you will enter a one-time code from an authenticator app on your phone when signing in.') }}
                                </p>

                                <flux:modal.trigger name="two-factor-setup-modal">
                                    <flux:button
                                        variant="primary"
                                        size="sm"
                                        icon="shield-check"
                                        wire:click="$dispatch('start-two-factor-setup')"
                                    >
                                        {{ __('Enable 2FA') }}
                                    </flux:button>
                                </flux:modal.trigger>

                                <livewire:pages::settings.two-factor-setup-modal :requires-confirmation="$requiresConfirmation" />
                            </div>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    </x-pages::settings.layout>
</section>
