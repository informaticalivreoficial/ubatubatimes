<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Seo;
use Illuminate\Support\Facades\Auth;

class PortalController extends Controller
{
    /**
     * Visão geral da área da empresa (implementação completa no próximo passo).
     */
    public function dashboard()
    {
        $company = Auth::guard('company')->user();

        return view('web.portal.dashboard', [
            'company' => $company,
            'head' => (new Seo())->render(
                'Minha empresa - Guia de Ubatuba',
                'Área da empresa no Guia de Ubatuba.',
                route('web.portal.dashboard'),
                url(asset('frontend/assets/images/site-guia.png'))
            ),
        ]);
    }
}
