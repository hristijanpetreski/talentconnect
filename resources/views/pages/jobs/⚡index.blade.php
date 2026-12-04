<?php

use App\Models\Job;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::public')] #[Title('Jobs')] class extends Component {
    use WithPagination;

    #[Url(except: '')]
    public string $keyword = '';

    #[Url(except: '')]
    public string $location = '';

    #[Url(except: '')]
    public string $category = '';

    public function updatedKeyword(): void
    {
        $this->resetPage();
    }

    public function updatedLocation(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    /**
     * Open jobs for the current filters, newest first.
     *
     * @return LengthAwarePaginator<int, Job>
     */
    #[Computed]
    public function jobs(): LengthAwarePaginator
    {
        return Job::query()
            ->with('employer')
            ->open()
            ->matching($this->keyword, $this->location, $this->category)
            ->latest()
            ->orderByDesc('id')
            ->paginate(10);
    }

    /**
     * Categories offered in the filter.
     *
     * @return list<string>
     */
    #[Computed]
    public function categories(): array
    {
        $categories = config('talentconnect.categories');

        if (! is_array($categories)) {
            return [];
        }

        return array_values(array_filter($categories, is_string(...)));
    }
}; ?>

<div class="space-y-8">
    <div class="space-y-2">
        <flux:heading level="1" size="xl">{{ __('Jobs') }}</flux:heading>
        <flux:text>{{ __('Browse open roles.') }}</flux:text>
    </div>

    <form class="grid gap-4 md:grid-cols-3">
        <flux:input
            wire:model.live.debounce.300ms="keyword"
            :label="__('Keyword')"
            type="search"
            placeholder="{{ __('Title or description') }}"
        />

        <flux:input
            wire:model.live.debounce.300ms="location"
            :label="__('Location')"
            type="search"
            placeholder="{{ __('City or remote') }}"
        />

        <flux:select wire:model.live="category" :label="__('Category')">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($this->categories as $name)
                <option value="{{ $name }}">{{ $name }}</option>
            @endforeach
        </flux:select>
    </form>

    <ul class="space-y-4">
        @forelse ($this->jobs as $job)
            <li wire:key="job-{{ $job->id }}" class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <flux:heading level="2" size="lg">
                            <a href="{{ route('jobs.show', $job) }}" class="hover:underline">
                                {{ $job->title }}
                            </a>
                        </flux:heading>
                        <flux:text>{{ $job->companyName() }}</flux:text>
                    </div>

                    <flux:text>{{ $job->created_at?->toFormattedDateString() }}</flux:text>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-zinc-600 dark:text-zinc-300">
                    <span>{{ $job->location }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ $job->category }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ $job->employment_type->label() }}</span>
                    @if (filled($job->salary))
                        <span aria-hidden="true">·</span>
                        <span>{{ $job->salary }}</span>
                    @endif
                </div>
            </li>
        @empty
            <li class="rounded-xl border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-600">
                <flux:heading level="2" size="lg">{{ __('No open jobs match your search.') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Try a different keyword, location, or category.') }}</flux:text>
            </li>
        @endforelse
    </ul>

    @if ($this->jobs->hasPages())
        <flux:pagination :paginator="$this->jobs" />
    @endif
</div>
