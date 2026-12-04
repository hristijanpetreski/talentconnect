<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-800 antialiased dark:bg-zinc-800 dark:text-zinc-100">
        <header class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mx-auto flex min-h-14 w-full max-w-7xl flex-wrap items-center gap-x-3 gap-y-2 px-4 py-2 sm:gap-x-6 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2 font-medium text-zinc-900 dark:text-white">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-md bg-accent-content text-accent-foreground">
                        <x-app-logo-icon class="size-5 fill-current text-white dark:text-black" />
                    </span>
                    <span class="hidden sm:inline">{{ config('app.name', 'Laravel') }}</span>
                    <span class="sr-only sm:hidden">{{ config('app.name', 'Laravel') }}</span>
                </a>

                <nav class="flex items-center gap-4 text-sm" aria-label="{{ __('Public') }}">
                    <a
                        href="{{ route('jobs.index') }}"
                        @class([
                            'font-medium',
                            'text-zinc-900 dark:text-white' => request()->routeIs('jobs.*'),
                            'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white' => ! request()->routeIs('jobs.*'),
                        ])
                    >
                        {{ __('Jobs') }}
                    </a>
                </nav>

                <div class="ms-auto flex shrink-0 items-center gap-2">
                    @auth
                        <flux:button :href="route('dashboard')" size="sm">
                            {{ __('Dashboard') }}
                        </flux:button>
                    @else
                        <flux:button :href="route('login')" size="sm" variant="ghost">
                            {{ __('Log in') }}
                        </flux:button>
                        @if (Route::has('register'))
                            <flux:button :href="route('register')" size="sm" variant="primary">
                                {{ __('Register') }}
                            </flux:button>
                        @endif
                    @endauth
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-6 py-8 lg:px-8">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>
