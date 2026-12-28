@props([
    'heading',
    'text' => null,
    'level' => 2,
])

<flux:card variant="soft" {{ $attributes->class('text-center') }}>
    <div class="flex flex-col items-center gap-2 py-6">
        <flux:heading :level="$level" size="lg">{{ $heading }}</flux:heading>

        @if (filled($text))
            <flux:text>{{ $text }}</flux:text>
        @endif

        @if ($slot->isNotEmpty())
            <div class="mt-2">{{ $slot }}</div>
        @endif
    </div>
</flux:card>
