<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Log in to your account')" :description="__('Enter your email or student/employee ID and password below to log in')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6" x-data="{ submitting: false }" x-on:submit="submitting = true" x-on:pageshow.window="submitting = false">
            @csrf

            <!-- Email / Student / Employee ID -->
            <flux:input
                name="email"
                :label="__('Email or Student/Employee ID')"
                :value="old('email')"
                type="text"
                required
                autofocus
                autocomplete="username"
                placeholder="Email or ID (e.g. 2024-07-00512)"
            />

            <!-- Password -->
            <flux:field>
                <div class="mb-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <flux:label for="password">{{ __('Password') }}</flux:label>

                    @if (Route::has('password.request'))
                        <flux:link class="text-sm text-red-600 hover:text-red-700 dark:text-red-500 dark:hover:text-red-400" :href="route('password.request')" wire:navigate>
                            {{ __('Forgot your password?') }}
                        </flux:link>
                    @endif
                </div>

                <flux:input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                <flux:error name="password" />
            </flux:field>

            <!-- Remember Me -->
            <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" x-bind:disabled="submitting" data-test="login-button">
                    <span x-show="! submitting">{{ __('Log in') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('Signing in…') }}</span>
                </flux:button>
            </div>
        </form>

    </div>
</x-layouts::auth>
