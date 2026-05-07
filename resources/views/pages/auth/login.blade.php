<x-layouts::auth :title="__('Log in')">
    <style>
        [data-test="login-button"] {
            background-color: #dc2626 !important;
            border: 1px solid #ef4444 !important;
            color: #fff !important;
        }

        [data-test="login-button"]:hover {
            background-color: #b91c1c !important;
        }

        input[name="email"]:focus,
        input[name="password"]:focus {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 1px #ef4444 !important;
            outline: none !important;
        }
    </style>

    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Log in to your account')" :description="__('Enter your email or student/employee ID and password below to log in')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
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
                placeholder="email@example.com or 2024-07-00512"
            />

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0 text-red-600 hover:text-red-700 dark:text-red-500 dark:hover:text-red-400" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </flux:link>
                @endif
            </div>

            <!-- Remember Me -->
            <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button type="submit" class="w-full border border-red-500 bg-red-600 text-white hover:bg-red-700 focus:ring-2 focus:ring-red-400" data-test="login-button">
                    {{ __('Log in') }}
                </flux:button>
            </div>
        </form>

    </div>
</x-layouts::auth>
