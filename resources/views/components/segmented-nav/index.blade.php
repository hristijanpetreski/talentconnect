{{-- Link tabs styled like Flux's segmented variant. flux:tabs itself is only in Flux Pro. --}}
<nav {{ $attributes->class('flex w-fit shrink-0 max-w-full overflow-x-auto overflow-y-hidden rounded-lg bg-zinc-800/5 p-1 dark:bg-white/10') }}>
    {{ $slot }}
</nav>
