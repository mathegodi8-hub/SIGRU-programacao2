<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Encerra a sessão se a conta (ou a pessoa) tiver sido desativada. */
class GarantirContaAtiva
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->podeEntrar()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Seu acesso foi desativado. Procure o administrador.');
        }

        return $next($request);
    }
}
