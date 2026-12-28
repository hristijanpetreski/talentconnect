<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh bg-zinc-50 dark:bg-zinc-900">
        {{-- The header sits on navy in both appearances, so it always uses the dark styles. --}}
        <flux:header container class="dark bg-navy">
            <flux:brand :href="route('home')" class="shrink-0 max-sm:me-0">
                <x-slot name="logo" class="h-7 rounded-none">
                    <x-logo class="h-6 sm:h-7" />
                </x-slot>
            </flux:brand>

            <flux:navbar class="-mb-px max-sm:hidden" aria-label="{{ __('Public') }}">
                <flux:navbar.item icon="briefcase" :href="route('jobs.index')">
                    {{ __('Jobs') }}
                </flux:navbar.item>
            </flux:navbar>

            <flux:spacer />

            @guest
                <flux:button :href="route('login')" size="sm" variant="ghost">
                    {{ __('Log in') }}
                </flux:button>
                <flux:button :href="route('register')" size="sm" variant="primary">
                    {{ __('Register') }}
                </flux:button>
            @endguest
        </flux:header>

        <flux:main class="!p-0" role="main">
            {{ $slot }}
        </flux:main>

        @fluxScripts
    </body>
</html>
