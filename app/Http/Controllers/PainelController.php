<?php

namespace App\Http\Controllers;

use App\Models\Fila;
use App\Models\ItensFila;
use App\Models\Usuario;
use App\Models\Visoes\CardapioSemana;
use App\Models\Visoes\ExtratoUsuario;
use App\Models\Visoes\FilaAtual;
use App\Models\Visoes\RefeicaoUsuario;
use App\Services\Procedimentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Área do frequentador. O usuário vem sempre da sessão: nenhum endereço
 * ou campo de formulário permite consultar outra pessoa.
 */
class PainelController extends Controller
{
    public function index(): View
    {
        $usuario = $this->usuario();

        $hoje = CardapioSemana::deHojePara($usuario);

        return view('painel.index', [
            'title' => 'Meu painel',
            'usuario' => $usuario,
            'saldo' => $usuario->carteira?->saldo ?? 0,
            'cardapioHoje' => $hoje,
            'turnosRepeticao' => $hoje->filter(fn ($itens) => $itens->contains('repeticao', true))->keys(),
            'minhaFila' => FilaAtual::where('id_usuario', $usuario->id_usuario)
                ->whereIn('situacao', ['em espera', 'atendendo'])->first(),
            'esperando' => FilaAtual::where('situacao', 'em espera')->count(),
            'filas' => Fila::orderBy('id_fila')->get(),
            'extrato' => ExtratoUsuario::where('id_usuario', $usuario->id_usuario)
                ->orderByDesc('id_movimento_carteira')->limit(5)->get(),
            'refeicoes' => RefeicaoUsuario::where('id_usuario', $usuario->id_usuario)
                ->orderByDesc('horario_entrada')->limit(5)->get(),
        ]);
    }

    public function extrato(): View
    {
        return view('painel.extrato', [
            'title' => 'Meu extrato',
            'saldo' => $this->usuario()->carteira?->saldo ?? 0,
            'extrato' => ExtratoUsuario::where('id_usuario', $this->usuario()->id_usuario)
                ->orderByDesc('id_movimento_carteira')->paginate(15),
        ]);
    }

    public function refeicoes(): View
    {
        return view('painel.refeicoes', [
            'title' => 'Minhas refeições',
            'refeicoes' => RefeicaoUsuario::where('id_usuario', $this->usuario()->id_usuario)
                ->orderByDesc('horario_entrada')->paginate(15),
        ]);
    }

    public function entrarFila(Request $request, Procedimentos $banco): RedirectResponse
    {
        $dados = $request->validate([
            'id_fila' => ['required', 'integer', 'exists:fila,id_fila'],
        ]);

        $banco->entrarFila($this->usuario()->id_usuario, (int) $dados['id_fila']);

        return redirect()->route('painel.index')->with('success', 'Você entrou na fila.');
    }

    public function sairFila(ItensFila $item, Procedimentos $banco): RedirectResponse
    {
        // A procedure confere se a entrada é deste usuário e se ainda está em espera
        $banco->cancelarFila($item->id_itens_fila, $this->usuario()->id_usuario);

        return redirect()->route('painel.index')->with('success', 'Você saiu da fila.');
    }

    private function usuario(): Usuario
    {
        return $this->conta()->usuario;
    }
}
