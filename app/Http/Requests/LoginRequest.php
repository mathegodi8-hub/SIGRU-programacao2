<?php

namespace App\Http\Requests;

use App\Models\ContaAcesso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const TENTATIVAS = 5;

    private const BLOQUEIO_SEGUNDOS = 60;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Aceita CPF digitado com pontos e traço
        if (is_string($this->input('login'))) {
            $this->merge(['login' => preg_replace('/[.\-\s\/]/', '', $this->input('login'))]);
        }
    }

    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:14'],
            'senha' => ['required', 'string', 'max:72'],
        ];
    }

    public function autenticar(): void
    {
        $chave = 'login|'.$this->string('login').'|'.$this->ip();

        if (RateLimiter::tooManyAttempts($chave, self::TENTATIVAS)) {
            throw ValidationException::withMessages([
                'login' => 'Muitas tentativas. Aguarde '.RateLimiter::availableIn($chave).' segundos e tente de novo.',
            ]);
        }

        $entrou = Auth::attemptWhen(
            ['login' => $this->input('login'), 'password' => $this->input('senha')],
            fn (ContaAcesso $conta) => $conta->podeEntrar(),
        );

        if (! $entrou) {
            RateLimiter::hit($chave, self::BLOQUEIO_SEGUNDOS);

            // Mesma mensagem para login inexistente, senha errada ou conta desativada
            throw ValidationException::withMessages([
                'login' => 'Matrícula/CPF ou senha incorretos.',
            ]);
        }

        RateLimiter::clear($chave);
    }
}
