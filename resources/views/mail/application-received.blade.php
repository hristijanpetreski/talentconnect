<x-mail::layout>
<x-slot:header>
<x-mail::logo-header :url="config('app.url')" :message="$message" />
</x-slot:header>

{{ $line }}

Thanks,<br>
{{ config('app.name') }}

<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
