<?php

namespace App\Http\Controllers;

use App\Models\CarteiraDigital;
use App\Models\RecargaHistorico;
use App\Models\Visoes\CarteiraSaldo;
use App\Models\Visoes\ExtratoUsuario;
use App\Services\Procedimentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarteiraController extends Controller
{
    public function index(Request $request): View
    {
        $busca = trim($request->string('busca'));
        $like = addcslashes($busca, '%_\\');

        return view('carteiras.index', [
            'title' => 'Carteiras',
            'busca' => $busca,
            'carteiras' => CarteiraSaldo::query()
                ->when($busca !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('nome_completo', 'like', "%{$like}%")
                    ->orWhere('matricula', 'like', "{$like}%")))
                ->orderBy('nome_completo')
                ->paginate(15)->withQueryString(),
            'recargas' => RecargaHistorico::with('carteira.usuario')
                ->orderByDesc('data')->orderByDesc('id_recarga')->limit(10)->get(),
        ]);
    }

    public function show(CarteiraDigital $carteira): View
    {
        return view('carteiras.show', [
            'title' => 'Carteira',
            'carteira' => $carteira->load('usuario.categoria'),
            'extrato' => ExtratoUsuario::where('id_usuario', $carteira->id_usuario)
                ->orderByDesc('id_movimento_carteira')->paginate(15),
        ]);
    }

    public function recarregar(Request $request, CarteiraDigital $carteira, Procedimentos $banco): RedirectResponse
    {
        $dados = $request->validate([
            'valor' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:500'],
        ]);

        $banco->recarregarCarteira($carteira->id_usuario, (string) $dados['valor'], $this->conta()->id_conta);

        return redirect()->route('carteiras.show', $carteira)->with(
            'success',
            'Recarga de R$ '.number_format((float) $dados['valor'], 2, ',', '.').' registrada.'
        );
    }

    public function ajustar(Request $request, CarteiraDigital $carteira, Procedimentos $banco): RedirectResponse
    {
        $dados = $request->validate([
            'novo_saldo' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:10000'],
            'motivo' => ['required', 'string', 'max:200'],
        ]);

        $banco->ajustarCarteira(
            $carteira->id_carteira,
            (string) $dados['novo_saldo'],
            $dados['motivo'],
            $this->conta()->id_conta,
        );

        return redirect()->route('carteiras.show', $carteira)->with('success', 'Saldo ajustado e registrado no extrato.');
    }
}
