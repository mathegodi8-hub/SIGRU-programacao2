@extends('layouts.app')

@section('content')
@php $usuario = $carteira->usuario; @endphp
<div class="metric-grid">
    <div class="metric-card"><div class="metric-label">Usuário</div><div class="metric-value menor">{{ $usuario->nome_completo }}</div><div class="text-muted small">{{ $usuario->matricula }} · {{ $usuario->categoria->descricao }}@unless($usuario->ativo) · inativo @endunless</div></div>
    <div class="metric-card accent"><div class="metric-label">Saldo</div><div class="metric-value">@brl($carteira->saldo)</div></div>
</div>

<div class="grid-2">
    @can('recargas.registrar')
        <div class="card mb-3"><div class="card-body">
            <div class="card-title"><i class="ti ti-plus"></i> Recarga no caixa</div>
            <form method="POST" action="{{ route('carteiras.recarregar', $carteira) }}" class="inline-form" onsubmit="return confirm('Confirmar a recarga?')">
                @csrf
                <div class="form-group"><label class="form-label" for="valor">Valor (R$), até 500</label><input class="form-control" type="number" id="valor" name="valor" min="0.01" max="500" step="0.01" value="{{ old('valor') }}" required></div>
                <button class="btn btn-primary"><i class="ti ti-wallet"></i> Recarregar</button>
            </form>
        </div></div>
    @endcan
    @can('carteiras.ajustar')
        <div class="card mb-3"><div class="card-body">
            <div class="card-title"><i class="ti ti-adjustments"></i> Ajuste de saldo (com motivo)</div>
            <form method="POST" action="{{ route('carteiras.ajustar', $carteira) }}" class="inline-form" onsubmit="return confirm('Ajustar o saldo para o valor informado?')">
                @csrf
                <div class="form-group"><label class="form-label" for="novo_saldo">Novo saldo (R$)</label><input class="form-control" type="number" id="novo_saldo" name="novo_saldo" min="0" max="10000" step="0.01" value="{{ old('novo_saldo') }}" required></div>
                <div class="form-group grow"><label class="form-label" for="motivo">Motivo</label><input class="form-control" type="text" id="motivo" name="motivo" maxlength="200" value="{{ old('motivo') }}" required></div>
                <button class="btn btn-outline-secondary">Ajustar</button>
            </form>
        </div></div>
    @endcan
</div>

<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-receipt"></i> Extrato</div>
    @include('partials.extrato', ['linhas' => $extrato, 'comResponsavel' => true])
    {{ $extrato->links() }}
</div></div>
<a href="{{ route('carteiras.index') }}" class="btn btn-outline-secondary">Voltar</a>
@endsection
