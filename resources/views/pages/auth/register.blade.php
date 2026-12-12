<x-layouts::auth :title="__('Register')">
    <x-slot:illustration>
        <img
            src="{{ asset('images/register-job-board.svg') }}"
            alt=""
            width="640"
            height="640"
            class="aspect-square h-auto w-full"
        />
    </x-slot:illustration>

    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Create an account')" :description="__('Enter your details below to create your account')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form
            method="POST"
            action="{{ route('register.store') }}"
            class="flex flex-col gap-6"
            x-data="{ role: @js(old('role', \App\Enums\Role::Candidate->value)) }"
        >
            @csrf
            <!-- Name -->
            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <flux:select name="role" :label="__('I am')" required x-model="role">
                <option value="{{ \App\Enums\Role::Candidate->value }}" @selected(old('role', \App\Enums\Role::Candidate->value) === \App\Enums\Role::Candidate->value)>
                    {{ __('Looking for a job') }}
                </option>
                <option value="{{ \App\Enums\Role::Employer->value }}" @selected(old('role', \App\Enums\Role::Candidate->value) === \App\Enums\Role::Employer->value)>
                    {{ __('Hiring') }}
                </option>
            </flux:select>

            <div x-show="role === '{{ \App\Enums\Role::Employer->value }}'" x-cloak>
                <flux:input
                    name="company_name"
                    :label="__('Company name')"
                    :value="old('company_name')"
                    type="text"
                    autocomplete="organization"
                    :placeholder="__('Company name')"
                />
            </div>

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="register-user-button">
                    {{ __('Create account') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600 dark:text-zinc-400">
            <span>{{ __('Already have an account?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
