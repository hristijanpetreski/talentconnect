@props([
    'variant' => 'sidebar',
])

@php
    $jobsUrl = route('jobs.index');
    $onDashboard = request()->routeIs('dashboard', 'employer.dashboard', 'candidate.dashboard');
    $onJobs = request()->routeIs('jobs.*') || request()->is('jobs', 'jobs/*');
    $onApplications = request()->routeIs('applications.mine');
    $onPostJob = request()->routeIs('employer.jobs.create', 'employer.jobs.edit');
    $onSettings = request()->routeIs('profile.edit', 'security.edit', 'appearance.edit');
@endphp

@if ($variant === 'navbar')
    <flux:navbar.item icon="home" :href="route('dashboard')" :current="$onDashboard" wire:navigate>
        {{ __('Dashboard') }}
    </flux:navbar.item>
    <flux:navbar.item icon="briefcase" :href="$jobsUrl" :current="$onJobs" wire:navigate>
        {{ __('Jobs') }}
    </flux:navbar.item>
    @if (auth()->user()->isCandidate())
        <flux:navbar.item icon="document-text" :href="route('applications.mine')" :current="$onApplications" wire:navigate>
            {{ __('My applications') }}
        </flux:navbar.item>
    @endif
    @if (auth()->user()->isEmployer())
        <flux:navbar.item icon="plus" :href="route('employer.jobs.create')" :current="$onPostJob" wire:navigate>
            {{ __('Post a job') }}
        </flux:navbar.item>
    @endif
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
    @if (auth()->user()->isCandidate())
        <flux:sidebar.item icon="document-text" :href="route('applications.mine')" :current="$onApplications" wire:navigate>
            {{ __('My applications') }}
        </flux:sidebar.item>
    @endif
    @if (auth()->user()->isEmployer())
        <flux:sidebar.item icon="plus" :href="route('employer.jobs.create')" :current="$onPostJob" wire:navigate>
            {{ __('Post a job') }}
        </flux:sidebar.item>
    @endif
    <flux:sidebar.item icon="cog" :href="route('profile.edit')" :current="$onSettings" wire:navigate>
        {{ __('Settings') }}
    </flux:sidebar.item>
@endif
