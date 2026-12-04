<?php

use App\Enums\EmploymentType;
use App\Models\Job;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public ?Job $job = null;

    public function mount(?Job $job = null): void
    {
        if ($job instanceof Job) {
            $this->authorize('edit', $job);
        }

        $this->job = $job;
    }

    public function rendering(View $view): void
    {
        $view->title($this->job instanceof Job ? __('Edit job') : __('Post a job'));
    }

    /**
     * Categories offered on the form.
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

    /**
     * Employment types offered on the form.
     *
     * @return list<EmploymentType>
     */
    #[Computed]
    public function employmentTypes(): array
    {
        return EmploymentType::cases();
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="space-y-1">
        <flux:heading size="xl" level="1">
            {{ $job instanceof \App\Models\Job ? __('Edit job') : __('Post a job') }}
        </flux:heading>
        <flux:text>
            {{ $job instanceof \App\Models\Job ? __('Update this posting.') : __('Share a new opening.') }}
        </flux:text>
    </div>

    @if (is_string(session('status')) && session('status') !== '')
        <flux:callout variant="success" icon="check-circle" :text="session('status')" data-test="status-message" />
    @endif

    <form
        method="POST"
        action="{{ $job instanceof \App\Models\Job ? route('employer.jobs.update', $job) : route('employer.jobs.store') }}"
        class="max-w-2xl space-y-6"
    >
        @csrf
        @if ($job instanceof \App\Models\Job)
            @method('PUT')
        @endif

        <flux:input
            name="title"
            :label="__('Title')"
            :value="old('title', $job?->title)"
            type="text"
            required
            autofocus
            maxlength="150"
        />

        <flux:textarea
            name="description"
            :label="__('Description')"
            required
            rows="8"
        >{{ old('description', $job?->description) }}</flux:textarea>

        <flux:input
            name="location"
            :label="__('Location')"
            :value="old('location', $job?->location)"
            type="text"
            required
            maxlength="100"
        />

        <flux:select name="category" :label="__('Category')" required>
            <option value="" @selected(old('category', $job?->category) === null || old('category', $job?->category) === '')>
                {{ __('Choose a category') }}
            </option>
            @foreach ($this->categories as $category)
                <option value="{{ $category }}" @selected(old('category', $job?->category) === $category)>{{ $category }}</option>
            @endforeach
        </flux:select>

        <flux:select name="employment_type" :label="__('Employment type')" required>
            <option value="" @selected(old('employment_type', $job?->employment_type?->value) === null || old('employment_type', $job?->employment_type?->value) === '')>
                {{ __('Choose a type') }}
            </option>
            @foreach ($this->employmentTypes as $type)
                <option value="{{ $type->value }}" @selected(old('employment_type', $job?->employment_type?->value) === $type->value)>
                    {{ $type->label() }}
                </option>
            @endforeach
        </flux:select>

        <flux:input
            name="salary"
            :label="__('Salary')"
            :description="__('Optional. For example, 40.000–60.000 MKD.')"
            :value="old('salary', $job?->salary)"
            type="text"
            maxlength="100"
        />

        <div class="flex flex-wrap items-center gap-3">
            <flux:button type="submit" variant="primary">
                {{ $job instanceof \App\Models\Job ? __('Save changes') : __('Post job') }}
            </flux:button>
            <flux:button :href="route('employer.dashboard')" variant="ghost" wire:navigate>
                {{ __('Cancel') }}
            </flux:button>
        </div>
    </form>
</div>
