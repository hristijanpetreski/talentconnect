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
            <flux:select
                name="status"
                size="sm"
                :label="$showLabel ? __('Status') : null"
                aria-label="{{ __('Status') }}"
                data-test="status-select-{{ $application->id }}"
                :disabled="$application->isWithdrawn()"
            >
                @foreach (\App\Enums\ApplicationStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected(old('status', $application->status->value) === $case->value)>
                        {{ $case->label() }}
                    </option>
                @endforeach
            </flux:select>
        </div>

        @unless ($application->isWithdrawn())
            <flux:button type="submit" size="sm">{{ __('Save') }}</flux:button>
        @endunless
    </div>

    @error('status')
        <p class="mt-2 text-sm text-red-600 dark:text-red-400" data-test="status-error">{{ $message }}</p>
    @enderror
</form>
