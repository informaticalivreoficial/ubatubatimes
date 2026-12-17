@component('mail::message')
# Redefinição de senha

Olá, {{ $userName }}!

Recebemos uma solicitação para redefinir a senha da sua conta em {{ config('app.name') }}.

Clique no botão abaixo para criar uma nova senha:

@component('mail::button', ['url' => $resetUrl])
Redefinir minha senha
@endcomponent

Este link é válido por {{ $expiresInMinutes }} minutos e só pode ser usado uma vez.

Se você não solicitou a redefinição, ignore este e-mail. Sua senha continua a mesma.

Atenciosamente,<br>
{{ config('app.name') }}
@endcomponent
