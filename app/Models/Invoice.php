<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'ad_contract_id',
        'company_plan_id',
        'plan_period',
        'amount',
        'due_date',
        'paid_at',
        'payment_method',
        'external_id',
        'boleto_url',
        'pix_qrcode',
        'status',
        'public_token',
        'pagbank_order_id',
        'pagbank_charge_id',
        'pix_code',
        'expires_at',
        'is_renewal',
    ];

    protected $casts = [
        'due_date' => 'date',
        'paid_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_renewal' => 'boolean',
        'amount' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function contract()
    {
        return $this->belongsTo(AdContract::class, 'ad_contract_id');
    }

    public function companyPlan()
    {
        return $this->belongsTo(CompanyPlan::class, 'company_plan_id');
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    public function isPaid()
    {
        return $this->status === 'paid';
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isOverdue()
    {
        return $this->status === 'overdue' ||
            ($this->status === 'pending' && $this->due_date < now());
    }

    public function isExpired()
    {
        return $this->due_date < now() && !$this->isPaid();
    }

    public function isPlanInvoice(): bool
    {
        return $this->company_plan_id !== null;
    }

    public function paymentUrl(): ?string
    {
        if (! $this->public_token) {
            return null;
        }

        return route('web.guiaPagamento', ['token' => $this->public_token]);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES (🔥 MUITO ÚTIL)
    |--------------------------------------------------------------------------
    */

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue')
            ->orWhere(function ($q) {
                $q->where('status', 'pending')
                  ->whereDate('due_date', '<', now());
            });
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('created_at', now()->month);
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIONS
    |--------------------------------------------------------------------------
    */

    public function markAsPaid()
    {
        $this->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    public function markAsOverdue()
    {
        $this->update([
            'status' => 'overdue',
        ]);
    }
}
