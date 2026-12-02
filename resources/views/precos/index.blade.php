@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-tag"></i> Preço por tipo de item e categoria</div>
    @can('precos.editar')
        <form method="POST" action="{{ route('precos.update') }}">
            @csrf @method('PUT')
    @endcan
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Tipo de item</th>@foreach ($categorias as $c)<th class="text-end">{{ $c->descricao }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($tipos as $t)
                    <tr>
                        <td><strong>{{ $t->descricao }}</strong><br><span class="text-muted small">{{ $t->refeicao_principal ? 'refeição principal' : 'não conta como refeição' }}</span></td>
                        @foreach ($categorias as $c)
                            @php $v = $precos[$t->id_tipo.'-'.$c->id_categoria] ?? null; @endphp
                            <td class="text-end">
                                @can('precos.editar')
                                    <input type="number" class="preco form-control" step="0.01" min="0.01" max="1000"
                                           name="precos[{{ $t->id_tipo }}][{{ $c->id_categoria }}]" value="{{ $v }}"
                                           placeholder="—" aria-label="{{ $t->descricao }} para {{ $c->descricao }}">
                                @else
                                    @if ($v === null) — @else @brl($v) @endif
                                @endcan
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="text-muted small">Célula vazia: o item não é vendido para a categoria. A coluna Visitante também é o preço da segunda refeição principal do mesmo turno.</p>
    @can('precos.editar')
            <button class="btn btn-primary" style="margin-top:.75rem"><i class="ti ti-device-floppy"></i> Salvar preços</button>
        </form>
    @endcan
</div></div>

@can('precos.editar')
    <div class="card mb-3"><div class="card-body">
        <div class="card-title"><i class="ti ti-plus"></i> Novo tipo de item</div>
        <form method="POST" action="{{ route('precos.tipos.store') }}" class="inline-form">
            @csrf
            <div class="form-group"><label class="form-label" for="descricao">Descrição</label><input class="form-control" type="text" id="descricao" name="descricao" maxlength="50" required></div>
            <div class="form-group"><label class="form-label" for="principal">Conta como refeição?</label>
                <select class="form-select" name="refeicao_principal" id="principal"><option value="1">Sim (prato ou marmitex)</option><option value="0">Não (sobremesa, bebida...)</option></select></div>
            <button class="btn btn-outline-secondary">Criar</button>
        </form>
    </div></div>

    <div class="card mb-3"><div class="card-body">
        <div class="card-title"><i class="ti ti-history"></i> Histórico de alterações</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Data</th><th>Tipo</th><th>Categoria</th><th class="text-end">De</th><th class="text-end">Para</th><th>Responsável</th></tr></thead>
                <tbody>
                    @forelse ($historico as $h)
                        <tr>
                            <td>@datahora($h->data)</td><td>{{ $h->tipo?->descricao }}</td><td>{{ $h->categoria?->descricao }}</td>
                            <td class="text-end">@if ($h->valor_anterior === null) — @else @brl($h->valor_anterior) @endif</td>
                            <td class="text-end">@if ($h->valor_novo === null) — @else @brl($h->valor_novo) @endif</td>
                            <td>{{ $h->conta?->funcionario?->nome_funcionario ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="vazio">Nenhuma alteração registrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div></div>
@endcan
@endsection
