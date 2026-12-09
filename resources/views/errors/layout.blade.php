<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => trim($__env->yieldContent('title'))])
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-navy">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-white p-6 text-center md:p-10 dark:bg-navy [--color-accent:var(--color-teal)] [--color-accent-content:var(--color-teal)] [--color-accent-foreground:var(--color-white)] dark:[--color-accent:var(--color-teal)] dark:[--color-accent-content:var(--color-teal)] dark:[--color-accent-foreground:var(--color-white)]">
            <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium">
                <img
                    src="{{ asset('images/talentconnect-logo.svg') }}"
                    alt="{{ config('app.name', 'TalentConnect') }}"
                    class="h-14 w-auto rounded-md bg-white px-3 py-1.5"
                />
            </a>

            <div class="flex w-full max-w-sm flex-col items-center gap-4">
                <flux:heading level="1" size="xl" class="!text-navy dark:!text-white">@yield('code')</flux:heading>
                <flux:text class="text-zinc-600 dark:text-zinc-200">@yield('message')</flux:text>
                <flux:button :href="route('home')" variant="primary">
                    {{ __('Back home') }}
                </flux:button>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
