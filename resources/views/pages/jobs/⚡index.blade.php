<?php

use App\Models\Job;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app')] #[Title('Jobs')] class extends Component {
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
            icon="magnifying-glass"
            clearable
            input:class="[&::-webkit-search-cancel-button]:hidden"
        />

        <flux:input
            wire:model.live.debounce.300ms="location"
            :label="__('Location')"
            type="search"
            placeholder="{{ __('City or remote') }}"
            icon="map-pin"
            clearable
            input:class="[&::-webkit-search-cancel-button]:hidden"
        />

        <flux:select wire:model.live="category" :label="__('Category')">
            <flux:select.option value="">{{ __('All categories') }}</flux:select.option>
            @foreach ($this->categories as $name)
                <flux:select.option :value="$name">{{ $name }}</flux:select.option>
            @endforeach
        </flux:select>
    </form>

    @if ($this->jobs->isNotEmpty())
        <ul wire:key="jobs-list" class="space-y-4">
            @foreach ($this->jobs as $job)
                <li wire:key="job-{{ $job->id }}">
                    <flux:card>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="space-y-1">
                                <flux:heading level="2" size="lg">
                                    <flux:link :href="route('jobs.show', $job)" variant="ghost" :accent="false">{{ $job->title }}</flux:link>
                                </flux:heading>
                                <flux:text>{{ $job->companyName() }}</flux:text>
                            </div>

                            <flux:text>{{ $job->created_at?->toFormattedDateString() }}</flux:text>
                        </div>

                        <flux:text class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span>{{ $job->location }}</span>
                            <span aria-hidden="true">·</span>
                            <span>{{ $job->category }}</span>
                            <span aria-hidden="true">·</span>
                            <span>{{ $job->employment_type->label() }}</span>
                            @if (filled($job->salary))
                                <span aria-hidden="true">·</span>
                                <span>{{ $job->salary }}</span>
                            @endif
                        </flux:text>
                    </flux:card>
                </li>
            @endforeach
        </ul>
    @else
        <x-empty-state
            wire:key="jobs-empty"
            :heading="__('No open jobs match your search.')"
            :text="__('Try a different keyword, location, or category.')"
        />
    @endif

    @if ($this->jobs->hasPages())
        <flux:pagination :paginator="$this->jobs" />
    @endif
</div>
