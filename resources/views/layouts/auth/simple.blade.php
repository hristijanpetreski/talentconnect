<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-navy">
        @if (isset($illustration))
            <div class="grid min-h-svh bg-white dark:bg-navy md:grid-cols-2 [--color-accent:var(--color-teal)] [--color-accent-content:var(--color-teal)] [--color-accent-foreground:var(--color-white)] dark:[--color-accent:var(--color-teal)] dark:[--color-accent-content:var(--color-teal)] dark:[--color-accent-foreground:var(--color-white)]">
                <div class="flex min-h-svh items-center justify-center p-6 md:p-10">
                    <div class="flex w-full max-w-sm flex-col gap-6">
                        <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                            <x-logo class="h-10" />
                        </a>
                        <div class="flex flex-col gap-6">
                            {{ $slot }}
                        </div>
                    </div>
                </div>

                <div class="relative hidden md:flex w-full items-center justify-center border-s border-zinc-200 bg-zinc-50 dark:border-white/10 dark:bg-black/20 p-12" aria-hidden="true">
                    <div class="relative w-full max-w-lg">
                        {{ $illustration }}
                    </div>
                </div>
            </div>
        @else
            <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-white p-6 md:p-10 dark:bg-navy [--color-accent:var(--color-teal)] [--color-accent-content:var(--color-teal)] [--color-accent-foreground:var(--color-white)] dark:[--color-accent:var(--color-teal)] dark:[--color-accent-content:var(--color-teal)] dark:[--color-accent-foreground:var(--color-white)]">
                <div class="flex w-full max-w-sm flex-col gap-6">
                    <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                        <x-logo class="h-10" />
                    </a>
                    <div class="flex flex-col gap-6">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        @endif

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
