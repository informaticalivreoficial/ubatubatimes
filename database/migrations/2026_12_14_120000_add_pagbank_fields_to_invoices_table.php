<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campos para faturas de planos do Guia pagas via PagBank (PIX).
     * As faturas de banners/contratos continuam usando os campos antigos.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Faturas de planos do Guia não têm contrato de anúncio.
            $table->foreignId('ad_contract_id')->nullable()->change();

            $table->foreignId('company_plan_id')
                ->nullable()
                ->after('ad_contract_id')
                ->constrained('company_plans')
                ->nullOnDelete();
            $table->string('plan_period', 20)->nullable()->after('company_plan_id');
            $table->string('public_token', 64)->nullable()->unique()->after('status');
            $table->string('pagbank_order_id')->nullable()->index()->after('public_token');
            $table->string('pagbank_charge_id')->nullable()->index()->after('pagbank_order_id');
            $table->text('pix_code')->nullable()->after('pagbank_charge_id');
            $table->timestamp('expires_at')->nullable()->after('pix_code');
            $table->boolean('is_renewal')->default(false)->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['public_token']);
            $table->dropIndex(['pagbank_order_id']);
            $table->dropIndex(['pagbank_charge_id']);
            $table->dropConstrainedForeignId('company_plan_id');
            $table->dropColumn([
                'plan_period',
                'public_token',
                'pagbank_order_id',
                'pagbank_charge_id',
                'pix_code',
                'expires_at',
                'is_renewal',
            ]);
        });
    }
};
