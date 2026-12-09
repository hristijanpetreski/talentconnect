<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Employer dashboard')] class extends Component {
    #[Url(except: '')]
    public string $filter = '';

    /**
     * Counts for this employer's jobs.
     *
     * Open and closed totals skip archived jobs. Both applicant totals skip
     * withdrawn applications, including a withdrawn row whose status is still new.
     *
     * @return array{open: int, closed: int, applicants: int, newApplicants: int}
     */
    #[Computed]
    public function stats(): array
    {
        $employer = $this->employer();
        $applications = $this->countedApplications($employer);

        return [
            'open' => $employer->jobs()->whereNull('closed_at')->count(),
            'closed' => $employer->jobs()->whereNotNull('closed_at')->count(),
            'applicants' => (clone $applications)->count(),
            'newApplicants' => (clone $applications)->where('status', ApplicationStatus::New)->count(),
        ];
    }

    /**
     * This employer's jobs, newest first, with applicant counts eager-loaded.
     *
     * `?filter=archived` lists soft-deleted jobs. Anything else is the default
     * list, which hides archived jobs.
     *
     * @return Collection<int, Job>
     */
    #[Computed]
    public function jobs(): Collection
    {
        $jobs = $this->employer()->jobs()
            ->withCount([
                'applications as applicants_count' => function (Builder $query): void {
                    $query->whereNull('withdrawn_at');
                },
                'applications as new_applicants_count' => function (Builder $query): void {
                    $query->whereNull('withdrawn_at')->where('status', ApplicationStatus::New);
                },
            ])
            ->latest()
            ->orderByDesc('id');

        if ($this->filter === 'archived') {
            $jobs->onlyTrashed();
        }

        return $jobs->get();
    }

    private function employer(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    /**
     * Applications on this employer's current jobs, excluding withdrawn rows.
     *
     * Archived jobs are excluded with the jobs relation, so restoring a job
     * brings its applicants back into the totals.
     *
     * @return Builder<Application>
     */
    private function countedApplications(User $employer): Builder
    {
        $jobs = $employer->jobs();

        return Application::query()
            ->whereNull('withdrawn_at')
            ->whereIn('job_id', $jobs->select($jobs->getModel()->getQualifiedKeyName()));
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1">
            <flux:heading size="xl" level="1">{{ __('Employer dashboard') }}</flux:heading>
            <flux:text>{{ __('Jobs you have posted.') }}</flux:text>
        </div>

        <flux:button :href="route('employer.jobs.create')" variant="primary" wire:navigate>
            {{ __('Post a job') }}
        </flux:button>
    </div>

    @if (is_string(session('status')) && session('status') !== '')
        <flux:callout variant="success" icon="check-circle" :text="session('status')" data-test="status-message" />
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:text>{{ __('Open jobs') }}</flux:text>
            <p class="mt-1 text-2xl font-semibold" data-test="open-jobs">{{ $this->stats['open'] }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:text>{{ __('Closed jobs') }}</flux:text>
            <p class="mt-1 text-2xl font-semibold" data-test="closed-jobs">{{ $this->stats['closed'] }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:text>{{ __('Applicants') }}</flux:text>
            <p class="mt-1 text-2xl font-semibold" data-test="applicants">{{ $this->stats['applicants'] }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:text>{{ __('New applicants') }}</flux:text>
            <p class="mt-1 text-2xl font-semibold" data-test="new-applicants">{{ $this->stats['newApplicants'] }}</p>
        </div>
    </div>

    <flux:text>{{ __('Withdrawn applications are excluded.') }}</flux:text>

    <div class="flex flex-wrap gap-2">
        <flux:button
            :href="route('employer.dashboard')"
            size="sm"
            :variant="$this->filter === 'archived' ? 'ghost' : 'primary'"
            wire:navigate
        >
            {{ __('Active') }}
        </flux:button>
        <flux:button
            :href="route('employer.dashboard', ['filter' => 'archived'])"
            size="sm"
            :variant="$this->filter === 'archived' ? 'primary' : 'ghost'"
            wire:navigate
        >
            {{ __('Archived') }}
        </flux:button>
    </div>

    @if ($this->jobs->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-600">
            <flux:heading level="2" size="lg">
                {{ $this->filter === 'archived' ? __('No archived jobs.') : __('You have not posted a job yet.') }}
            </flux:heading>
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full text-sm">
                <caption class="sr-only">
                    {{ $this->filter === 'archived' ? __('Archived jobs') : __('Your jobs') }}
                </caption>
                <thead class="bg-zinc-50 text-left text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Title') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Views') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Applicants') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('New applicants') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Posted') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($this->jobs as $job)
                        <tr wire:key="employer-job-{{ $job->id }}" data-test="job-row-{{ $job->id }}">
                            <td class="px-4 py-3 font-medium">{{ $job->title }}</td>
                            <td class="px-4 py-3" data-test="job-{{ $job->id }}-status">{{ $job->closed_at === null ? __('Open') : __('Closed') }}</td>
                            <td class="px-4 py-3" data-test="job-{{ $job->id }}-views">{{ $job->views }}</td>
                            <td class="px-4 py-3" data-test="job-{{ $job->id }}-applicants">{{ $job->applicants_count }}</td>
                            <td class="px-4 py-3" data-test="job-{{ $job->id }}-new-applicants">{{ $job->new_applicants_count }}</td>
                            <td class="px-4 py-3">{{ $job->created_at?->toFormattedDateString() }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($this->filter === 'archived')
                                        <form method="POST" action="{{ route('employer.jobs.restore', $job) }}">
                                            @csrf
                                            @method('PATCH')
                                            <flux:button type="submit" size="sm">{{ __('Restore') }}</flux:button>
                                        </form>
                                    @else
                                        <flux:button :href="route('employer.applications.index', $job)" size="sm" wire:navigate>
                                            {{ __('Applicants') }}
                                        </flux:button>
                                        <flux:button :href="route('employer.jobs.edit', $job)" size="sm" wire:navigate>
                                            {{ __('Edit') }}
                                        </flux:button>

                                        @if ($job->closed_at === null)
                                            <form method="POST" action="{{ route('employer.jobs.close', $job) }}">
                                                @csrf
                                                @method('PATCH')
                                                <flux:button type="submit" size="sm" variant="ghost">{{ __('Close') }}</flux:button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('employer.jobs.reopen', $job) }}">
                                                @csrf
                                                @method('PATCH')
                                                <flux:button type="submit" size="sm" variant="ghost">{{ __('Reopen') }}</flux:button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('employer.jobs.archive', $job) }}" onsubmit="return confirm(@js(__('Archive this job?')))">
                                            @csrf
                                            @method('DELETE')
                                            <flux:button type="submit" size="sm" variant="ghost">{{ __('Archive') }}</flux:button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
