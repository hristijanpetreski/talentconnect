<?php

use App\Models\Application;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public Application $application;

    public function mount(Application $application): void
    {
        $this->authorize('view', $application);

        $this->application = $application;
    }

    /**
     * Show the application. Rendering does not change the stored status.
     */
    public function rendering(View $view): void
    {
        $this->application->loadMissing(['candidate', 'job.employer']);

        $this->authorize('view', $this->application);

        $view->title($this->application->candidate->name);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        @if ($application->job->trashed())
            <flux:button :href="route('employer.dashboard')" size="sm" variant="ghost" icon="arrow-left" inset="left" wire:navigate>
                {{ __('Back to dashboard') }}
            </flux:button>
        @else
            <flux:button :href="route('employer.applications.index', $application->job)" size="sm" variant="ghost" icon="arrow-left" inset="left" wire:navigate>
                {{ __('Back to applicants') }}
            </flux:button>
        @endif
    </div>

    @if (is_string(session('status')) && session('status') !== '')
        <flux:callout variant="success" icon="check-circle" :text="session('status')" data-test="status-message" />
    @endif

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1">
            <flux:heading size="xl" level="1">{{ $application->candidate->name }}</flux:heading>
            <flux:text>{{ $application->candidate->email }}</flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2" data-test="application-status">
            <flux:badge :color="$application->status->color()">{{ $application->status->label() }}</flux:badge>
            @if ($application->isWithdrawn())
                <flux:badge data-test="withdrawn-badge">{{ __('Withdrawn') }}</flux:badge>
            @endif
            <flux:button :href="route('applications.cv', $application)" size="sm">
                {{ __('Download CV') }}
            </flux:button>
        </div>
    </div>

    <x-employer.application-status-form :application="$application" />

    <flux:card>
        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt><flux:text>{{ __('Phone') }}</flux:text></dt>
                <dd class="mt-1">
                    <flux:text variant="strong" data-test="applicant-phone">
                        {{ filled($application->candidate->phone) ? $application->candidate->phone : __('Not provided') }}
                    </flux:text>
                </dd>
            </div>
            <div>
                <dt><flux:text>{{ __('Applied') }}</flux:text></dt>
                <dd class="mt-1"><flux:text variant="strong">{{ $application->created_at?->toFormattedDateString() }}</flux:text></dd>
            </div>
            <div class="sm:col-span-2">
                <dt><flux:text>{{ __('Job') }}</flux:text></dt>
                <dd class="mt-1">
                    <flux:text variant="strong" data-test="applicant-job">{{ $application->job->title }}</flux:text>
                    <flux:text>{{ $application->job->companyName() }}</flux:text>
                </dd>
            </div>
        </dl>
    </flux:card>

    <section class="space-y-2">
        <flux:heading level="2" size="lg">{{ __('Cover letter') }}</flux:heading>
        @if (filled($application->cover_letter))
            <p class="max-w-2xl whitespace-pre-wrap" data-test="cover-letter">{{ $application->cover_letter }}</p>
        @else
            <flux:text data-test="cover-letter">{{ __('No cover letter.') }}</flux:text>
        @endif
    </section>
</div>
