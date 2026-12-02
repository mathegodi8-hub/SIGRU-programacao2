<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\SenhaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SenhaController extends Controller
{
    public function edit(): View
    {
        return view('auth.senha', [
            'title' => 'Trocar senha',
            'obrigatoria' => $this->conta()->trocar_senha,
        ]);
    }

    public function update(SenhaRequest $request): RedirectResponse
    {
        $this->conta()->forceFill([
            'senha_hash' => Hash::make($request->validated('senha')),
            'trocar_senha' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('inicio')->with('success', 'Senha alterada.');
    }
}
