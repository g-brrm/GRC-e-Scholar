<div class="mx-auto max-w-lg px-4 py-12">
    {{-- Header --}}
    <div class="mb-8 text-center">
        <flux:heading size="xl">Welcome to GRC e-Scholar</flux:heading>
        <flux:subheading class="mt-2">Complete your account setup to get started.</flux:subheading>
    </div>

    {{-- Step indicator --}}
    <div class="mb-8">
        <ol class="flex items-center justify-center gap-2 text-xs font-medium">
            <li class="flex items-center gap-1.5 {{ $step === 'password' ? 'text-sky-600' : 'text-zinc-400' }}">
                <span class="flex h-6 w-6 items-center justify-center rounded-full border text-xs
                    {{ $step === 'password' ? 'border-sky-500 bg-sky-500 text-white' : (in_array($step, ['email', 'verify', 'complete']) ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-zinc-300 dark:border-zinc-600') }}">
                    @if (in_array($step, ['email', 'verify', 'complete']))
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m4.5 12.75 4.5 4.5 10.5-10.5" /></svg>
                    @else
                        1
                    @endif
                </span>
                Password
            </li>
            <li class="h-px w-8 bg-zinc-300 dark:bg-zinc-600"></li>
            <li class="flex items-center gap-1.5 {{ $step === 'email' ? 'text-sky-600' : 'text-zinc-400' }}">
                <span class="flex h-6 w-6 items-center justify-center rounded-full border text-xs
                    {{ $step === 'email' ? 'border-sky-500 bg-sky-500 text-white' : (in_array($step, ['verify', 'complete']) ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-zinc-300 dark:border-zinc-600') }}">
                    @if (in_array($step, ['verify', 'complete']))
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m4.5 12.75 4.5 4.5 10.5-10.5" /></svg>
                    @else
                        2
                    @endif
                </span>
                Email
            </li>
            <li class="h-px w-8 bg-zinc-300 dark:bg-zinc-600"></li>
            <li class="flex items-center gap-1.5 {{ $step === 'verify' ? 'text-sky-600' : 'text-zinc-400' }}">
                <span class="flex h-6 w-6 items-center justify-center rounded-full border text-xs
                    {{ $step === 'verify' ? 'border-sky-500 bg-sky-500 text-white' : ($step === 'complete' ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-zinc-300 dark:border-zinc-600') }}">
                    @if ($step === 'complete')
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m4.5 12.75 4.5 4.5 10.5-10.5" /></svg>
                    @else
                        3
                    @endif
                </span>
                Verify
            </li>
        </ol>
    </div>

    {{-- Card --}}
    <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">

        @if ($step === 'password' && $passwordChoice === '')
            {{-- STEP 1a: Initial choice cards --}}
            <flux:heading class="mb-1">Choose your password</flux:heading>
            <flux:subheading class="mb-6">You are using a system-generated password. Would you like to keep it or set a new one?</flux:subheading>

            <div class="grid gap-4 sm:grid-cols-2">
                {{-- Retain card --}}
                <button type="button" wire:click="chooseRetain"
                    class="group flex flex-col items-center gap-3 rounded-xl border-2 border-zinc-200 p-5 text-center transition hover:border-sky-400 hover:bg-sky-50 dark:border-zinc-700 dark:hover:border-sky-500 dark:hover:bg-sky-950/20">
                    <svg class="h-8 w-8 text-zinc-400 group-hover:text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <span class="block text-sm font-semibold text-zinc-900 dark:text-zinc-100">Retain Password</span>
                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">Keep your system-generated password</span>
                </button>

                {{-- Change card --}}
                <button type="button" wire:click="chooseChange"
                    class="group flex flex-col items-center gap-3 rounded-xl border-2 border-zinc-200 p-5 text-center transition hover:border-sky-400 hover:bg-sky-50 dark:border-zinc-700 dark:hover:border-sky-500 dark:hover:bg-sky-950/20">
                    <svg class="h-8 w-8 text-zinc-400 group-hover:text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <span class="block text-sm font-semibold text-zinc-900 dark:text-zinc-100">Change Password</span>
                    <span class="block text-xs text-zinc-500 dark:text-zinc-400">Set your own new password</span>
                </button>
            </div>

        @elseif ($step === 'password' && $passwordChoice === 'change')
            {{-- STEP 1b: Inline change-password form --}}
            <flux:heading class="mb-1">Change your password</flux:heading>
            <flux:subheading class="mb-6">Enter your current password and choose a new one.</flux:subheading>

            <flux:field class="mb-4">
                <flux:label>Current Password</flux:label>
                <flux:input type="password" wire:model="currentPassword" placeholder="Enter your current password" />
                <flux:error name="currentPassword" />
            </flux:field>

            <flux:field class="mb-4">
                <flux:label>New Password</flux:label>
                <flux:input type="password" wire:model="newPassword" placeholder="At least 8 characters" />
                <flux:error name="newPassword" />
            </flux:field>

            <flux:field class="mb-6">
                <flux:label>Confirm New Password</flux:label>
                <flux:input type="password" wire:model="newPasswordConfirmation" placeholder="Re-enter your new password" />
                <flux:error name="newPasswordConfirmation" />
            </flux:field>

            <div class="flex items-center justify-between gap-3">
                <flux:button variant="ghost" wire:click="backToPasswordChoice">
                    Back to choices
                </flux:button>
                <flux:button variant="primary" wire:click="savePasswordDecision">
                    Save Password Decision
                </flux:button>
            </div>

        @elseif ($step === 'email')
            {{-- STEP 2: Email input (always blank, no pre-fill) --}}
            <flux:heading class="mb-1">
                @if ($passwordChoice === 'change')
                    Email verification
                @else
                    Verify your email
                @endif
            </flux:heading>
            <flux:subheading class="mb-6">Provide your active email address to receive a verification link.</flux:subheading>

            <flux:field class="mb-6">
                <flux:label>Email Address</flux:label>
                <flux:input type="email" wire:model="email" placeholder="you@school.edu.ph" />
                <flux:error name="email" />
            </flux:field>

            <div class="flex items-center justify-end">
                <flux:button variant="primary" wire:click="submitEmail" class="w-full sm:w-auto">
                    Send Verification Link
                </flux:button>
            </div>

        @elseif ($step === 'verify')
            {{-- STEP 3: Waiting for email verification (polling) --}}
            <div class="py-4 text-center" wire:poll.5s="checkVerification">
                {{-- Envelope icon --}}
                <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-sky-100 dark:bg-sky-900/30">
                    <svg class="h-8 w-8 text-sky-600 dark:text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                    </svg>
                </div>

                <flux:heading class="mb-2">Check your email</flux:heading>
                <flux:subheading class="mb-6">
                    We sent a verification link to
                    <strong class="text-zinc-900 dark:text-zinc-100">{{ $email }}</strong>.
                    Click the link in the email to verify your account.
                </flux:subheading>

                {{-- Spinner + status --}}
                <div class="flex items-center justify-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                    <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                    </svg>
                    <span>Waiting for verification...</span>
                </div>

                {{-- Success message after resend --}}
                @if ($verifyMessage)
                    <flux:callout variant="success" icon="check-circle" class="mt-4">
                        {{ $verifyMessage }}
                    </flux:callout>
                @endif

                {{-- Resend + back buttons --}}
                <div class="mt-8 flex items-center justify-between gap-3">
                    <flux:button variant="ghost" wire:click="backToEmail">
                        Change email
                    </flux:button>
                    <flux:button variant="primary" wire:click="resendVerification">
                        Resend Verification Email
                    </flux:button>
                </div>
            </div>

        @elseif ($step === 'complete')
            {{-- Completion / redirecting --}}
            <div class="py-8 text-center">
                <svg class="mx-auto h-12 w-12 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <flux:heading class="mt-4">Setup Complete!</flux:heading>
                <flux:subheading class="mt-2">Redirecting to your dashboard...</flux:subheading>
            </div>
        @endif
    </div>
</div>
