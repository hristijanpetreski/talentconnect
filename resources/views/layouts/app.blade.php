<x-layouts::app.header :title="$title ?? null">
    <flux:main inset container class="lg:mt-0">
        {{ $slot }}
    </flux:main>
</x-layouts::app.header>
