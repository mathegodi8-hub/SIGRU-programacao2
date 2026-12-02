@extends('layouts.app')

@section('content')
@php $semana = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado']; @endphp
<div class="card mb-3"><div class="card-body">
    <div class="card-title spread">
        <span><i class="ti ti-calendar-event"></i> {{ $inicio->format('d/m') }} a {{ $inicio->copy()->addDays(6)->format('d/m/Y') }}</span>
        <span class="actions">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('cardapio.index', ['inicio' => $inicio->copy()->subDays(7)->toDateString()]) }}">‹ Semana anterior</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('cardapio.index') }}">Hoje</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('cardapio.index', ['inicio' => $inicio->copy()->addDays(7)->toDateString()]) }}">Próxima semana ›</a>
        </span>
    </div>
    @if ($precos)
        <p class="text-muted small">Os valores mostrados são os da sua categoria. A segunda refeição principal no mesmo turno sai pelo preço de visitante.</p>
    @endif
    @if ($podeEditar)
        <form method="POST" action="{{ route('cardapio.copiar') }}" class="inline-form" onsubmit="return confirm('Copiar esta semana? Cardápios já existentes no destino são mantidos.')">
            @csrf
            <input type="hidden" name="origem" value="{{ $inicio->toDateString() }}">
            <div class="form-group">
                <label class="form-label" for="destino">Copiar estes 7 dias para a semana que começa em</label>
                <input class="form-control" type="date" id="destino" name="destino" min="{{ today()->toDateString() }}"
                       value="{{ max($inicio->copy()->addDays(7), today())->toDateString() }}" required>
            </div>
            <button class="btn btn-outline-secondary"><i class="ti ti-copy"></i> Copiar semana</button>
        </form>
    @endif
</div></div>

@foreach ($dias as $dia)
    @php $editavel = $podeEditar && $dia->gte(today()); @endphp
    <div class="card {{ $dia->isToday() ? 'hoje' : '' }} mb-3"><div class="card-body">
        <div class="card-title">{{ $semana[$dia->dayOfWeek] }}, {{ $dia->format('d/m') }} @if ($dia->isToday())<span class="badge rounded-pill pill-purple">hoje</span>@endif</div>
        <div class="grid-2 sem-margem">
            @foreach ($turnos as $turno)
                @php $c = $cardapios->get($dia->toDateString().'|'.$turno); @endphp
                <div class="turno">
                    <div class="spread">
                        <h3 class="subtitulo">{{ $turno }}</h3>
                        @if ($c && $editavel)
                            <form method="POST" action="{{ route('cardapio.destroy', $c) }}" onsubmit="return confirm('Excluir o cardápio inteiro deste turno?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm" title="Excluir cardápio"><i class="ti ti-trash"></i></button>
                            </form>
                        @endif
                    </div>

                    @if (! $c)
                        <p class="text-muted small">Sem cardápio.</p>
                        @if ($editavel)
                            <form method="POST" action="{{ route('cardapio.store') }}">
                                @csrf
                                <input type="hidden" name="data_servico" value="{{ $dia->toDateString() }}">
                                <input type="hidden" name="turno" value="{{ $turno }}">
                                <button class="btn btn-outline-secondary btn-sm"><i class="ti ti-plus"></i> Criar cardápio</button>
                            </form>
                        @endif
                    @else
                        @forelse ($c->itens as $item)
                            <div class="item-cardapio">
                                <div class="spread">
                                    <strong>{{ $item->tipo->descricao }}</strong>
                                    @if ($precos)
                                        <span>@if (isset($precos[$item->id_tipo])) @brl($precos[$item->id_tipo]) @else <span class="text-muted small">indisponível</span> @endif</span>
                                    @endif
                                </div>
                                @if ($editavel)
                                    <div class="actions">
                                        <form method="POST" action="{{ route('cardapio.itens.update', $item) }}" class="inline-form grow">
                                            @csrf @method('PUT')
                                            <input type="text" name="descricao" value="{{ $item->descricao }}" maxlength="200" required aria-label="Descrição do item" class="grow form-control">
                                            <button class="btn btn-outline-secondary btn-sm" title="Salvar"><i class="ti ti-check"></i></button>
                                        </form>
                                        <form method="POST" action="{{ route('cardapio.itens.destroy', $item) }}" onsubmit="return confirm('Remover este item?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm" title="Remover"><i class="ti ti-x"></i></button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted small">{{ $item->descricao }}</span>
                                @endif
                                @can('receitas.ver')
                                    @foreach ($item->receitas as $r)
                                        <div class="text-muted small">Receita: <a href="{{ route('receitas.show', $r) }}">{{ $r->nome }}</a> (@qtd($r->pivot->qtd_necessaria) {{ (float) $r->pivot->qtd_necessaria === 1.0 ? 'porção' : 'porções' }})</div>
                                    @endforeach
                                @endcan
                            </div>
                        @empty
                            <p class="text-muted small">Cardápio sem itens.</p>
                        @endforelse

                        @if ($editavel)
                            <details>
                                <summary>Adicionar item</summary>
                                <form method="POST" action="{{ route('cardapio.itens.store', $c) }}">
                                    @csrf
                                    <div class="row g-3">
                                        <div class="col-md-6"><label class="form-label">Tipo</label>
                                            <select class="form-select" name="id_tipo" required>@foreach ($tipos as $t)<option value="{{ $t->id_tipo }}">{{ $t->descricao }}</option>@endforeach</select></div>
                                        <div class="col-md-6"><label class="form-label">Descrição</label><input class="form-control" type="text" name="descricao" maxlength="200" required></div>
                                        <div class="col-md-6"><label class="form-label">Receita (opcional)</label>
                                            <select class="form-select" name="id_receita"><option value="">—</option>@foreach ($receitas as $r)<option value="{{ $r->id_receita }}">{{ $r->nome }}</option>@endforeach</select></div>
                                        <div class="col-md-6"><label class="form-label">Porções previstas (com receita)</label><input class="form-control" type="number" name="porcoes" min="0.01" step="0.01"></div>
                                    </div>
                                    <button class="btn btn-primary btn-sm" style="margin-top:.75rem">Adicionar</button>
                                </form>
                            </details>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    </div></div>
@endforeach
@endsection
