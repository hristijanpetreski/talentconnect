<x-layouts::public>
    <div class="space-y-10">
        <section class="rounded-2xl bg-navy px-6 py-12 text-center sm:px-10">
            <img
                src="{{ asset('images/talentconnect-logo.svg') }}"
                alt="{{ config('app.name', 'TalentConnect') }}"
                class="mx-auto h-14 w-auto rounded-md bg-white px-3 py-1.5"
            />

            <flux:heading level="1" size="xl" class="mt-6 !text-white">
                {{ __('A job board for employers and candidates.') }}
            </flux:heading>
        </section>

        <div class="grid gap-4 md:grid-cols-2">
            <flux:card>
                <flux:heading level="2" size="lg">{{ __('For employers: post jobs and review applicants') }}</flux:heading>
            </flux:card>

            <flux:card>
                <flux:heading level="2" size="lg">{{ __('For candidates: browse jobs and apply with your CV') }}</flux:heading>
            </flux:card>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-3 [--color-accent:var(--color-teal)] [--color-accent-content:var(--color-teal)] [--color-accent-foreground:var(--color-white)] dark:[--color-accent:var(--color-teal)] dark:[--color-accent-content:var(--color-teal)] dark:[--color-accent-foreground:var(--color-white)]">
            <flux:button :href="route('jobs.index')" variant="primary">
                {{ __('Browse jobs') }}
            </flux:button>

            @guest
                <flux:button :href="route('login')" variant="ghost">
                    {{ __('Log in') }}
                </flux:button>

                <flux:button :href="route('register')" variant="primary">
                    {{ __('Register') }}
                </flux:button>
            @endguest

            @auth
                <flux:button :href="route('dashboard')" variant="primary">
                    {{ __('Go to dashboard') }}
                </flux:button>
            @endauth
        </div>
    </div>
</x-layouts::public>
