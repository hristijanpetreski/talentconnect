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
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:text>{{ __('Applications') }}</flux:text>
            <p class="mt-1 text-2xl font-semibold" data-test="application-count">{{ $this->applicationCount }}</p>
        </div>
    </div>

    <flux:text>{{ __('Including withdrawn applications.') }}</flux:text>

    <section class="space-y-3">
        <flux:heading level="2" size="lg">{{ __('Recent applications') }}</flux:heading>

        @if ($this->recentApplications->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-600" data-test="applications-empty">
                <flux:heading level="3" size="lg">{{ __('You have not applied yet.') }}</flux:heading>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
                <table class="min-w-full text-sm">
                    <caption class="sr-only">{{ __('Your recent applications') }}</caption>
                    <thead class="bg-zinc-50 text-left text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Job') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Company') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Applied') }}</th>
                            <th scope="col" class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($this->recentApplications as $application)
                            <tr wire:key="application-{{ $application->id }}" data-test="application-{{ $application->id }}">
                                <td class="px-4 py-3 font-medium">{{ $application->job->title }}</td>
                                <td class="px-4 py-3">{{ $application->job->companyName() }}</td>
                                <td class="px-4 py-3">{{ $application->created_at?->toFormattedDateString() }}</td>
                                <td class="px-4 py-3" data-test="application-{{ $application->id }}-status">
                                    @if ($application->isWithdrawn())
                                        <flux:badge size="sm">{{ __('Withdrawn') }}</flux:badge>
                                    @else
                                        <flux:badge size="sm" :color="$application->status->color()">{{ $application->status->label() }}</flux:badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="space-y-3">
        <flux:heading level="2" size="lg">{{ __('Suggested jobs') }}</flux:heading>

        @if ($this->suggestedJobs->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-600" data-test="suggestions-empty">
                <flux:heading level="3" size="lg">{{ __('No open jobs to suggest.') }}</flux:heading>
            </div>
        @else
            <ul class="space-y-4">
                @foreach ($this->suggestedJobs as $job)
                    <li wire:key="suggested-job-{{ $job->id }}" data-test="suggested-job-{{ $job->id }}" class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <flux:heading level="3" size="lg">
                                    <a href="{{ route('jobs.show', $job) }}" class="hover:underline">
                                        {{ $job->title }}
                                    </a>
                                </flux:heading>
                                <flux:text>{{ $job->companyName() }}</flux:text>
                            </div>

                            <flux:text>{{ $job->created_at?->toFormattedDateString() }}</flux:text>
                        </div>

                        <flux:text class="mt-3">{{ $job->category }}</flux:text>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
