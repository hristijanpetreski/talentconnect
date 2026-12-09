<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Applicants')] class extends Component {
    #[Locked]
    public Job $job;

    #[Url(except: '')]
    public string $status = '';

    public function mount(Job $job): void
    {
        $this->authorize('view', $job);

        $this->job = $job;
    }

    public function rendering(): void
    {
        $this->authorize('view', $this->job);
    }

    /**
     * Applicants for this job, newest first.
     *
     * Withdrawn rows stay in the list. An empty or unknown status shows everyone.
     *
     * @return Collection<int, Application>
     */
    #[Computed]
    public function applications(): Collection
    {
        $applications = $this->job->applications()->with('candidate');
        $status = $this->selectedStatus;

        if ($status instanceof ApplicationStatus) {
            $applications->ofStatus($status);
        }

        return $applications
            ->latest()
            ->orderByDesc('id')
            ->get();
    }

    /**
     * The status in the query string, or null when it is empty or not a real status.
     */
    #[Computed]
    public function selectedStatus(): ?ApplicationStatus
    {
        return ApplicationStatus::tryFrom($this->status);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="space-y-1">
        <flux:heading size="xl" level="1">{{ __('Applicants') }}</flux:heading>
        <flux:text>{{ $job->title }}</flux:text>
    </div>

    <div>
        <flux:button :href="route('employer.dashboard')" size="sm" variant="ghost" wire:navigate>
            {{ __('Back to dashboard') }}
        </flux:button>
    </div>

    @if (is_string(session('status')) && session('status') !== '')
        <flux:callout variant="success" icon="check-circle" :text="session('status')" data-test="status-message" />
    @endif

    <div class="space-y-2">
        <flux:text>{{ __('Filter by status') }}</flux:text>
        <div class="flex flex-wrap gap-2">
            <flux:button
                :href="route('employer.applications.index', $job)"
                size="sm"
                :variant="$this->selectedStatus === null ? 'primary' : 'ghost'"
                wire:navigate
            >
                {{ __('All') }}
            </flux:button>
            @foreach (ApplicationStatus::cases() as $case)
                <flux:button
                    :href="route('employer.applications.index', ['job' => $job, 'status' => $case->value])"
                    size="sm"
                    :variant="$this->selectedStatus === $case ? 'primary' : 'ghost'"
                    wire:navigate
                >
                    {{ $case->label() }}
                </flux:button>
            @endforeach
        </div>
    </div>

    @if ($this->applications->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-600" data-test="applicants-empty">
            <flux:heading level="2" size="lg">
                {{ $this->selectedStatus instanceof \App\Enums\ApplicationStatus ? __('No applicants with this status.') : __('No one has applied yet.') }}
            </flux:heading>
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full text-sm">
                <caption class="sr-only">{{ __('Applicants for :job', ['job' => $job->title]) }}</caption>
                <thead class="bg-zinc-50 text-left text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Email') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Applied') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($this->applications as $application)
                        <tr
                            wire:key="application-{{ $application->id }}"
                            data-test="application-row-{{ $application->id }}"
                            @class(['text-zinc-400 dark:text-zinc-500' => $application->isWithdrawn()])
                        >
                            <td class="px-4 py-3 font-medium">
                                <a
                                    href="{{ route('employer.applications.show', $application) }}"
                                    class="underline decoration-zinc-300 underline-offset-4 hover:decoration-zinc-500"
                                    wire:navigate
                                >
                                    {{ $application->candidate->name }}
                                </a>
                            </td>
                            <td class="px-4 py-3">{{ $application->candidate->email }}</td>
                            <td class="px-4 py-3">{{ $application->created_at?->toFormattedDateString() }}</td>
                            <td class="px-4 py-3" data-test="application-{{ $application->id }}-status">
                                <div class="flex flex-wrap items-center gap-2">
                                    <flux:badge size="sm" :color="$application->status->color()">{{ $application->status->label() }}</flux:badge>
                                    @if ($application->isWithdrawn())
                                        <flux:badge size="sm" data-test="withdrawn-{{ $application->id }}">{{ __('Withdrawn') }}</flux:badge>
                                    @endif
                                </div>
                                <div class="mt-2">
                                    <x-employer.application-status-form :application="$application" :show-label="false" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
