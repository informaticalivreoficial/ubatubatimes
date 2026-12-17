<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garante que o painel administrativo só seja acessado após a verificação
 * em duas etapas (código enviado por e-mail) concluída na sessão atual.
 */
class EnsureTwoFactorAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $verifiedUserId = $request->session()->get('auth.two_factor_user_id');
        $verifiedAt = $request->session()->get('auth.two_factor_at');

        if ((int) $verifiedUserId !== (int) $user->id || ! $verifiedAt) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Confirme o código enviado por e-mail para acessar o painel.',
                ], 403);
            }

            return redirect()->route('login')->with('toast', [
                'type' => 'warning',
                'message' => 'Confirme o código enviado por e-mail para acessar o painel.',
            ]);
        }

        return $next($request);
    }
}
