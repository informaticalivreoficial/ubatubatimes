<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Protege as páginas da área do anunciante (/minha-empresa), que usa o guard
 * "company" separado do guard "web" do painel administrativo.
 */
class AuthenticateCompany
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::guard('company')->check()) {
            if ($request->expectsJson()) {
                abort(401);
            }

            return redirect()->guest(route('web.portal.login'));
        }

        return $next($request);
    }
}
