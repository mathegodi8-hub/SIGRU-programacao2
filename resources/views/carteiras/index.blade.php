@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-search"></i> Localizar carteira</div>
    <form method="GET" class="inline-form">
        <div class="form-group grow"><label class="form-label" for="busca">Nome ou matrícula</label><input class="form-control" type="search" id="busca" name="busca" value="{{ $busca }}"></div>
        <button class="btn btn-primary">Buscar</button>
        @if ($busca !== '')<a href="{{ route('carteiras.index') }}" class="btn btn-outline-secondary">Limpar</a>@endif
    </form>
</div></div>

<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-wallet"></i> Carteiras digitais</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Usuário</th><th>Categoria</th><th class="text-end">Saldo</th><th></th></tr></thead>
            <tbody>
                @forelse ($carteiras as $c)
                    <tr>
                        <td><strong>{{ $c->nome_completo }}</strong><br><span class="text-muted small">{{ $c->matricula }}@unless($c->ativo) · inativo @endunless</span></td>
                        <td>@include('partials.categoria', ['categoria' => $c->categoria])</td>
                        <td class="text-end {{ $c->saldo <= 0 ? 'neg' : '' }}">@brl($c->saldo)</td>
                        <td><a href="{{ route('carteiras.show', $c->id_carteira) }}" class="btn btn-outline-secondary btn-sm">Extrato e recarga</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="vazio">Nenhuma carteira encontrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $carteiras->links() }}
</div></div>

<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-history"></i> Recargas recentes</div>
    @forelse ($recargas as $h)
        <div class="report-row">
            <span class="label">@datahora($h->data) · {{ $h->carteira->usuario->nome_completo }}</span>
            <span class="value pos">+ @brl($h->valor)</span>
        </div>
    @empty
        <p class="text-muted small">Sem recargas.</p>
    @endforelse
</div></div>
@endsection
