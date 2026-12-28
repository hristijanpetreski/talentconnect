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
                :onchange="$application->isWithdrawn() ? null : 'this.form.requestSubmit()'"
            >
                @foreach (\App\Enums\ApplicationStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected($selectedStatus === $case->value)>
                        {{ $case->label() }}
                    </option>
                @endforeach
            </flux:select>
        </div>

        @unless ($application->isWithdrawn())
            {{-- Choosing a status submits the form, so the button is only needed without JavaScript. --}}
            <noscript>
                <flux:button type="submit" size="sm">{{ __('Save') }}</flux:button>
            </noscript>
        @endunless
    </div>

    @error('status', 'application-'.$application->id)
        <flux:error :message="$message" data-test="status-error-{{ $application->id }}" />
    @enderror
</form>
