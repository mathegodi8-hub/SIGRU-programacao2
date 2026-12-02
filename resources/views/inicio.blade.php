@extends('layouts.app')

@section('content')
<div class="metric-grid">
    @can('refeicoes.registrar')
        <div class="metric-card accent"><div class="metric-label">Refeições hoje</div><div class="metric-value">{{ $dash->refeicoes_hoje }}</div></div>
        <div class="metric-card"><div class="metric-label">Cobrado hoje</div><div class="metric-value">@brl($dash->caixa_hoje)</div></div>
        <div class="metric-card"><div class="metric-label">Recargas hoje</div><div class="metric-value">@brl($dash->recargas_hoje)</div></div>
    @endcan
    @can('fila.ver-quantidade')
        <div class="metric-card"><div class="metric-label">Na fila (espera)</div><div class="metric-value">{{ $fila['em espera'] ?? 0 }}</div></div>
        <div class="metric-card"><div class="metric-label">Em atendimento</div><div class="metric-value">{{ $fila['atendendo'] ?? 0 }}</div></div>
    @endcan
    @can('estoque.ver')
        <div class="metric-card"><div class="metric-label">Alertas de estoque</div><div class="metric-value">{{ $alertasEstoque->count() }}</div></div>
    @endcan
    @can('usuarios.gerenciar')
        <div class="metric-card"><div class="metric-label">Usuários ativos</div><div class="metric-value">{{ $dash->total_usuarios }}</div></div>
    @endcan
</div>

@can('refeicoes.registrar')
    <div class="actions mb-3">
        <a href="{{ route('fila.index') }}" class="btn btn-primary"><i class="ti ti-list-numbers"></i> Atender a fila</a>
        <a href="{{ route('carteiras.index') }}" class="btn btn-outline-secondary"><i class="ti ti-wallet"></i> Fazer recarga</a>
    </div>
@endcan

@isset($diasSemCardapio)
    @if ($diasSemCardapio->isNotEmpty())
        <div class="alert alert-warning">
            <i class="ti ti-calendar-exclamation"></i>
            <div>Dias sem cardápio nos próximos 7:
                @foreach ($diasSemCardapio as $d)
                    <a href="{{ route('cardapio.index', ['inicio' => $d->toDateString()]) }}">{{ $d->format('d/m') }}</a>@if (! $loop->last), @endif
                @endforeach
            </div>
        </div>
    @endif
@endisset

<div class="grid-2">
    <div class="card mb-3"><div class="card-body">
        <div class="card-title"><i class="ti ti-calendar-event"></i> Cardápio de hoje</div>
        @forelse ($cardapioHoje as $turno => $itens)
            <h3 class="subtitulo">{{ $turno }}</h3>
            @foreach ($itens as $i)
                <div class="report-row"><span class="label">{{ $i->tipo_item }}</span><span class="value">{{ $i->detalhe }}</span></div>
            @endforeach
        @empty
            <p class="text-muted small">Nenhum cardápio cadastrado para hoje.</p>
        @endforelse
    </div></div>

    @isset($ultimasRefeicoes)
        <div class="card mb-3"><div class="card-body">
            <div class="card-title"><i class="ti ti-clock"></i> Últimas refeições</div>
            @forelse ($ultimasRefeicoes as $r)
                <div class="report-row">
                    <span class="label">@datahora($r->horario_entrada) · {{ $r->nome_completo }}</span>
                    <span class="value">@brl($r->valor)</span>
                </div>
            @empty
                <p class="text-muted small">Nenhuma refeição registrada.</p>
            @endforelse
        </div></div>
    @endisset

    @isset($alertasEstoque)
        <div class="card mb-3"><div class="card-body">
            <div class="card-title"><i class="ti ti-alert-triangle"></i> Estoque abaixo do mínimo</div>
            @forelse ($alertasEstoque->take(8) as $e)
                <div class="report-row">
                    <span class="label">{{ $e->nome_produto }} <span class="badge rounded-pill {{ $e->status_estoque === 'Zerado' ? 'pill-red' : 'pill-amber' }}">{{ $e->status_estoque }}</span></span>
                    <span class="value">@qtd($e->quantidade) / @qtd($e->estoque_minimo) {{ $e->unidade_medida }}</span>
                </div>
            @empty
                <p class="text-muted small">Nenhum produto abaixo do mínimo.</p>
            @endforelse
            @if ($alertasEstoque->count() > 8)
                <p><a href="{{ route('estoque.index', ['alertas' => 1]) }}">Ver todos os {{ $alertasEstoque->count() }} alertas</a></p>
            @endif
        </div></div>
    @endisset

    @isset($maisServidos)
        <div class="card mb-3"><div class="card-body">
            <div class="card-title"><i class="ti ti-trophy"></i> Mais servidos nos últimos 7 dias</div>
            @forelse ($maisServidos as $p)
                <div class="report-row"><span class="label">{{ $p->tipo_item }} · {{ $p->detalhe }}</span><span class="value">{{ (int) $p->qtd }}</span></div>
            @empty
                <p class="text-muted small">Sem consumo no período.</p>
            @endforelse
        </div></div>
    @endisset

    @isset($financeiro)
        <div class="card mb-3"><div class="card-body">
            <div class="card-title"><i class="ti ti-cash"></i> Financeiro</div>
            <div class="report-row"><span class="label">Contas a pagar pendentes</span><span class="value">@brl($financeiro['pendente'])</span></div>
            <div class="report-row"><span class="label">Contas vencidas ({{ $financeiro['vencidas']->count() }})</span><span class="value {{ $financeiro['vencidas']->isNotEmpty() ? 'neg' : '' }}">@brl($financeiro['vencidas']->sum('valor'))</span></div>
            <div class="report-row"><span class="label">A receber (de hoje em diante)</span><span class="value">@brl($financeiro['receber'])</span></div>
            <p><a href="{{ route('contas.index') }}">Gerenciar contas</a></p>
        </div></div>
        <div class="card mb-3"><div class="card-body">
            <div class="card-title"><i class="ti ti-arrows-exchange"></i> Caixa dos últimos 7 dias</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Dia</th><th class="text-end">Recargas</th><th class="text-end">Pagamentos</th></tr></thead>
                    <tbody>
                        @forelse ($financeiro['fluxo'] as $f)
                            <tr><td>@data($f->dia)</td><td class="text-end pos">@brl($f->recargas)</td><td class="text-end neg">@brl($f->pagamentos)</td></tr>
                        @empty
                            <tr><td colspan="3" class="vazio">Sem movimentação.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    @endisset
</div>
@endsection
