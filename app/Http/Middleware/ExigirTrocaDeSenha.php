<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Quem entrou com senha temporária só usa o sistema depois de trocá-la. */
class ExigirTrocaDeSenha
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->trocar_senha) {
            return redirect()->route('senha.edit');
        }

        return $next($request);
    }
}
