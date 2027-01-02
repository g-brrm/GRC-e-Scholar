<div class="flex flex-col gap-6">
    @php
        $stepMap = ['password' => 1, 'email' => 2, 'verify' => 3, 'complete' => 3];
        $currentStepNum = $stepMap[$step] ?? 1;
    @endphp

    {{-- Step indicator (queueing-system style: no labels, red accent, size-8 circles) --}}
    <div class="flex items-center justify-center gap-2">
        @foreach ([1, 2, 3] as $s)
            <div class="flex items-center gap-2">
                <div class="flex size-8 items-center justify-center rounded-full text-sm font-semibold transition-colors duration-200
                    @if ($currentStepNum === $s) bg-[#AB0A0A] text-white
                    @elseif ($currentStepNum > $s) bg-zinc-200 text-zinc-500 dark:bg-zinc-700 dark:text-zinc-300
                    @else bg-zinc-100 text-zinc-400 dark:bg-zinc-800 dark:text-zinc-500
                    @endif
                ">
                    @if ($currentStepNum > $s)
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    @else
                        <span>{{ $s }}</span>
                    @endif
                </div>
                @if (! $loop->last)
                    <div class="h-px w-8 bg-zinc-200 dark:bg-zinc-700"></div>
                @endif
            </div>
        @endforeach
    </div>

    @if ($step === 'password' && $passwordChoice === '')
        {{-- STEP 1a: Password Decision (queueing-system style) --}}
        <div class="flex flex-col text-center">
            <flux:heading size="xl">{{ __('Step 1: Password Decision') }}</flux:heading>
            <flux:subheading>{{ __('Choose whether to keep your current password or set a new one.') }}</flux:subheading>
        </div>

        <div class="flex flex-col gap-3">
            <flux:button variant="primary" wire:click="chooseRetain" class="w-full justify-center">
                {{ __('Retain Current Password') }}
            </flux:button>

            <flux:button variant="ghost" type="button" wire:click="chooseChange" class="w-full justify-center">
                {{ __('Change Password') }}
            </flux:button>
        </div>

    @elseif ($step === 'password' && $passwordChoice === 'change')
        {{-- STEP 1b: Change Password form --}}
        <div class="flex flex-col text-center">
            <flux:heading size="xl">{{ __('Step 1: Password Decision') }}</flux:heading>
            <flux:subheading>{{ __('Choose whether to keep your current password or set a new one.') }}</flux:subheading>
        </div>

        <div class="flex flex-col gap-3">
            <flux:field>
                <flux:label>{{ __('Current Password') }}</flux:label>
                <flux:input type="password" required wire:model="currentPassword" placeholder="{{ __('Enter your current password') }}" />
                <flux:error name="currentPassword" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('New Password') }}</flux:label>
                <flux:input type="password" required wire:model="newPassword" placeholder="{{ __('At least 8 characters') }}" />
                <flux:error name="newPassword" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Confirm New Password') }}</flux:label>
                <flux:input type="password" required wire:model="newPasswordConfirmation" placeholder="{{ __('Re-enter your new password') }}" />
                <flux:error name="newPasswordConfirmation" />
            </flux:field>

            <flux:button variant="primary" wire:click="savePasswordDecision" wire:loading.attr="disabled" wire:target="savePasswordDecision" class="w-full justify-center">
                {{ __('Save Password Decision') }}
            </flux:button>

            <flux:button variant="ghost" type="button" wire:click="backToPasswordChoice" class="w-full justify-center">
                {{ __('Back') }}
            </flux:button>
        </div>

    @elseif ($step === 'email')
        {{-- STEP 2: Email --}}
        <div class="flex flex-col text-center">
            <flux:heading size="xl">{{ __('Step 2: Email') }}</flux:heading>
            <flux:subheading>{{ __('An active email is required to proceed. A one-time passcode will be sent to verify your email.') }}</flux:subheading>
        </div>

        <div class="flex flex-col gap-3">
            <flux:field>
                <flux:label>{{ __('Email Address') }}</flux:label>
                <flux:input type="email" required wire:model="email" placeholder="you@school.edu.ph" autocomplete="email" />
                <flux:error name="email" />
            </flux:field>

            <flux:button variant="primary" wire:click="submitEmail" wire:loading.attr="disabled" wire:target="submitEmail" class="w-full justify-center">
                {{ __('Save Email and Send OTP') }}
            </flux:button>

            <div class="text-center">
                <flux:link wire:click="backToPasswordChoice" class="cursor-pointer text-sm">
                    {{ __('Back to Step 1') }}
                </flux:link>
            </div>
        </div>

    @elseif ($step === 'verify')
        {{-- STEP 3: OTP Verification --}}
        <div class="flex flex-col text-center">
            <flux:heading size="xl">{{ __('Step 3: Verify Email') }}</flux:heading>
            <flux:subheading>{{ __('Enter the 6-digit code sent to your email. The code expires in 10 minutes.') }}</flux:subheading>
        </div>

        <div class="flex flex-col gap-4">
            <div
                class="flex w-full flex-col gap-2"
                x-data="{
                    lastSubmitted: '',
                    checkComplete() {
                        this.$nextTick(() => {
                            const inputs = this.$el.querySelectorAll('input[data-flux-otp-input]');
                            const code = Array.from(inputs).map((el) => el.value).join('');
                            if (code.length < 6) {
                                this.lastSubmitted = '';
                                return;
                            }
                            if (/^\d{6}$/.test(code) && code !== this.lastSubmitted) {
                                this.lastSubmitted = code;
                                this.$wire.set('otp', code, false);
                                this.$wire.verifyOtp();
                            }
                        });
                    }
                }"
                x-init="$nextTick(() => $el.querySelector('input')?.focus())"
                @input="checkComplete()"
                @paste="checkComplete()"
            >
                <flux:label class="w-full justify-center text-center">{{ __('One-Time Passcode') }}</flux:label>
                <flux:otp
                    name="otp"
                    wire:model="otp"
                    label="{{ __('One-Time Passcode') }}"
                    label:sr-only
                    style="display: flex; width: 100%; align-items: center; justify-content: space-between;"
                >
                    @for ($i = 0; $i < 3; $i++)
                        <flux:otp.input />
                    @endfor
                    <span class="select-none text-base font-medium text-zinc-400 dark:text-zinc-500" aria-hidden="true">&ndash;</span>
                    @for ($i = 0; $i < 3; $i++)
                        <flux:otp.input />
                    @endfor
                </flux:otp>
                <flux:error name="otp" />
            </div>

            <flux:button variant="primary" wire:click="verifyOtp" wire:loading.attr="disabled" wire:target="verifyOtp" class="w-full justify-center">
                {{ __('Verify OTP') }}
            </flux:button>

            @if ($verifyMessage)
                <flux:callout variant="success" icon="check-circle" class="mt-2">
                    {{ $verifyMessage }}
                </flux:callout>
            @endif

            <div class="mt-4 flex items-center justify-between gap-3">
                <flux:button variant="ghost" wire:click="backToEmail">
                    {{ __('Change email') }}
                </flux:button>
                <flux:button variant="ghost" wire:click="resendOtp">
                    {{ __('Resend Code') }}
                </flux:button>
            </div>
        </div>

    @elseif ($step === 'complete')
        {{-- Completion / redirecting --}}
        <div class="py-8 text-center">
            <svg class="mx-auto h-12 w-12 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <flux:heading class="mt-4">{{ __('Setup Complete!') }}</flux:heading>
            <flux:subheading class="mt-2">{{ __('Redirecting to your dashboard...') }}</flux:subheading>
        </div>
    @endif

    {{-- Validation errors (queueing-system style) --}}
    @php
        $validationErrors = collect(
            is_object($errors) && method_exists($errors, 'all') ? $errors->all() : $errors
        )
            ->flatten()
            ->filter(fn (mixed $error): bool => is_scalar($error))
            ->map(fn (mixed $error): string => (string) $error)
            ->values()
            ->all();
    @endphp
    @if ($validationErrors !== [])
        <div class="mt-2 rounded-lg bg-red-50 p-3 text-sm text-red-600 dark:bg-red-900/30 dark:text-red-400">
            @foreach ($validationErrors as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="flex justify-center">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <flux:button type="submit" variant="ghost">
                {{ __('Log out') }}
            </flux:button>
        </form>
    </div>
</div>
