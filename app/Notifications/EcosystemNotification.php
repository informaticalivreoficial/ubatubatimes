<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notificação de banco de dados (tabela notifications) usada tanto para os
 * usuários do admin (visível em /admin/notificacoes) quanto para empresas.
 *
 * O AdminLTE lê as chaves type, title, message, description, url e color.
 */
class EcosystemNotification extends Notification
{
    public function __construct(public array $data)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return $this->data;
    }

    public function databaseType($notifiable): string
    {
        return (string) ($this->data['type'] ?? 'ecosystem');
    }
}
