<?php

use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component {
    public Job $job;

    public function mount(Job $job): void
    {
        abort_unless($job->isOpen(), 404);

        $this->job = $job->load('employer');

        $viewer = auth()->user();

        $this->job->recordPublicView($viewer instanceof User ? $viewer : null);
    }

    /**
     * The owner may edit this posting. Guests, candidates, and other employers may not.
     */
    #[Computed]
    public function canEdit(): bool
    {
        $viewer = auth()->user();

        return $viewer instanceof User && $viewer->can('edit', $this->job);
    }

    /**
     * The signed-in candidate's application for this job, including a withdrawn one.
     */
    #[Computed]
    public function existingApplication(): ?Application
    {
        $viewer = auth()->user();

        if (! $viewer instanceof User || ! $viewer->isCandidate()) {
            return null;
        }

        return $viewer->applications()->whereBelongsTo($this->job)->first();
    }

    /**
     * Whether the signed-in candidate has a CV row.
     *
     * The apply action also checks that the private file is still there.
     */
    #[Computed]
    public function hasCv(): bool
    {
        $viewer = auth()->user();

        if (! $viewer instanceof User || ! $viewer->isCandidate()) {
            return false;
        }

        return $viewer->cv()->exists();
    }

    #[Computed]
    public function appliedOn(): ?string
    {
        return $this->existingApplication?->created_at?->toFormattedDateString();
    }

    public function rendering(View $view): void
    {
        $view->title($this->job->title);
    }
}; ?>

<div class="space-y-8">
    <div>
        <flux:button :href="route('jobs.index')" size="sm" variant="ghost" icon="arrow-left" inset="left">
            {{ __('Back to jobs') }}
        </flux:button>
    </div>

    <header class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-2">
            <flux:heading level="1" size="xl">{{ $job->title }}</flux:heading>
            <flux:text size="lg">{{ $job->companyName() }}</flux:text>
        </div>

        @if ($this->canEdit)
            <flux:button :href="route('employer.jobs.edit', $job)" data-test="edit-job" size="sm">
                {{ __('Edit') }}
            </flux:button>
        @endif
    </header>

    <flux:card>
        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt><flux:text>{{ __('Location') }}</flux:text></dt>
                <dd class="mt-1"><flux:text variant="strong">{{ $job->location }}</flux:text></dd>
            </div>
            <div>
                <dt><flux:text>{{ __('Category') }}</flux:text></dt>
                <dd class="mt-1"><flux:text variant="strong">{{ $job->category }}</flux:text></dd>
            </div>
            <div>
                <dt><flux:text>{{ __('Type') }}</flux:text></dt>
                <dd class="mt-1"><flux:text variant="strong">{{ $job->employment_type->label() }}</flux:text></dd>
            </div>
            <div>
                <dt><flux:text>{{ __('Salary') }}</flux:text></dt>
                <dd class="mt-1"><flux:text variant="strong">{{ filled($job->salary) ? $job->salary : __('Not listed') }}</flux:text></dd>
            </div>
            <div>
                <dt><flux:text>{{ __('Posted') }}</flux:text></dt>
                <dd class="mt-1"><flux:text variant="strong">{{ $job->created_at?->toFormattedDateString() }}</flux:text></dd>
            </div>
        </dl>
    </flux:card>

    <div class="max-w-3xl whitespace-pre-line leading-relaxed">{{ $job->description }}</div>

    @unless (auth()->check() && auth()->user()->isEmployer())
        <flux:card class="max-w-xl space-y-4" data-test="apply-panel">
            @if (is_string(session('status')) && session('status') !== '')
                <flux:callout variant="success" icon="check-circle" :text="session('status')" data-test="status-message" />
            @endif

            @guest
                <flux:button :href="route('login')" variant="primary" data-test="login-to-apply">
                    {{ __('Log in to apply') }}
                </flux:button>
            @else
                @if ($this->existingApplication)
                    <flux:text data-test="already-applied">
                        {{ __('You applied on :date', ['date' => $this->appliedOn]) }}
                    </flux:text>
                @elseif (! $this->hasCv)
                    <flux:text data-test="cv-required">
                        {{ __('Upload a CV on your profile before you apply.') }}
                    </flux:text>
                    <flux:button :href="route('profile.edit')" variant="primary" data-test="apply-link">
                        {{ __('Apply') }}
                    </flux:button>
                @else
                    <form method="POST" action="{{ route('applications.store', $job) }}" class="space-y-4" data-test="apply-form">
                        @csrf

                        <flux:textarea
                            name="cover_letter"
                            :label="__('Cover letter')"
                            :description="__('Optional.')"
                            rows="5"
                            maxlength="5000"
                        >{{ old('cover_letter') }}</flux:textarea>

                        @error('job_id')
                            <flux:callout variant="danger" icon="x-circle" :text="$message" data-test="apply-error" />
                        @enderror

                        @error('cv')
                            <flux:callout variant="danger" icon="x-circle" :text="$message" data-test="apply-error" />
                        @enderror

                        <flux:button type="submit" variant="primary" data-test="apply-submit">
                            {{ __('Apply') }}
                        </flux:button>
                    </form>
                @endif
            @endguest
        </flux:card>
    @endunless
</div>
