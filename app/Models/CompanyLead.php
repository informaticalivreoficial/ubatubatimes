<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Registro de um contato gerado pela página/lista de uma empresa
 * (clique em WhatsApp, telefone, e-mail, site, rota ou envio do formulário).
 */
class CompanyLead extends Model
{
    use HasFactory;

    protected $table = 'company_leads';

    protected $fillable = [
        'company_id',
        'type',
        'source',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'whatsapp' => 'WhatsApp',
            'phone' => 'Telefone',
            'email' => 'E-mail',
            'site' => 'Site',
            'route' => 'Rota/Maps',
            'form' => 'Formulário',
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'linkedin' => 'LinkedIn',
            'twitter' => 'X/Twitter',
            default => ucfirst((string) $this->type),
        };
    }
}
