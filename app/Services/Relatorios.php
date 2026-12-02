<?php

namespace App\Services;

use App\Models\ContaReceber;
use App\Models\MovimentoEstoque;
use App\Models\RecargaHistorico;
use App\Models\Visoes\CarteiraSaldo;
use App\Models\Visoes\ConsumoPrato;
use App\Models\Visoes\ContaPendente;
use App\Models\Visoes\ContaVencida;
use App\Models\Visoes\EstoqueStatus;
use App\Models\Visoes\FluxoCaixa;
use App\Models\Visoes\RefeicaoCategoria;

/**
 * Monta cada seção dos relatórios como tabelas simples (título, colunas e
 * linhas), usadas tanto pela tela quanto pela exportação em CSV.
 */
class Relatorios
{
    public const SECOES = [
        'vendas' => 'Refeições e recargas',
        'consumo' => 'Consumo por prato',
        'estoque' => 'Estoque',
        'financeiro' => 'Financeiro',
    ];

    public function secao(string $secao, string $inicio, string $fim): array
    {
        return match ($secao) {
            'vendas' => $this->vendas($inicio, $fim),
            'consumo' => $this->consumo($inicio, $fim),
            'estoque' => $this->estoque($inicio, $fim),
            'financeiro' => $this->financeiro($inicio, $fim),
        };
    }

    private function vendas(string $inicio, string $fim): array
    {
        $categorias = RefeicaoCategoria::whereBetween('data_refeicao', [$inicio, $fim])
            ->selectRaw('categoria, SUM(qtd) AS qtd, SUM(total) AS total')
            ->groupBy('categoria')->orderByDesc('total')->get();

        $recargas = RecargaHistorico::with('carteira.usuario')
            ->whereBetween('data', [$inicio.' 00:00:00', $fim.' 23:59:59'])
            ->orderByDesc('data')->get();

        return [
            $this->tabela(
                'Refeições por categoria (sem estornadas)',
                ['Categoria', 'Quantidade', 'Total'],
                $categorias->map(fn ($r) => [$r->categoria, (int) $r->qtd, $this->reais($r->total)]),
                ['Total', (int) $categorias->sum('qtd'), $this->reais($categorias->sum('total'))],
            ),
            $this->tabela(
                'Recargas no período',
                ['Data', 'Usuário', 'Matrícula', 'Valor'],
                $recargas->map(fn ($r) => [
                    $r->data->format('d/m/Y H:i'),
                    $r->carteira->usuario->nome_completo,
                    $r->carteira->usuario->matricula,
                    $this->reais($r->valor),
                ]),
                ['Total', '', '', $this->reais($recargas->sum('valor'))],
            ),
        ];
    }

    private function consumo(string $inicio, string $fim): array
    {
        $linhas = ConsumoPrato::whereBetween('data_servico', [$inicio, $fim])
            ->orderBy('data_servico')->orderBy('turno')->orderByDesc('qtd')->get();

        return [
            $this->tabela(
                'Consumo por prato (data do cardápio)',
                ['Data', 'Turno', 'Tipo', 'Prato', 'Servidos', 'Repetições', 'Total'],
                $linhas->map(fn ($r) => [
                    $this->data($r->data_servico), $r->turno, $r->tipo_item, $r->detalhe,
                    (int) $r->qtd, (int) $r->repeticoes, $this->reais($r->total),
                ]),
                ['Total', '', '', '', (int) $linhas->sum('qtd'), (int) $linhas->sum('repeticoes'), $this->reais($linhas->sum('total'))],
            ),
        ];
    }

    private function estoque(string $inicio, string $fim): array
    {
        $situacao = EstoqueStatus::orderByRaw("FIELD(status_estoque, 'Zerado', 'Baixo', 'OK')")
            ->orderBy('nome_produto')->get();

        $movimentos = MovimentoEstoque::with(['produto', 'fornecedor'])
            ->whereBetween('data_movimento', [$inicio.' 00:00:00', $fim.' 23:59:59'])
            ->orderByDesc('data_movimento')->get();

        return [
            $this->tabela(
                'Situação atual do estoque',
                ['Produto', 'Categoria', 'Quantidade', 'Mínimo', 'Unidade', 'Situação'],
                $situacao->map(fn ($e) => [
                    $e->nome_produto, $e->descricao_tipo, $this->quantidade($e->quantidade),
                    $this->quantidade($e->estoque_minimo), $e->unidade_medida, $e->status_estoque,
                ]),
            ),
            $this->tabela(
                'Movimentações no período',
                ['Data', 'Produto', 'Tipo', 'Quantidade', 'Fornecedor'],
                $movimentos->map(fn ($m) => [
                    $m->data_movimento->format('d/m/Y H:i'), $m->produto->nome_produto, $m->tipo_movimento,
                    $this->quantidade($m->quantidade_mov), $m->fornecedor?->razao_social ?? '—',
                ]),
            ),
        ];
    }

