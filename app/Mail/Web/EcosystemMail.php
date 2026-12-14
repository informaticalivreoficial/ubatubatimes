<?php

namespace App\Mail\Web;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * E-mail transacional do ecossistema comercial (cadastro, planos, pagamentos
 * e renovações). Usa o layout markdown padrão do Laravel.
 */
class EcosystemMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, string>  $lines
     */
    public function __construct(
        public string $mailSubject,
        public string $title,
        public array $lines = [],
        public ?string $actionText = null,
        public ?string $actionUrl = null,
        public string $greeting = 'Olá!'
    ) {
    }

    public function build()
    {
        return $this->from(config('mail.from.address'), config('mail.from.name'))
            ->subject($this->mailSubject)
            ->markdown('emails.ecosystem', [
                'title' => $this->title,
                'lines' => $this->lines,
                'actionText' => $this->actionText,
                'actionUrl' => $this->actionUrl,
                'greeting' => $this->greeting,
            ]);
    }
}
