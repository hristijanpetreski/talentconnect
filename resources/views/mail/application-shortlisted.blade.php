<x-mail::message>
{{ $line }}

<x-mail::button :url="$applicationsUrl">
View your applications
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
