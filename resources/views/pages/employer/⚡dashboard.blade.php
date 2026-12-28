<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Employer dashboard')] class extends Component {
    use WithPagination;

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
     * @return LengthAwarePaginator<int, Job>
     */
    #[Computed]
    public function jobs(): LengthAwarePaginator
    {
        $query = $this->employer()->jobs()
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
            $query->onlyTrashed();
        }

        $jobs = $query->paginate(10);

        // The list may have shrunk since this page was opened, so fall back to the last page.
        if ($jobs->currentPage() > $jobs->lastPage()) {
            $this->setPage($jobs->lastPage());

            $jobs = $query->paginate(10);
        }

        return $jobs;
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
        <flux:card size="sm">
            <flux:text>{{ __('Open jobs') }}</flux:text>
            <p class="mt-1 text-2xl font-semibold" data-test="open-jobs">{{ $this->stats['open'] }}</p>
        </flux:card>
        <flux:card size="sm">
            <flux:text>{{ __('Closed jobs') }}</flux:text>
            <p class="mt-1 text-2xl font-semibold" data-test="closed-jobs">{{ $this->stats['closed'] }}</p>
        </flux:card>
        <flux:card size="sm">
            <flux:text>{{ __('Applicants') }}</flux:text>
            <p class="mt-1 text-2xl font-semibold" data-test="applicants">{{ $this->stats['applicants'] }}</p>
        </flux:card>
        <flux:card size="sm">
            <flux:text>{{ __('New applicants') }}</flux:text>
            <p class="mt-1 text-2xl font-semibold" data-test="new-applicants">{{ $this->stats['newApplicants'] }}</p>
        </flux:card>
    </div>

    <flux:text>{{ __('Withdrawn applications are excluded.') }}</flux:text>

    <x-segmented-nav aria-label="{{ __('Filter jobs') }}">
        <x-segmented-nav.item icon="briefcase" :href="route('employer.dashboard')" :current="$this->filter !== 'archived'" wire:navigate>
            {{ __('Active') }}
        </x-segmented-nav.item>
        <x-segmented-nav.item icon="archive-box" :href="route('employer.dashboard', ['filter' => 'archived'])" :current="$this->filter === 'archived'" wire:navigate>
            {{ __('Archived') }}
        </x-segmented-nav.item>
    </x-segmented-nav>

    @if ($this->jobs->isEmpty())
        <x-empty-state :heading="$this->filter === 'archived' ? __('No archived jobs.') : __('You have not posted a job yet.')" />
    @else
        <flux:table :paginate="$this->jobs->hasPages() ? $this->jobs : null">
            <caption class="sr-only">
                {{ $this->filter === 'archived' ? __('Archived jobs') : __('Your jobs') }}
            </caption>
            <flux:table.columns>
                <flux:table.column scope="col">{{ __('Title') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Status') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Views') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Applicants') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('New applicants') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Posted') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($this->jobs as $job)
                    <flux:table.row wire:key="employer-job-{{ $job->id }}" data-test="job-row-{{ $job->id }}">
                        <flux:table.cell variant="strong">{{ $job->title }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="! $job->trashed() && $job->closed_at === null ? 'green' : 'zinc'">
                                <span data-test="job-{{ $job->id }}-status">{{ $job->trashed() ? __('Archived') : ($job->closed_at === null ? __('Open') : __('Closed')) }}</span>
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <span data-test="job-{{ $job->id }}-views">{{ $job->views }}</span>
                        </flux:table.cell>
                        <flux:table.cell>
                            <span data-test="job-{{ $job->id }}-applicants">{{ $job->applicants_count }}</span>
                        </flux:table.cell>
                        <flux:table.cell>
                            <span data-test="job-{{ $job->id }}-new-applicants">{{ $job->new_applicants_count }}</span>
                        </flux:table.cell>
                        <flux:table.cell>{{ $job->created_at?->toFormattedDateString() }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($this->filter === 'archived')
                                <form method="POST" action="{{ route('employer.jobs.restore', $job) }}">
                                    @csrf
                                    @method('PATCH')
                                    <flux:button type="submit" size="sm">{{ __('Restore') }}</flux:button>
                                </form>
                            @else
                                <div class="flex items-center gap-2">
                                    <flux:button :href="route('employer.applications.index', $job)" size="sm" wire:navigate>
                                        {{ __('Applicants') }}
                                    </flux:button>

                                    <flux:dropdown align="end">
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            icon="ellipsis-horizontal"
                                            :aria-label="__('More actions for :job', ['job' => $job->title])"
                                        />

                                        <flux:menu>
                                            <flux:menu.item :href="route('employer.jobs.edit', $job)" icon="pencil-square" wire:navigate>
                                                {{ __('Edit') }}
                                            </flux:menu.item>

                                            @if ($job->closed_at === null)
                                                <form method="POST" action="{{ route('employer.jobs.close', $job) }}" class="w-full">
                                                    @csrf
                                                    @method('PATCH')
                                                    <flux:menu.item as="button" type="submit" icon="lock-closed" class="w-full cursor-pointer">
                                                        {{ __('Close') }}
                                                    </flux:menu.item>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('employer.jobs.reopen', $job) }}" class="w-full">
                                                    @csrf
                                                    @method('PATCH')
                                                    <flux:menu.item as="button" type="submit" icon="lock-open" class="w-full cursor-pointer">
                                                        {{ __('Reopen') }}
                                                    </flux:menu.item>
                                                </form>
                                            @endif

                                            <flux:menu.separator />

                                            <flux:modal.trigger :name="'archive-job-'.$job->id">
                                                <flux:menu.item as="button" variant="danger" icon="archive-box" class="cursor-pointer">
                                                    {{ __('Archive') }}
                                                </flux:menu.item>
                                            </flux:modal.trigger>
                                        </flux:menu>
                                    </flux:dropdown>
                                </div>

                                <flux:modal :name="'archive-job-'.$job->id" class="max-w-lg">
                                    <form method="POST" action="{{ route('employer.jobs.archive', $job) }}" class="space-y-6">
                                        @csrf
                                        @method('DELETE')

                                        <div>
                                            <flux:heading size="lg">{{ __('Archive this job?') }}</flux:heading>

                                            <flux:subheading>
                                                {{ __(':job will be removed from the job board and your active list. You can restore it from the archived list.', ['job' => $job->title]) }}
                                            </flux:subheading>
                                        </div>

                                        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
                                            <flux:modal.close>
                                                <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                                            </flux:modal.close>

                                            <flux:button variant="danger" type="submit">{{ __('Archive') }}</flux:button>
                                        </div>
                                    </form>
                                </flux:modal>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    @endif
</div>
