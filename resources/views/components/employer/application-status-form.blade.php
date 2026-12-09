@props([
    'application',
    'showLabel' => true,
])

<form
    method="POST"
    action="{{ route('employer.applications.status', $application) }}"
    data-test="status-form-{{ $application->id }}"
>
    @csrf
    @method('PATCH')

    <div class="flex flex-wrap items-end gap-2">
        <div class="min-w-36">
            @if ($application->isWithdrawn())
                <flux:select
                    name="status"
                    size="sm"
                    disabled
                    :label="$showLabel ? __('Status') : null"
                    aria-label="{{ __('Status') }}"
                    data-test="status-select-{{ $application->id }}"
                >
                    @foreach (\App\Enums\ApplicationStatus::cases() as $case)
                        <option value="{{ $case->value }}" @selected($application->status === $case)>{{ $case->label() }}</option>
                    @endforeach
                </flux:select>
            @else
                <flux:select
                    name="status"
                    size="sm"
                    :label="$showLabel ? __('Status') : null"
                    aria-label="{{ __('Status') }}"
                    data-test="status-select-{{ $application->id }}"
                    onchange="this.form.requestSubmit()"
                >
                    @foreach (\App\Enums\ApplicationStatus::cases() as $case)
                        <option value="{{ $case->value }}" @selected($application->status === $case)>{{ $case->label() }}</option>
                    @endforeach
                </flux:select>
            @endif
        </div>

        @unless ($application->isWithdrawn())
            <flux:button type="submit" size="sm">{{ __('Save') }}</flux:button>
        @endunless
    </div>
</form>
