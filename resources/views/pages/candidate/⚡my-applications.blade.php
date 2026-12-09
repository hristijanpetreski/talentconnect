<?php

use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('My applications')] class extends Component {
    /**
     * This candidate's applications, newest first.
     *
     * Archived jobs stay on the list. The public board hides them, but the
     * candidate should still see the application they sent.
     *
     * @return Collection<int, Application>
     */
    #[Computed]
    public function applications(): Collection
    {
        return $this->candidate()
            ->applications()
            ->with('job.employer')
            ->latest()
            ->orderByDesc('id')
            ->get();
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
        <div class="rounded-xl border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-600">
            <flux:heading level="2" size="lg">{{ __('You have not applied for a job yet.') }}</flux:heading>
            <flux:button :href="route('jobs.index')" variant="primary" class="mt-4" wire:navigate>
                {{ __('Browse jobs') }}
            </flux:button>
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full text-sm">
                <caption class="sr-only">{{ __('Your applications') }}</caption>
                <thead class="bg-zinc-50 text-left text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Job') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Company') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Date') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                        <th scope="col" class="px-4 py-3 font-medium">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach ($this->applications as $application)
                        <tr wire:key="application-{{ $application->id }}" data-test="application-row-{{ $application->id }}">
                            <td class="px-4 py-3 font-medium">
                                @if ($application->job?->isOpen())
                                    <a href="{{ route('jobs.show', $application->job) }}" class="underline decoration-zinc-300 underline-offset-4 hover:decoration-zinc-500" wire:navigate>
                                        {{ $application->job->title }}
                                    </a>
                                @else
                                    {{ $application->job?->title }}
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $application->job?->companyName() }}</td>
                            <td class="px-4 py-3">{{ $application->created_at?->toFormattedDateString() }}</td>
                            <td class="px-4 py-3" data-test="application-{{ $application->id }}-status">
                                <div class="flex flex-wrap items-center gap-2">
                                    <flux:badge size="sm" :color="$application->status->color()">{{ $application->status->label() }}</flux:badge>
                                    @if ($application->isWithdrawn())
                                        <flux:badge size="sm" data-test="withdrawn-{{ $application->id }}">{{ __('Withdrawn') }}</flux:badge>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <flux:button :href="route('applications.cv', $application)" size="sm" variant="ghost">
                                        {{ __('Download CV') }}
                                    </flux:button>
                                    @if ($application->canBeWithdrawn() && ! $application->isWithdrawn())
                                        <form
                                            method="POST"
                                            action="{{ route('applications.withdraw', $application) }}"
                                            onsubmit="return confirm(@js(__('Withdraw this application?')))"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <flux:button type="submit" size="sm" variant="ghost" data-test="withdraw-{{ $application->id }}">
                                                {{ __('Withdraw') }}
                                            </flux:button>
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
