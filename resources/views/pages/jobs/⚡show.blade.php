<?php

use App\Models\Job;
use App\Models\User;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::public')] class extends Component {
    public Job $job;

    public function mount(Job $job): void
    {
        abort_if($job->closed_at !== null || $job->trashed(), 404);

        $this->job = $job->load('employer');

        $viewer = auth()->user();

        $this->job->recordPublicView($viewer instanceof User ? $viewer : null);
    }

    /**
     * The owner may edit this posting. Guests, candidates, and other employers may not.
     */
    #[Computed]
    public function canEdit(): bool
    {
        $viewer = auth()->user();

        return $viewer instanceof User && $viewer->can('edit', $this->job);
    }

    public function rendering(View $view): void
    {
        $view->title($this->job->title);
    }
}; ?>

<div class="space-y-8">
    <flux:link :href="route('jobs.index')" class="text-sm" variant="ghost">
        {{ __('Back to jobs') }}
    </flux:link>

    <header class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-2">
            <flux:heading level="1" size="xl">{{ $job->title }}</flux:heading>
            <flux:text size="lg">{{ $job->companyName() }}</flux:text>
        </div>

        @if ($this->canEdit)
            <flux:button :href="route('employer.jobs.edit', $job)" data-test="edit-job" size="sm">
                {{ __('Edit') }}
            </flux:button>
        @endif
    </header>

    <dl class="grid gap-4 sm:grid-cols-2">
        <div>
            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Location') }}</dt>
            <dd class="mt-1">{{ $job->location }}</dd>
        </div>
        <div>
            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Category') }}</dt>
            <dd class="mt-1">{{ $job->category }}</dd>
        </div>
        <div>
            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Type') }}</dt>
            <dd class="mt-1">{{ $job->employment_type->label() }}</dd>
        </div>
        <div>
            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Salary') }}</dt>
            <dd class="mt-1">{{ filled($job->salary) ? $job->salary : __('Not listed') }}</dd>
        </div>
        <div>
            <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Posted') }}</dt>
            <dd class="mt-1">{{ $job->created_at?->toFormattedDateString() }}</dd>
        </div>
    </dl>

    <div class="max-w-3xl whitespace-pre-line leading-relaxed">{{ $job->description }}</div>

    @guest
        <flux:button :href="route('login')" variant="primary" data-test="login-to-apply">
            {{ __('Log in to apply') }}
        </flux:button>
    @endguest
</div>
