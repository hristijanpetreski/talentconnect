@props([
    'application',
    'showLabel' => true,
])

@php
    $submittedId = old('application_id');
    $isSubmittedRow = (is_string($submittedId) || is_int($submittedId))
        && (string) $submittedId === (string) $application->id;
    $selectedStatus = $isSubmittedRow
        ? (string) old('status', $application->status->value)
        : $application->status->value;

    // Moving to shortlisted emails the candidate, so that choice is confirmed before it is saved.
    $shortlisted = \App\Enums\ApplicationStatus::Shortlisted;
    $confirmsShortlist = ! $application->isWithdrawn() && $application->status !== $shortlisted;
    $modalName = 'shortlist-application-'.$application->id;

    $onChange = match (true) {
        $application->isWithdrawn() => null,
        $confirmsShortlist => "this.value === '{$shortlisted->value}' ? Flux.modal('{$modalName}').show() : this.form.requestSubmit()",
        default => 'this.form.requestSubmit()',
    };
@endphp

<form
    method="POST"
    action="{{ route('employer.applications.status', $application) }}"
    data-test="status-form-{{ $application->id }}"
>
    @csrf
    @method('PATCH')
    <input type="hidden" name="application_id" value="{{ $application->id }}">

    <div class="flex flex-wrap items-end gap-2">
        <div class="min-w-36">
            <flux:select
                name="status"
                size="sm"
                :label="$showLabel ? __('Status') : null"
                aria-label="{{ __('Status') }}"
                data-test="status-select-{{ $application->id }}"
                :disabled="$application->isWithdrawn()"
                :invalid="$errors->getBag('application-'.$application->id)->has('status')"
                :onchange="$onChange"
            >
                @foreach (\App\Enums\ApplicationStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected($selectedStatus === $case->value)>
                        {{ $case->label() }}
                    </option>
                @endforeach
            </flux:select>
        </div>

        @unless ($application->isWithdrawn())
            {{-- Choosing a status submits the form or opens the modal, so the button is only needed without JavaScript. --}}
            <noscript>
                <flux:button type="submit" size="sm">{{ __('Save') }}</flux:button>
            </noscript>
        @endunless
    </div>

    @error('status', 'application-'.$application->id)
        <flux:error :message="$message" data-test="status-error-{{ $application->id }}" />
    @enderror

    @if ($confirmsShortlist)
        {{-- Closing without confirming puts the select back to the saved status. --}}
        <flux:modal :name="$modalName" class="max-w-lg" x-on:close="$el.closest('form').reset()">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Shortlist this candidate?') }}</flux:heading>

                    <flux:subheading>
                        {{ __(':name will be emailed that they were shortlisted for :job. The email cannot be taken back.', ['name' => $application->candidate->name, 'job' => $application->job->title]) }}
                    </flux:subheading>
                </div>

                <div class="flex justify-end space-x-2 rtl:space-x-reverse">
                    <flux:modal.close>
                        <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>

                    <flux:button variant="primary" type="submit" data-test="confirm-shortlist-{{ $application->id }}">
                        {{ __('Shortlist') }}
                    </flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</form>
