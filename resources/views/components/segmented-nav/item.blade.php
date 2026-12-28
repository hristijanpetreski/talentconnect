@props([
    'icon' => null,
])

<flux:button-or-link :attributes="$attributes->class([
    'group flex h-8 flex-1 items-center justify-center gap-2 rounded-md px-4 text-sm font-medium whitespace-nowrap',
    'text-zinc-600 hover:text-zinc-800 dark:text-white/70 dark:hover:text-white',
    'data-current:bg-white data-current:text-zinc-800 data-current:shadow-xs dark:data-current:bg-white/20 dark:data-current:text-white',
    'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent',
])">
    @if ($icon)
        <flux:icon :$icon variant="mini" class="shrink-0 text-zinc-500 group-data-current:text-zinc-800 dark:text-zinc-400 dark:group-data-current:text-white" />
    @endif

    {{ $slot }}
</flux:button-or-link>
