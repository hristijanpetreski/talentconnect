<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Applicants')] class extends Component {
    use WithPagination;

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
     * @return LengthAwarePaginator<int, Application>
     */
    #[Computed]
    public function applications(): LengthAwarePaginator
    {
        $query = $this->job->applications()
            ->with(['candidate', 'job'])
            ->latest()
            ->orderByDesc('id');
        $status = $this->selectedStatus;

        if ($status instanceof ApplicationStatus) {
            $query->ofStatus($status);
        }

        $applications = $query->paginate(10);

        // The list may have shrunk since this page was opened, so fall back to the last page.
        if ($applications->currentPage() > $applications->lastPage()) {
            $this->setPage($applications->lastPage());

            $applications = $query->paginate(10);
        }

        return $applications;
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
    <div>
        <flux:button :href="route('employer.dashboard')" size="sm" variant="ghost" icon="arrow-left" inset="left" wire:navigate>
            {{ __('Back to dashboard') }}
        </flux:button>
    </div>

    <div class="space-y-1">
        <flux:heading size="xl" level="1">{{ __('Applicants') }}</flux:heading>
        <flux:text>{{ $job->title }}</flux:text>
    </div>

    @if (is_string(session('status')) && session('status') !== '')
        <flux:callout variant="success" icon="check-circle" :text="session('status')" data-test="status-message" />
    @endif

    <x-segmented-nav aria-label="{{ __('Filter by status') }}">
        <x-segmented-nav.item icon="users" :href="route('employer.applications.index', $job)" :current="$this->selectedStatus === null" wire:navigate>
            {{ __('All') }}
        </x-segmented-nav.item>
        @foreach (ApplicationStatus::cases() as $case)
            <x-segmented-nav.item
                :icon="$case->icon()"
                :href="route('employer.applications.index', ['job' => $job, 'status' => $case->value])"
                :current="$this->selectedStatus === $case"
                wire:navigate
            >
                {{ $case->label() }}
            </x-segmented-nav.item>
        @endforeach
    </x-segmented-nav>

    @if ($this->applications->isEmpty())
        <x-empty-state
            :heading="$this->selectedStatus instanceof ApplicationStatus ? __('No applicants with this status.') : __('No one has applied yet.')"
            data-test="applicants-empty"
        />
    @else
        <flux:table :paginate="$this->applications->hasPages() ? $this->applications : null">
            <caption class="sr-only">{{ __('Applicants for :job', ['job' => $job->title]) }}</caption>
            <flux:table.columns>
                <flux:table.column scope="col">{{ __('Name') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Email') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Applied') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Status') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($this->applications as $application)
                    {{-- Flux cells and links set their own colour, so withdrawn rows make them inherit the muted one. --}}
                    <flux:table.row
                        wire:key="application-{{ $application->id }}"
                        data-test="application-row-{{ $application->id }}"
                        :class="$application->isWithdrawn() ? 'text-zinc-400 dark:text-zinc-500 [&>td]:text-inherit [&_a]:text-inherit' : ''"
                    >
                        <flux:table.cell variant="strong">
                            <flux:link :href="route('employer.applications.show', $application)" wire:navigate>{{ $application->candidate->name }}</flux:link>
                        </flux:table.cell>
                        <flux:table.cell>{{ $application->candidate->email }}</flux:table.cell>
                        <flux:table.cell>{{ $application->created_at?->toFormattedDateString() }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-2" data-test="application-{{ $application->id }}-status">
                                <x-employer.application-status-form :application="$application" :show-label="false" />
                                @if ($application->isWithdrawn())
                                    <flux:badge size="sm" data-test="withdrawn-{{ $application->id }}">{{ __('Withdrawn') }}</flux:badge>
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</div>
