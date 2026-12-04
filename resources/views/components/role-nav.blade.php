@props([
    'variant' => 'sidebar',
])

@php
    $jobsUrl = Route::has('jobs.index') ? route('jobs.index') : url('/jobs');
    $onDashboard = request()->routeIs('dashboard', 'employer.dashboard', 'candidate.dashboard');
    $onJobs = request()->routeIs('jobs.*') || request()->is('jobs', 'jobs/*');
    $onSettings = request()->routeIs('profile.edit', 'security.edit', 'appearance.edit');
@endphp

@if ($variant === 'navbar')
    <flux:navbar.item icon="home" :href="route('dashboard')" :current="$onDashboard" wire:navigate>
        {{ __('Dashboard') }}
    </flux:navbar.item>
    <flux:navbar.item icon="briefcase" :href="$jobsUrl" :current="$onJobs" wire:navigate>
        {{ __('Jobs') }}
    </flux:navbar.item>
    <flux:navbar.item icon="cog" :href="route('profile.edit')" :current="$onSettings" wire:navigate>
        {{ __('Settings') }}
    </flux:navbar.item>
@else
    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="$onDashboard" wire:navigate>
        {{ __('Dashboard') }}
    </flux:sidebar.item>
    <flux:sidebar.item icon="briefcase" :href="$jobsUrl" :current="$onJobs" wire:navigate>
        {{ __('Jobs') }}
    </flux:sidebar.item>
    <flux:sidebar.item icon="cog" :href="route('profile.edit')" :current="$onSettings" wire:navigate>
        {{ __('Settings') }}
    </flux:sidebar.item>
@endif
