<?php

use App\Http\Middleware\ExigirTrocaDeSenha;
use App\Http\Middleware\GarantirContaAtiva;
use App\Support\ErrosBanco;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'conta.ativa' => GarantirContaAtiva::class,
            'senha.trocada' => ExigirTrocaDeSenha::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('inicio'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['senha', 'senha_atual', 'senha_confirmation']);

        // Regras recusadas pelo banco voltam ao formulário com uma mensagem clara
        $exceptions->render(function (QueryException $e, Request $request) {
            $mensagem = ErrosBanco::mensagem($e);

            if ($mensagem === null || $request->isMethodSafe()) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => $mensagem], 422);
            }

            return back()
                ->withInput($request->except(['senha', 'senha_atual', 'senha_confirmation']))
                ->with('error', $mensagem);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
