<?php

namespace App\Http\Controllers;

use App\Models\ItensFila;
use App\Models\Refeicao;
use App\Models\Visoes\CardapioSemana;
use App\Models\Visoes\RefeicaoUsuario;
use App\Services\Procedimentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RefeicaoController extends Controller
{
    /** Refeições de um dia. Datas anteriores só para quem vê o financeiro. */
    public function index(Request $request): View
    {
        $podeEscolher = Gate::allows('relatorios.financeiro');
        $data = $podeEscolher
            ? ($request->validate(['data' => ['nullable', 'date_format:Y-m-d']])['data'] ?? today()->toDateString())
            : today()->toDateString();

        return view('refeicoes.index', [
            'title' => 'Refeições',
            'data' => $data,
            'podeEscolher' => $podeEscolher,
            'refeicoes' => RefeicaoUsuario::whereDate('horario_entrada', $data)
                ->orderByDesc('horario_entrada')->orderByDesc('id_refeicao')
                ->paginate(20)->withQueryString(),
        ]);
    }

    /**
     * Tela de registro. Os preços exibidos são uma prévia: quem define o
     * valor cobrado é o trigger do banco no momento do registro.
     */
    public function create(ItensFila $item): View|RedirectResponse
    {
        if ($item->situacao !== 'atendendo' || ! $item->horario_inscricao->isToday()) {
            return redirect()->route('fila.index')
                ->with('error', 'Esta entrada na fila não está em atendimento.');
        }

        $usuario = $item->usuario()->with(['categoria', 'carteira'])->first();

        return view('refeicoes.create', [
            'title' => 'Registrar refeição',
            'item' => $item->load('fila'),
            'usuario' => $usuario,
            'saldo' => (float) ($usuario->carteira?->saldo ?? 0),
            'turnos' => CardapioSemana::deHojePara($usuario),
        ]);
    }

    public function store(Request $request, ItensFila $item, Procedimentos $banco): RedirectResponse
    {
        $dados = $request->validate([
            'id_itens_cardapio' => ['required', 'integer', 'exists:itens_cardapio,id_itens_cardapio'],
        ]);

        // Só vão o item da fila, o prato e quem registrou
        $banco->registrarRefeicao($item->id_itens_fila, (int) $dados['id_itens_cardapio'], $this->conta()->id_conta);

        $refeicao = Refeicao::where('id_itens_fila', $item->id_itens_fila)->firstOrFail();
        $usuario = $item->usuario()->with('carteira')->first();

        $mensagem = sprintf(
            'Refeição de %s registrada: R$ %s%s. Saldo atual: R$ %s.',
            $usuario->nome_completo,
            number_format((float) $refeicao->valor, 2, ',', '.'),
            $refeicao->motivo_preco === 'REPETICAO' ? ' (preço de visitante: segunda refeição do turno)' : '',
            number_format((float) $usuario->carteira->saldo, 2, ',', '.'),
        );

        // Redireciona: recarregar a página não registra de novo
        return redirect()->route('fila.index')->with('success', $mensagem);
    }

    public function saida(Refeicao $refeicao, Procedimentos $banco): RedirectResponse
    {
        $banco->registrarSaida($refeicao->id_refeicao);

        return back()->with('success', 'Saída registrada.');
    }

    public function estornar(Request $request, Refeicao $refeicao, Procedimentos $banco): RedirectResponse
    {
        $dados = $request->validate(['motivo' => ['required', 'string', 'max:200']]);

        $banco->estornarRefeicao($refeicao->id_refeicao, $dados['motivo'], $this->conta()->id_conta);

        return back()->with('success', 'Refeição estornada e valor devolvido à carteira.');
    }
}
