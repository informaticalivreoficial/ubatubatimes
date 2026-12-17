<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Support\Seo;
use Illuminate\Support\Facades\Auth;

class PortalController extends Controller
{
    /**
     * Visão geral da área do anunciante: plano, status, faturas e notificações.
     */
    public function dashboard()
    {
        $company = $this->currentCompany()->load([
            'companyPlan',
            'categoriaObject',
            'subcategoriaObject',
        ]);

        $effectivePlan = $company->effectivePlan();
        $expiredPlan = $company->companyPlan
            && ! $company->companyPlan->isFree()
            && $company->plan_expires_at
            && $company->plan_expires_at->isPast()
                ? $company->companyPlan
                : null;

        $invoices = $company->invoices()
            ->with(['companyPlan', 'contract.plan'])
            ->latest()
            ->limit(5)
            ->get();

        $pendingInvoices = $company->invoices()->whereIn('status', ['pending', 'overdue'])->count();
        $notifications = $company->notifications()->latest()->limit(5)->get();
        $unreadNotifications = $company->unreadNotifications()->count();

        return view('web.portal.dashboard', [
            'company' => $company,
            'effectivePlan' => $effectivePlan,
            'expiredPlan' => $expiredPlan,
            'invoices' => $invoices,
            'pendingInvoices' => $pendingInvoices,
            'notifications' => $notifications,
            'unreadNotifications' => $unreadNotifications,
            'head' => $this->head(
                'Minha empresa - Guia de Ubatuba',
                'Acompanhe o plano, as faturas e as notificações da sua empresa no Guia de Ubatuba.',
                route('web.portal.dashboard')
            ),
        ]);
    }

    /**
     * Histórico de faturas da empresa (planos do Guia e anúncios).
     */
    public function invoices()
    {
        $company = $this->currentCompany();

        $invoices = $company->invoices()
            ->with(['companyPlan', 'contract.plan'])
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->get();

        return view('web.portal.invoices', [
            'company' => $company,
            'invoices' => $invoices,
            'head' => $this->head(
                'Faturas - Área do anunciante - Guia de Ubatuba',
                'Histórico de faturas e pagamentos da sua empresa no Guia de Ubatuba.',
                route('web.portal.invoices')
            ),
        ]);
    }

    /**
     * Página de dados da empresa (componente Livewire de visualização/edição).
     */
    public function company()
    {
        $company = $this->currentCompany()->load([
            'companyPlan',
            'categoriaObject',
            'subcategoriaObject',
        ]);

        return view('web.portal.company', [
            'company' => $company,
            'head' => $this->head(
                'Meus dados - Área do anunciante - Guia de Ubatuba',
                'Atualize os dados de contato, endereço e apresentação da sua empresa no Guia de Ubatuba.',
                route('web.portal.company')
            ),
        ]);
    }

    /**
     * Página de notificações da empresa (componente Livewire na view).
     */
    public function notifications()
    {
        $company = $this->currentCompany();

        return view('web.portal.notifications', [
            'company' => $company,
            'head' => $this->head(
                'Notificações - Área do anunciante - Guia de Ubatuba',
                'Notificações sobre plano, pagamentos e cadastro da sua empresa no Guia de Ubatuba.',
                route('web.portal.notifications')
            ),
        ]);
    }

    private function currentCompany(): Company
    {
        return Auth::guard('company')->user();
    }

    private function head(string $title, string $description, string $url): string
    {
        return (new Seo())->render(
            $title,
            $description,
            $url,
            url(asset('frontend/assets/images/site-guia.png'))
        );
    }
}
