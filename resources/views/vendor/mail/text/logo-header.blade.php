@props(['url', 'message'])
<x-mail::header :url="$url">
{{ config('app.name') }}
</x-mail::header>
