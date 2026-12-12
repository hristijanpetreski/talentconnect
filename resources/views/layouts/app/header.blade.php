@props([
    'title' => null,
])

@php
    $brandHref = auth()->check() ? route('dashboard') : route('home');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh bg-zinc-50 dark:bg-zinc-900">
        <flux:header class="bg-zinc-50 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:brand :href="$brandHref" wire:navigate class="max-lg:hidden">
                <x-slot name="logo" class="bg-white px-1.5">
                    <img
                        src="{{ asset('images/talentconnect-logo.svg') }}"
                        alt="{{ config('app.name', 'TalentConnect') }}"
                        class="h-6 w-auto"
                    />
                </x-slot>
            </flux:brand>

            <flux:navbar class="-mb-px max-lg:hidden">
                @auth
                    <x-role-nav variant="navbar" />
                @else
                    <flux:navbar.item icon="briefcase" :href="route('jobs.index')" :current="request()->routeIs('jobs.*')" wire:navigate>
                        {{ __('Jobs') }}
                    </flux:navbar.item>
                @endauth
            </flux:navbar>

            <flux:spacer />

            @auth
                <x-desktop-user-menu />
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
        </flux:header>

        <flux:sidebar sticky collapsible="mobile" class="lg:hidden bg-zinc-50 dark:bg-zinc-900">
            <flux:sidebar.header>
                <flux:brand :href="$brandHref" wire:navigate class="me-0">
                    <x-slot name="logo" class="bg-white px-1.5">
                        <img
                            src="{{ asset('images/talentconnect-logo.svg') }}"
                            alt="{{ config('app.name', 'TalentConnect') }}"
                            class="h-6 w-auto"
                        />
                    </x-slot>
                </flux:brand>
                <flux:sidebar.collapse class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @auth
                    <flux:sidebar.group :heading="auth()->user()->isEmployer() ? __('Employer') : __('Candidate')">
                        <x-role-nav />
                    </flux:sidebar.group>
                @else
                    <flux:sidebar.item icon="briefcase" :href="route('jobs.index')" :current="request()->routeIs('jobs.*')" wire:navigate>
                        {{ __('Jobs') }}
                    </flux:sidebar.item>
                @endauth
            </flux:sidebar.nav>

            @auth
                <flux:spacer />

                <flux:sidebar.nav>
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:sidebar.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer">
                            {{ __('Log out') }}
                        </flux:sidebar.item>
                    </form>
                </flux:sidebar.nav>
            @endauth
        </flux:sidebar>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
