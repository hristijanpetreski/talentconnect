<x-layouts::auth :title="__('Register')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Create an account')" :description="__('Enter your details below to create your account')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form
            method="POST"
            action="{{ route('register.store') }}"
            class="flex flex-col gap-6"
            x-data="{ role: @js(old('role', '')) }"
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

            <fieldset class="space-y-3">
                <legend class="text-sm font-medium text-zinc-800 dark:text-white">{{ __('I am') }}</legend>

                <div class="flex flex-col gap-2">
                    <label class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-200">
                        <input
                            type="radio"
                            name="role"
                            value="{{ \App\Enums\Role::Employer->value }}"
                            class="size-4 border-zinc-300 text-zinc-800 focus:ring-zinc-800 dark:border-zinc-600 dark:bg-zinc-900"
                            x-model="role"
                            @checked(old('role') === \App\Enums\Role::Employer->value)
                            required
                        />
                        <span>{{ __("I'm hiring") }}</span>
                    </label>

                    <label class="flex items-center gap-2 text-sm text-zinc-700 dark:text-zinc-200">
                        <input
                            type="radio"
                            name="role"
                            value="{{ \App\Enums\Role::Candidate->value }}"
                            class="size-4 border-zinc-300 text-zinc-800 focus:ring-zinc-800 dark:border-zinc-600 dark:bg-zinc-900"
                            x-model="role"
                            @checked(old('role') === \App\Enums\Role::Candidate->value)
                            required
                        />
                        <span>{{ __("I'm looking for a job") }}</span>
                    </label>
                </div>

                @error('role')
                    <p class="text-sm font-medium text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </fieldset>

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
