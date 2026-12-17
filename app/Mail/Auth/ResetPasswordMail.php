<?php

namespace App\Mail\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $resetUrl,
        public string $userName,
        public int $expiresInMinutes = 60
    ) {
    }

    public function build()
    {
        return $this->from(config('mail.from.address'), config('mail.from.name'))
            ->subject('Redefinição de senha - ' . config('app.name'))
            ->markdown('emails.auth.reset-password', [
                'resetUrl' => $this->resetUrl,
                'userName' => $this->userName,
                'expiresInMinutes' => $this->expiresInMinutes,
            ]);
    }
}