    private function financeiro(string $inicio, string $fim): array
    {
        $fluxo = FluxoCaixa::whereBetween('dia', [$inicio, $fim])->orderBy('dia')->get();
        $pendentes = ContaPendente::whereBetween('data_vencimento', [$inicio, $fim])->orderBy('data_vencimento')->get();
        $vencidas = ContaVencida::orderBy('data_vencimento')->get();
        $receber = ContaReceber::whereBetween('data_prevista', [$inicio, $fim])->orderBy('data_prevista')->get();

        return [
            $this->tabela(
                'Fluxo de caixa por dia',
                ['Dia', 'Recargas', 'Pagamentos', 'A pagar', 'A receber'],
                $fluxo->map(fn ($f) => [
                    $this->data($f->dia), $this->reais($f->recargas), $this->reais($f->pagamentos),
                    $this->reais($f->a_pagar), $this->reais($f->a_receber),
                ]),
                ['Total', $this->reais($fluxo->sum('recargas')), $this->reais($fluxo->sum('pagamentos')),
                    $this->reais($fluxo->sum('a_pagar')), $this->reais($fluxo->sum('a_receber'))],
            ),
            $this->tabela(
                'Contas pendentes com vencimento no período',
                ['Vencimento', 'Origem', 'Fornecedor', 'Valor'],
                $pendentes->map(fn ($c) => [
                    $this->data($c->data_vencimento), $c->origem, $c->razao_social ?? '—', $this->reais($c->valor),
                ]),
                ['Total', '', '', $this->reais($pendentes->sum('valor'))],
            ),
            $this->tabela(
                'Contas vencidas (situação atual)',
                ['Vencimento', 'Origem', 'Fornecedor', 'Dias em atraso', 'Valor'],
                $vencidas->map(fn ($c) => [
                    $this->data($c->data_vencimento), $c->origem, $c->razao_social ?? '—',
                    (int) $c->dias_atraso, $this->reais($c->valor),
                ]),
                ['Total', '', '', '', $this->reais($vencidas->sum('valor'))],
            ),
            $this->tabela(
                'Contas a receber previstas no período',
                ['Data prevista', 'Origem', 'Valor'],
                $receber->map(fn ($r) => [$r->data_prevista->format('d/m/Y'), $r->origem, $this->reais($r->valor)]),
                ['Total', '', $this->reais($receber->sum('valor'))],
            ),
            $this->tabela(
                'Saldo total das carteiras (situação atual)',
                ['Categoria', 'Carteiras', 'Saldo'],
                CarteiraSaldo::selectRaw('categoria, COUNT(*) AS qtd, SUM(saldo) AS saldo')
                    ->groupBy('categoria')->orderBy('categoria')->get()
                    ->map(fn ($c) => [$c->categoria, (int) $c->qtd, $this->reais($c->saldo)]),
            ),
        ];
    }

    private function tabela(string $titulo, array $colunas, iterable $linhas, ?array $total = null): array
    {
        $linhas = collect($linhas)->values();

        return [
            'titulo' => $titulo,
            'colunas' => $colunas,
            'linhas' => $linhas,
            'total' => $linhas->isEmpty() ? null : $total,
        ];
    }

    private function reais(mixed $valor): string
    {
        return 'R$ '.number_format((float) $valor, 2, ',', '.');
    }

    private function quantidade(mixed $valor): string
    {
        return rtrim(rtrim(number_format((float) $valor, 3, ',', '.'), '0'), ',');
    }

    private function data(mixed $valor): string
    {
        return \Illuminate\Support\Carbon::parse($valor)->format('d/m/Y');
    }
}
