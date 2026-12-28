<?php

use App\Models\Application;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('My applications')] class extends Component {
    use WithPagination;

    /**
     * This candidate's applications, newest first.
     *
     * Archived jobs stay on the list. The public board hides them, but the
     * candidate should still see the application they sent.
     *
     * @return LengthAwarePaginator<int, Application>
     */
    #[Computed]
    public function applications(): LengthAwarePaginator
    {
        $query = $this->candidate()
            ->applications()
            ->with('job.employer')
            ->latest()
            ->orderByDesc('id');

        $applications = $query->paginate(10);

        // The list may have shrunk since this page was opened, so fall back to the last page.
        if ($applications->currentPage() > $applications->lastPage()) {
            $this->setPage($applications->lastPage());

            $applications = $query->paginate(10);
        }

        return $applications;
    }

    private function candidate(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="space-y-1">
        <flux:heading size="xl" level="1">{{ __('My applications') }}</flux:heading>
        <flux:text>{{ __('Jobs you have applied for.') }}</flux:text>
    </div>

    @if (is_string(session('status')) && session('status') !== '')
        <flux:callout variant="success" icon="check-circle" :text="session('status')" data-test="status-message" />
    @endif

    @if ($this->applications->isEmpty())
        <x-empty-state :heading="__('You have not applied for a job yet.')">
            <flux:button :href="route('jobs.index')" variant="primary" wire:navigate>
                {{ __('Browse jobs') }}
            </flux:button>
        </x-empty-state>
    @else
        <flux:table :paginate="$this->applications->hasPages() ? $this->applications : null">
            <caption class="sr-only">{{ __('Your applications') }}</caption>
            <flux:table.columns>
                <flux:table.column scope="col">{{ __('Job') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Company') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Date') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Status') }}</flux:table.column>
                <flux:table.column scope="col">{{ __('Actions') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($this->applications as $application)
                    <flux:table.row wire:key="application-{{ $application->id }}" data-test="application-row-{{ $application->id }}">
                        <flux:table.cell variant="strong">
                            @if ($application->job?->isOpen())
                                <flux:link :href="route('jobs.show', $application->job)" :accent="false" wire:navigate>{{ $application->job->title }}</flux:link>
                            @else
                                {{ $application->job?->title }}
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>{{ $application->job?->companyName() }}</flux:table.cell>
                        <flux:table.cell>{{ $application->created_at?->toFormattedDateString() }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex flex-wrap items-center gap-2" data-test="application-{{ $application->id }}-status">
                                <flux:badge size="sm" :color="$application->status->color()">{{ $application->status->label() }}</flux:badge>
                                @if ($application->isWithdrawn())
                                    <flux:badge size="sm" data-test="withdrawn-{{ $application->id }}">{{ __('Withdrawn') }}</flux:badge>
                                @endif
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center gap-2">
                                <flux:button :href="route('applications.cv', $application)" size="sm" variant="ghost">
                                    {{ __('Download CV') }}
                                </flux:button>
                                @if ($application->canBeWithdrawn() && ! $application->isWithdrawn())
                                    <flux:modal.trigger name="withdraw-application-{{ $application->id }}">
                                        <flux:button size="sm" variant="ghost" data-test="withdraw-{{ $application->id }}">
                                            {{ __('Withdraw') }}
                                        </flux:button>
                                    </flux:modal.trigger>
                                @endif
                            </div>

                            @if ($application->canBeWithdrawn() && ! $application->isWithdrawn())
                                <flux:modal name="withdraw-application-{{ $application->id }}" class="max-w-lg">
                                    <form method="POST" action="{{ route('applications.withdraw', $application) }}" class="space-y-6">
                                        @csrf
                                        @method('PATCH')

                                        <div>
                                            <flux:heading size="lg">{{ __('Withdraw this application?') }}</flux:heading>

                                            <flux:subheading>
                                                {{ __('Your application for :job will be marked as withdrawn. You cannot apply for this job again.', ['job' => $application->job?->title]) }}
                                            </flux:subheading>
                                        </div>

                                        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
                                            <flux:modal.close>
                                                <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                                            </flux:modal.close>

                                            <flux:button variant="danger" type="submit" data-test="confirm-withdraw-{{ $application->id }}">
                                                {{ __('Withdraw') }}
                                            </flux:button>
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
