<?php

use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Candidate dashboard')] class extends Component {
    /**
     * How many applications this candidate has created, including withdrawn ones.
     */
    #[Computed]
    public function applicationCount(): int
    {
        return $this->candidate()->applications()->count();
    }

    /**
     * The three most recently created applications.
     *
     * @return Collection<int, Application>
     */
    #[Computed]
    public function recentApplications(): Collection
    {
        return $this->candidate()->recentApplications();
    }

    /**
     * Up to five open jobs to suggest.
     *
     * @return Collection<int, Job>
     */
    #[Computed]
    public function suggestedJobs(): Collection
    {
        return $this->candidate()->suggestedJobs();
    }

    private function candidate(): User
    {
        $user = auth()->user();

        // Auth and role:candidate middleware already guard this page.
        assert($user instanceof User);

        return $user;
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="space-y-1">
        <flux:heading size="xl" level="1">{{ __('Candidate dashboard') }}</flux:heading>
        <flux:text>{{ __('Your applications and open jobs you might like.') }}</flux:text>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <flux:card size="sm">
            <flux:text>{{ __('Applications') }}</flux:text>
            <p class="mt-1 text-2xl font-semibold" data-test="application-count">{{ $this->applicationCount }}</p>
        </flux:card>
    </div>

    <flux:text>{{ __('Including withdrawn applications.') }}</flux:text>

    <section class="space-y-3">
        <flux:heading level="2" size="lg">{{ __('Recent applications') }}</flux:heading>

        @if ($this->recentApplications->isEmpty())
            <x-empty-state :heading="__('You have not applied yet.')" level="3" data-test="applications-empty" />
        @else
            <flux:table>
                <caption class="sr-only">{{ __('Your recent applications') }}</caption>
                <flux:table.columns>
                    <flux:table.column scope="col">{{ __('Job') }}</flux:table.column>
                    <flux:table.column scope="col">{{ __('Company') }}</flux:table.column>
                    <flux:table.column scope="col">{{ __('Applied') }}</flux:table.column>
                    <flux:table.column scope="col">{{ __('Status') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($this->recentApplications as $application)
                        <flux:table.row wire:key="application-{{ $application->id }}" data-test="application-{{ $application->id }}">
                            <flux:table.cell variant="strong">{{ $application->job->title }}</flux:table.cell>
                            <flux:table.cell>{{ $application->job->companyName() }}</flux:table.cell>
                            <flux:table.cell>{{ $application->created_at?->toFormattedDateString() }}</flux:table.cell>
                            <flux:table.cell>
                                <div data-test="application-{{ $application->id }}-status">
                                    @if ($application->isWithdrawn())
                                        <flux:badge size="sm">{{ __('Withdrawn') }}</flux:badge>
                                    @else
                                        <flux:badge size="sm" :color="$application->status->color()">{{ $application->status->label() }}</flux:badge>
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </section>

    <section class="space-y-3">
        <flux:heading level="2" size="lg">{{ __('Suggested jobs') }}</flux:heading>

        @if ($this->suggestedJobs->isEmpty())
            <x-empty-state :heading="__('No open jobs to suggest.')" level="3" data-test="suggestions-empty" />
        @else
            <ul class="space-y-4">
                @foreach ($this->suggestedJobs as $job)
                    <li wire:key="suggested-job-{{ $job->id }}" data-test="suggested-job-{{ $job->id }}">
                        <flux:card>
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <flux:heading level="3" size="lg">
                                        <flux:link :href="route('jobs.show', $job)" variant="ghost" :accent="false">{{ $job->title }}</flux:link>
                                    </flux:heading>
                                    <flux:text>{{ $job->companyName() }}</flux:text>
                                </div>

                                <flux:text>{{ $job->created_at?->toFormattedDateString() }}</flux:text>
                            </div>

                            <flux:text class="mt-3">{{ $job->category }}</flux:text>
                        </flux:card>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
