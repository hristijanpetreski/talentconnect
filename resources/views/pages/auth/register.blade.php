<x-layouts::auth :title="__('Register')">
    <x-slot:illustration>
        <x-auth-illustration />
    </x-slot:illustration>

    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Create an account')" :description="__('Enter your details below to create your account')" />

        <!-- Session Status -->
        <x-auth-session-status :status="session('status')" />

        {{-- The home page links here with ?role=employer. --}}
        @php($role = old('role', (\App\Enums\Role::tryFrom(request()->string('role')->value()) ?? \App\Enums\Role::Candidate)->value))

        <form
            method="POST"
            action="{{ route('register.store') }}"
            class="flex flex-col gap-6"
            x-data="{ role: @js($role) }"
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
                <option value="{{ \App\Enums\Role::Candidate->value }}" @selected($role === \App\Enums\Role::Candidate->value)>
                    {{ __('Looking for a job') }}
                </option>
                <option value="{{ \App\Enums\Role::Employer->value }}" @selected($role === \App\Enums\Role::Employer->value)>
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

        <flux:text class="text-center">
            {{ __('Already have an account?') }}
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </flux:text>
    </div>
</x-layouts::auth>
