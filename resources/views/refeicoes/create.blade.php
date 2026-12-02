@extends('layouts.app')

@section('content')
<div class="metric-grid">
    <div class="metric-card"><div class="metric-label">Usuário</div><div class="metric-value menor">{{ $usuario->nome_completo }}</div><div class="text-muted small">{{ $usuario->matricula }} · fila {{ $item->fila->tipo_fila }}</div></div>
    <div class="metric-card"><div class="metric-label">Categoria</div><div class="metric-value menor">{{ $usuario->categoria->descricao }}</div></div>
    <div class="metric-card accent"><div class="metric-label">Saldo</div><div class="metric-value">@brl($saldo)</div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-tools-kitchen-2"></i> Escolha o item do cardápio de hoje</div>
    @if ($turnos->isEmpty())
        <p class="text-muted small">Não há cardápio cadastrado para hoje.</p>
    @else
        <form method="POST" action="{{ route('refeicoes.store', $item->id_itens_fila) }}">
            @csrf
            @foreach ($turnos as $turno => $itens)
                <h3 class="subtitulo">{{ $turno }}</h3>
                @if ($itens->contains('repeticao', true))
                    <div class="alert alert-warning"><i class="ti ti-alert-triangle"></i> <span>Segunda refeição neste turno: prato e marmitex saem pelo preço de visitante.</span></div>
                @endif
                @foreach ($itens as $i)
                    @php $indisponivel = $i->valor_previsto === null || $i->valor_previsto > $saldo; @endphp
                    <label class="opcao {{ $indisponivel ? 'indisponivel' : '' }}">
                        <input class="form-check-input" type="radio" name="id_itens_cardapio" value="{{ $i->id_itens_cardapio }}" required @disabled($indisponivel)>
                        <span class="opcao-nome"><strong>{{ $i->tipo_item }}</strong><span>{{ $i->detalhe }}</span></span>
                        <span class="opcao-preco">
                            @if ($i->valor_previsto === null)
                                sem preço cadastrado
                            @else
                                @brl($i->valor_previsto)
                                @if ($i->repeticao)<span class="badge rounded-pill pill-amber">visitante</span>@endif
                                @if ($i->valor_previsto > $saldo)<span class="badge rounded-pill pill-red">saldo insuficiente</span>@endif
                            @endif
                        </span>
                    </label>
                @endforeach
            @endforeach
            <div class="actions" style="margin-top:1rem">
                <button type="submit" class="btn btn-primary"><i class="ti ti-check"></i> Registrar e cobrar</button>
                <a href="{{ route('carteiras.show', $usuario->carteira) }}" class="btn btn-outline-secondary"><i class="ti ti-wallet"></i> Recarregar carteira</a>
                <a href="{{ route('fila.index') }}" class="btn btn-outline-secondary">Voltar à fila</a>
            </div>
        </form>
    @endif
</div></div>
@endsection
