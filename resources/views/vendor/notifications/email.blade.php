{{-- Plantilla de TODOS los emails (MailMessage): el contenido lo pone cada notificación, aquí no va texto propio --}}
<x-mail::message>
# {{ $greeting ?: __('Hello!') }}

@foreach ($introLines as $line)
{{ $line }}

@endforeach
@isset($actionText)
<x-mail::button :url="$actionUrl" color="primary">
{{ $actionText }}
</x-mail::button>
@endisset

@foreach ($outroLines as $line)
{{ $line }}

@endforeach
@if (! empty($salutation))
{{ $salutation }}
@else
{{ __('Regards,') }}<br>
{{ config('app.name') }}
@endif

@isset($actionText)
<x-slot:subcopy>
{{ __("If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\ninto your web browser:", ['actionText' => $actionText]) }}
<span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
