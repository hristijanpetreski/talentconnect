@props(['url', 'message'])
<x-mail::header :url="$url">
<img src="{{ $message->embed(public_path('images/talentconnect-logo.png')) }}" width="209" height="36" alt="{{ config('app.name') }}" style="border: none;">
</x-mail::header>
