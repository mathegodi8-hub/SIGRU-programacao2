@extends('layouts.app')

@section('content')
<div class="metric-grid">
    <div class="metric-card accent"><div class="metric-label">A pagar (pendente)</div><div class="metric-value">@brl($totalPendente)</div></div>
    <div class="metric-card"><div class="metric-label">Vencido</div><div class="metric-value {{ $totalVencido > 0 ? 'neg' : '' }}">@brl($totalVencido)</div></div>
    <div class="metric-card"><div class="metric-label">A receber</div><div class="metric-value">@brl($totalReceber)</div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <div class="card-title spread">
        <span><i class="ti ti-file-invoice"></i> Contas a pagar</span>
        <span class="actions">
            @foreach (['PENDENTE' => 'Pendentes', 'PAGO' => 'Pagas', 'TODAS' => 'Todas'] as $valor => $rotulo)
                <a href="{{ route('contas.index', ['situacao' => $valor]) }}" class="btn btn-sm {{ $situacao === $valor ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $rotulo }}</a>
            @endforeach
        </span>
    </div>
    <details class="mb-3">
        <summary>Nova conta a pagar</summary>
        <form method="POST" action="{{ route('contas.pagar.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Origem (ex.: FORNECEDOR, CEMIG)</label><input class="form-control" type="text" name="origem" maxlength="20" value="{{ old('origem') }}" required></div>
                <div class="col-md-6"><label class="form-label">Fornecedor (obrigatório se a origem for FORNECEDOR)</label>
                    <select class="form-select" name="cnpj_fornecedor"><option value="">—</option>@foreach ($fornecedores as $f)<option value="{{ $f->cnpj }}">{{ $f->razao_social }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Valor (R$)</label><input class="form-control" type="number" name="valor" min="0.01" step="0.01" required></div>
                <div class="col-md-6"><label class="form-label">Vencimento</label><input class="form-control" type="date" name="data_vencimento" required></div>
            </div>
            <button class="btn btn-primary" style="margin-top:.75rem">Registrar</button>
        </form>
    </details>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Origem</th><th>Valor e vencimento</th><th>Situação</th><th>Ações</th></tr></thead>
            <tbody>
                @forelse ($pagar as $c)
                    @php $vencida = $c->status === 'PENDENTE' && $c->data_vencimento->lt(today()); @endphp
                    <tr>
                        <td><strong>{{ $c->origem }}</strong><br><span class="text-muted small">{{ $c->fornecedor?->razao_social }}</span></td>
                        <td>
                            @if ($c->status === 'PENDENTE')
                                <form method="POST" action="{{ route('contas.pagar.update', $c) }}" class="inline-form">
                                    @csrf @method('PUT')
                                    <input type="number" class="preco form-control" name="valor" min="0.01" step="0.01" value="{{ $c->valor }}" aria-label="Valor">
                                    <input class="form-control" type="date" name="data_vencimento" value="{{ $c->data_vencimento->toDateString() }}" aria-label="Vencimento">
                                    <button class="btn btn-outline-secondary btn-sm" title="Salvar"><i class="ti ti-check"></i></button>
                                </form>
                            @else
                                @brl($c->valor) · venc. @data($c->data_vencimento)
                            @endif
                        </td>
                        <td>
                            @if ($c->status === 'PAGO')<span class="badge rounded-pill pill-green">Paga em @data($c->data_pagamento)</span>
                            @elseif ($vencida)<span class="badge rounded-pill pill-red">Vencida</span>
                            @else<span class="badge rounded-pill pill-amber">Pendente</span>@endif
                        </td>
                        <td>
                            <div class="actions">
                                @if ($c->status === 'PENDENTE')
                                    <form method="POST" action="{{ route('contas.pagar.baixar', $c) }}" onsubmit="return confirm('Marcar como paga?')">@csrf<button class="btn btn-primary btn-sm">Dar baixa</button></form>
                                    <form method="POST" action="{{ route('contas.pagar.destroy', $c) }}" onsubmit="return confirm('Excluir a conta?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" title="Excluir"><i class="ti ti-trash"></i></button></form>
                                @else
                                    <form method="POST" action="{{ route('contas.pagar.reabrir', $c) }}" onsubmit="return confirm('Reabrir a conta?')">@csrf<button class="btn btn-outline-secondary btn-sm">Reabrir</button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="vazio">Nenhuma conta nesta situação.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $pagar->links() }}
</div></div>

<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-cash"></i> Contas a receber</div>
    <details class="mb-3">
        <summary>Nova conta a receber</summary>
        <form method="POST" action="{{ route('contas.receber.store') }}" class="inline-form">
            @csrf
            <div class="form-group grow"><label class="form-label">Origem</label><input class="form-control" type="text" name="origem" maxlength="50" required></div>
            <div class="form-group"><label class="form-label">Valor (R$)</label><input class="form-control" type="number" name="valor" min="0.01" step="0.01" required></div>
            <div class="form-group"><label class="form-label">Data prevista</label><input class="form-control" type="date" name="data_prevista" required></div>
            <button class="btn btn-primary">Registrar</button>
        </form>
    </details>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Data prevista</th><th>Origem</th><th class="text-end">Valor</th><th></th></tr></thead>
            <tbody>
                @forelse ($receber as $r)
                    <tr>
                        <td>@data($r->data_prevista)</td><td>{{ $r->origem }}</td><td class="text-end">@brl($r->valor)</td>
                        <td><form method="POST" action="{{ route('contas.receber.destroy', $r) }}" onsubmit="return confirm('Excluir o lançamento?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" title="Excluir"><i class="ti ti-trash"></i></button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="vazio">Nenhum lançamento.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $receber->links() }}
</div></div>
@endsection
