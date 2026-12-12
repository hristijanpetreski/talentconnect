<x-layouts::auth.simple :title="$title ?? null">
    @isset($illustration)
        <x-slot:illustration>
            {{ $illustration }}
        </x-slot:illustration>
    @endisset

    {{ $slot }}
</x-layouts::auth.simple>
