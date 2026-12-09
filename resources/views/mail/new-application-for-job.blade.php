<x-mail::message>
{{ $line }}

<x-mail::button :url="$applicationUrl">
View application
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
