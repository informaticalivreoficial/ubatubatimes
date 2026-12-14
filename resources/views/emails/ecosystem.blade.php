@component('mail::message')
# {{ $title }}

{{ $greeting }}

@foreach ($lines as $line)
{{ $line }}

@endforeach

@if ($actionUrl && $actionText)
@component('mail::button', ['url' => $actionUrl])
{{ $actionText }}
@endcomponent
@endif

Atenciosamente,<br>
{{ config('app.name') }}
@endcomponent
