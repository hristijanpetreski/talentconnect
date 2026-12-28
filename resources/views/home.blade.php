<x-layouts::public>
    {{-- The logo mark at poster size: a candidate and an employer whose arms join above the job list. --}}
    <section class="dark overflow-x-clip bg-navy text-white">
        <div class="mx-auto grid max-w-7xl gap-y-6 px-6 pt-12 md:grid-cols-2 md:gap-x-6 md:pt-20 lg:px-8 lg:pt-24">
            <h1 class="space-y-2 text-5xl leading-none font-semibold tracking-tight text-balance md:contents lg:text-7xl">
                <span class="block md:max-w-md">{{ __('Someone’s looking.') }}</span>
                <span class="block text-teal md:max-w-md md:justify-self-end md:text-end">{{ __('Someone’s hiring.') }}</span>
            </h1>

            <h2 class="max-w-xs text-lg md:max-w-52 lg:max-w-xs leading-snug text-pretty text-zinc-200">
                {{ __('For candidates: browse jobs and apply with your CV') }}
            </h2>
            <h2 class="max-w-xs text-lg md:max-w-52 lg:max-w-xs leading-snug text-pretty text-zinc-200 md:justify-self-end md:text-end">
                {{ __('For employers: post jobs and review applicants') }}
            </h2>
        </div>

        <div class="home-mark">
            <svg viewBox="-32 0 64 68" aria-hidden="true">
                <g class="home-mark-person">
                    <path pathLength="1" d="M-600 28H-18a12 12 0 0 1 12 12v30" stroke="#fff" />
                    <circle cx="-18" cy="11" r="7.5" fill="#fff" />
                </g>
                <g class="home-mark-person">
                    <path pathLength="1" d="M600 28H18a12 12 0 0 0-12 12v30" stroke="var(--color-teal)" />
                    <circle cx="18" cy="11" r="7.5" fill="var(--color-teal)" />
                </g>
            </svg>

            <div class="home-mark-links mx-auto grid max-w-7xl grid-cols-2 font-semibold whitespace-nowrap text-navy max-[22rem]:text-sm sm:text-xl">
                <a href="{{ route('jobs.index') }}" class="group flex items-center gap-2 px-6 -outline-offset-4 focus-visible:outline-3 focus-visible:outline-navy lg:px-8">
                    <span class="underline-offset-4 group-hover:underline">{{ __('Browse jobs') }}</span>
                    <flux:icon.arrow-right variant="mini" class="transition-transform motion-safe:group-hover:translate-x-1" />
                </a>

                @php($employerUrl = auth()->check() ? route('dashboard') : route('register', ['role' => \App\Enums\Role::Employer->value]))
                <a href="{{ $employerUrl }}" class="group flex items-center justify-end gap-2 px-6 text-end -outline-offset-4 focus-visible:outline-3 focus-visible:outline-navy lg:px-8">
                    <span class="underline-offset-4 group-hover:underline">{{ auth()->check() ? __('Go to dashboard') : __('Post a job') }}</span>
                    <flux:icon.arrow-right variant="mini" @class(['transition-transform motion-safe:group-hover:translate-x-1', 'max-sm:hidden' => auth()->check()]) />
                </a>
            </div>
        </div>
    </section>

    <section aria-labelledby="newest-jobs" class="bg-linear-to-b from-navy from-[6rem] to-transparent to-[6rem] px-6 pb-16 lg:px-8">
        <div class="relative mx-auto max-w-5xl rounded-2xl border border-zinc-200 bg-white px-6 pt-8 pb-6 sm:px-10 sm:pt-10 dark:border-white/10 dark:bg-zinc-800">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
                <h2 id="newest-jobs" class="text-2xl font-semibold tracking-tight text-navy sm:text-3xl dark:text-white">{{ __('Where they meet') }}</h2>
                @if ($jobs->isNotEmpty())
                    <a href="{{ route('jobs.index') }}" class="font-medium text-navy underline decoration-teal decoration-2 underline-offset-4 hover:decoration-4 dark:text-white">
                        {{ trans_choice('{1} See the open job|[2,*] See all :count open jobs', $openJobsCount) }}
                    </a>
                @endif
            </div>

            @if ($jobs->isNotEmpty())
                <ul class="mt-6 divide-y divide-zinc-200 dark:divide-white/10">
                    @foreach ($jobs as $job)
                        <li class="group relative grid gap-x-6 gap-y-2 py-6 sm:grid-cols-[1fr_auto] sm:items-center">
                            <div class="min-w-0">
                                <h3 class="text-xl font-semibold text-navy sm:text-2xl dark:text-white">
                                    <a href="{{ route('jobs.show', $job) }}" class="wrap-anywhere decoration-teal decoration-2 underline-offset-4 group-hover:underline after:absolute after:inset-0">{{ $job->title }}</a>
                                </h3>
                                <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $job->companyName() }}, {{ $job->location }}</p>
                            </div>
                            <div class="text-zinc-600 sm:text-end dark:text-zinc-300">
                                @if (filled($job->salary))
                                    <p class="font-medium text-navy tabular-nums dark:text-white">{{ $job->salary }}</p>
                                @endif
                                <p>{{ $job->employment_type->label() }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <nav aria-label="{{ __('Jobs by category') }}" class="flex flex-wrap items-center gap-2 border-t border-zinc-200 pt-6 dark:border-white/10">
                    @foreach ($categories as $category)
                        <a href="{{ route('jobs.index', ['category' => $category]) }}" class="rounded-full border border-zinc-300 px-4 py-1.5 text-sm font-medium text-zinc-700 transition-colors hover:border-navy hover:bg-navy hover:text-white dark:border-white/20 dark:text-zinc-200 dark:hover:border-teal dark:hover:bg-teal dark:hover:text-navy">{{ $category }}</a>
                    @endforeach
                </nav>
            @else
                <p class="mt-4 pb-4 text-lg text-zinc-600 dark:text-zinc-300">{{ __('No open jobs right now. New ones appear here as soon as an employer posts them.') }}</p>
            @endif
        </div>

        <p class="mt-10 text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('A job board for employers and candidates.') }}</p>
    </section>
</x-layouts::public>
