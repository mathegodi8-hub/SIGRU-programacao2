@extends('layouts.app')

@section('content')
<div class="metric-grid">
    <div class="metric-card accent"><div class="metric-label">Meu saldo</div><div class="metric-value">@brl($saldo)</div></div>
    <div class="metric-card"><div class="metric-label">Categoria</div><div class="metric-value">{{ $usuario->categoria->descricao }}</div></div>
    <div class="metric-card"><div class="metric-label">Pessoas esperando</div><div class="metric-value">{{ $esperando }}</div></div>
</div>
<p class="text-muted small mb-3">Matrícula {{ $usuario->matricula }}. Recargas são feitas somente no caixa do RU.</p>

@foreach ($turnosRepeticao as $turno)
    <div class="alert alert-warning">
        <i class="ti ti-alert-triangle"></i>
        <span>Você já fez uma refeição no {{ mb_strtolower($turno) }} de hoje: o próximo prato ou marmitex deste turno sai pelo <strong>preço de visitante</strong>.</span>
    </div>
@endforeach

<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-list-numbers"></i> Fila</div>
    @if ($minhaFila)
        @if ($minhaFila->situacao === 'atendendo')
            <p class="destaque">É a sua vez! Dirija-se ao atendente.</p>
        @else
            <p class="destaque">Você é o {{ $minhaFila->posicao }}º da fila ({{ $minhaFila->tipo_fila }}).</p>
            <p class="text-muted small mb-3">Entrada às @hora($minhaFila->horario_inscricao). Atualize a página para ver a posição.</p>
            <form method="POST" action="{{ route('painel.fila.sair', $minhaFila->id_itens_fila) }}" onsubmit="return confirm('Sair da fila?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger"><i class="ti ti-x"></i> Sair da fila</button>
            </form>
        @endif
    @elseif ($cardapioHoje->isEmpty())
        <p class="text-muted small">Não há cardápio hoje; a fila está fechada.</p>
    @else
        <form method="POST" action="{{ route('painel.fila.entrar') }}" class="inline-form">
            @csrf
            <div class="form-group">
                <label class="form-label" for="id_fila">Tipo de fila</label>
                <select class="form-select" name="id_fila" id="id_fila" required>
                    @foreach ($filas->sortBy('prioridade') as $f)
                        <option value="{{ $f->id_fila }}">{{ $f->tipo_fila }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary"><i class="ti ti-plus"></i> Entrar na fila</button>
        </form>
    @endif
</div></div>

<div class="card mb-3"><div class="card-body">
    <div class="card-title spread">
        <span><i class="ti ti-calendar-event"></i> Cardápio de hoje e meu preço</span>
        <a href="{{ route('cardapio.index') }}" class="btn btn-outline-secondary btn-sm">Ver a semana</a>
    </div>
    @forelse ($cardapioHoje as $turno => $itens)
        <h3 class="subtitulo">{{ $turno }}</h3>
        @foreach ($itens as $i)
            <div class="report-row">
                <span class="label"><strong>{{ $i->tipo_item }}</strong> · {{ $i->detalhe }}</span>
                <span class="value">
                    @if ($i->valor_previsto === null)
                        <span class="text-muted small">indisponível para sua categoria</span>
                    @else
                        @brl($i->valor_previsto)
                        @if ($i->repeticao)<span class="badge rounded-pill pill-amber">visitante</span>@endif
                    @endif
                </span>
            </div>
        @endforeach
    @empty
        <p class="text-muted small">Nenhum cardápio cadastrado para hoje.</p>
    @endforelse
</div></div>

<div class="grid-2">
    <div class="card mb-3"><div class="card-body">
        <div class="card-title spread"><span><i class="ti ti-receipt"></i> Últimas movimentações</span>
            <a href="{{ route('painel.extrato') }}" class="btn btn-outline-secondary btn-sm">Extrato completo</a></div>
        @include('partials.extrato', ['linhas' => $extrato])
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <div class="card-title spread"><span><i class="ti ti-tools-kitchen-2"></i> Últimas refeições</span>
            <a href="{{ route('painel.refeicoes') }}" class="btn btn-outline-secondary btn-sm">Histórico</a></div>
        @include('partials.refeicoes-usuario', ['linhas' => $refeicoes])
    </div></div>
</div>
@endsection
