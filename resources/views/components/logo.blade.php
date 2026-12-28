@props([
    'onDark' => false,
])

@php
    $alt = config('app.name', 'TalentConnect');
@endphp

{{-- Pass on-dark where the background stays dark in both appearances. --}}
@unless ($onDark)
    <img src="{{ asset('images/talentconnect-logo.svg') }}" alt="{{ $alt }}" {{ $attributes->class('w-auto dark:hidden') }} />
@endunless
<img src="{{ asset('images/talentconnect-logo-dark.svg') }}" alt="{{ $alt }}" {{ $attributes->class(['w-auto', 'hidden dark:block' => ! $onDark]) }} />
