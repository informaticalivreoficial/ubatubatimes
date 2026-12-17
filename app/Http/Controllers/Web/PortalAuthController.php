<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class PortalAuthController extends Controller
{
    /**
     * Formulário de acesso da área do anunciante.
     */
    public function showLogin()
    {
        if (Auth::guard('company')->check()) {
            return redirect()->route('web.portal.dashboard');
        }

        return view('web.portal.login', [
            'head' => (new Seo())->render(
                'Área do anunciante - Guia de Ubatuba',
                'Acesse a área do anunciante no Guia de Ubatuba para acompanhar plano, faturas e dados do perfil.',
                route('web.portal.login'),
                url(asset('frontend/assets/images/site-guia.png'))
            ),
        ]);
    }

    /**
     * Tela de confirmação do link mágico (não consome o token para evitar que
     * scanners de e-mail invalidem o acesso antes do clique do usuário).
     */
    public function confirmMagicLink(string $token)
    {
        $company = $this->findCompanyByToken($token);

        if (! $company) {
            return redirect()
                ->route('web.portal.login')
                ->with('portal_error', 'Link inválido ou expirado. Solicite um novo link de acesso.');
        }

        return view('web.portal.login-confirm', [
            'company' => $company,
            'token' => $token,
            'head' => (new Seo())->render(
                'Entrar na área do anunciante - Guia de Ubatuba',
                'Confirme o acesso à área do anunciante no Guia de Ubatuba.',
                route('web.portal.login'),
                url(asset('frontend/assets/images/site-guia.png'))
            ),
        ]);
    }

    /**
     * Valida o token, autentica a empresa no guard "company" e consome o link.
     */
    public function authenticateMagicLink(Request $request, string $token)
    {
        $company = $this->findCompanyByToken($token);

        if (! $company) {
            return redirect()
                ->route('web.portal.login')
                ->with('portal_error', 'Link inválido ou expirado. Solicite um novo link de acesso.');
        }

        $company->clearMagicToken();

        Auth::guard('company')->login($company);
        $request->session()->regenerate();

        return redirect()->intended(route('web.portal.dashboard'));
    }

    /**
     * Encerra apenas a sessão da empresa, preservando outros guards da sessão.
     */
    public function logout(Request $request)
    {
        Auth::guard('company')->logout();
        $request->session()->regenerateToken();

        return redirect()
            ->route('web.portal.login')
            ->with('status', 'Você saiu da área do anunciante com segurança.');
    }

    private function findCompanyByToken(string $token)
    {
        if ($token === '') {
            return null;
        }

        try {
            return \App\Models\Company::query()
                ->where('magic_token', $token)
                ->where('magic_token_expires_at', '>', now())
                ->first();
        } catch (Throwable $exception) {
            Log::warning('PortalAuth: erro ao validar token', ['erro' => $exception->getMessage()]);

            return null;
        }
    }
}
