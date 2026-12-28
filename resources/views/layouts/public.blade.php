<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh bg-zinc-50 dark:bg-zinc-900">
        <flux:header container class="bg-zinc-50 dark:bg-zinc-900">
            <flux:brand :href="route('home')" class="shrink-0 max-sm:me-0">
                <x-slot name="logo" class="bg-white sm:px-1.5">
                    <img
                        src="{{ asset('images/talentconnect-logo.svg') }}"
                        alt="{{ config('app.name', 'TalentConnect') }}"
                        class="h-6 w-auto"
                    />
                </x-slot>
            </flux:brand>

            <flux:navbar class="-mb-px" aria-label="{{ __('Public') }}">
                <flux:navbar.item icon="briefcase" :href="route('jobs.index')" :current="request()->routeIs('jobs.*')" class="max-sm:[&>div:first-child]:hidden">
                    {{ __('Jobs') }}
                </flux:navbar.item>
            </flux:navbar>

            <flux:spacer />

            @unless (request()->routeIs('home'))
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
            @endunless
        </flux:header>

        <flux:main container role="main">
            {{ $slot }}
        </flux:main>

        @fluxScripts
    </body>
</html>
