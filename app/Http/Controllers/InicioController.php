<?php

namespace App\Http\Controllers;

use App\Models\ContaReceber;
use App\Models\Visoes\CardapioSemana;
use App\Models\Visoes\ConsumoPrato;
use App\Models\Visoes\ContaPendente;
use App\Models\Visoes\ContaVencida;
use App\Models\Visoes\DashboardDia;
use App\Models\Visoes\EstoqueStatus;
use App\Models\Visoes\FilaAtual;
use App\Models\Visoes\FluxoCaixa;
use App\Models\Visoes\RefeicaoUsuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Tela inicial: cada perfil recebe apenas os blocos que lhe dizem respeito. */
class InicioController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        if (Gate::allows('painel.frequentador')) {
            return redirect()->route('painel.index');
        }

        $dados = [
            'title' => 'Início',
            'dash' => DashboardDia::first(),
            'cardapioHoje' => CardapioSemana::query()
                ->whereDate('data_servico', today())
                ->select('turno', 'tipo_item', 'detalhe', 'id_itens_cardapio')
                ->distinct()
                ->orderBy('turno')->orderBy('tipo_item')
                ->get()->groupBy('turno'),
        ];

        if (Gate::allows('refeicoes.registrar')) {
            $dados['ultimasRefeicoes'] = RefeicaoUsuario::whereNull('estornada_em')
                ->orderByDesc('horario_entrada')->limit(6)->get();
        }

        if (Gate::allows('fila.ver-quantidade')) {
            $dados['fila'] = FilaAtual::get()->countBy('situacao');
        }

        if (Gate::allows('estoque.ver')) {
            $dados['alertasEstoque'] = EstoqueStatus::where('status_estoque', '<>', 'OK')
                ->orderByDesc('status_estoque')->orderBy('nome_produto')->get();
        }

        if (Gate::allows('cardapio.editar')) {
            $comCardapio = CardapioSemana::query()->select('data_servico')->distinct()
                ->pluck('data_servico')->map(fn ($d) => substr((string) $d, 0, 10));
            $dados['diasSemCardapio'] = collect(range(0, 6))
                ->map(fn ($i) => today()->addDays($i))
                ->reject(fn ($d) => $comCardapio->contains($d->toDateString()));
        }

        if (Gate::allows('relatorios.consumo')) {
            $dados['maisServidos'] = ConsumoPrato::query()
                ->where('data_servico', '>=', today()->subDays(6)->toDateString())
                ->selectRaw('tipo_item, detalhe, SUM(qtd) AS qtd')
                ->groupBy('tipo_item', 'detalhe')
                ->orderByDesc('qtd')->limit(5)->get();
        }

        if (Gate::allows('relatorios.financeiro')) {
            $dados['financeiro'] = [
                'pendente' => ContaPendente::sum('valor'),
                'vencidas' => ContaVencida::orderBy('data_vencimento')->get(),
                'receber' => ContaReceber::where('data_prevista', '>=', today()->toDateString())->sum('valor'),
                'fluxo' => FluxoCaixa::whereBetween('dia', [today()->subDays(6)->toDateString(), today()->toDateString()])
                    ->orderBy('dia')->get(),
            ];
        }

        return view('inicio', $dados);
    }
}
