@component('mail::message')
# Verificação em duas etapas

Olá, {{ $userName }}!

Recebemos uma tentativa de acesso ao painel administrativo de {{ config('app.name') }}.

**Seu código de verificação:**

@component('mail::panel')
### {{ $code }}
@endcomponent

Este código é válido por {{ $expiresInMinutes }} minutos e só pode ser usado uma vez.

Se você não tentou entrar, ignore este e-mail. Sua senha não foi alterada.

Atenciosamente,<br>
{{ config('app.name') }}
@endcomponent
