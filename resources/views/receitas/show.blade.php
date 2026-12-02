@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-chef-hat"></i> {{ $receita->nome }} · rende @qtd($receita->rendimento) porções</div>
    @can('receitas.editar')
        <form method="POST" action="{{ route('receitas.update', $receita) }}">
            @csrf @method('PUT')
            @include('receitas._campos')
            <button class="btn btn-primary" style="margin-top:1rem">Salvar alterações</button>
        </form>
    @else
        <p class="preparo">{{ $receita->preparo }}</p>
    @endcan
</div></div>

<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-salad"></i> Ingredientes (por rendimento completo)</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Produto</th><th class="text-end">Quantidade</th><th class="text-end">Em estoque</th>@can('receitas.editar')<th></th>@endcan</tr></thead>
            <tbody>
                @forelse ($receita->ingredientes as $i)
                    <tr>
                        <td>{{ $i->produto->nome_produto }}</td>
                        <td class="text-end">@qtd($i->qtd_produto) {{ $i->produto->unidade_medida }}</td>
                        <td class="text-end">@qtd($i->produto->estoque?->quantidade ?? 0) {{ $i->produto->unidade_medida }}</td>
                        @can('receitas.editar')
                            <td>
                                <form method="POST" action="{{ route('receitas.ingredientes.destroy', [$receita, $i]) }}" onsubmit="return confirm('Remover o ingrediente?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm" title="Remover"><i class="ti ti-x"></i></button>
                                </form>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="4" class="vazio">Sem ingredientes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @can('receitas.editar')
        <form method="POST" action="{{ route('receitas.ingredientes.store', $receita) }}" class="inline-form" style="margin-top:1rem">
            @csrf
            <div class="form-group grow"><label class="form-label">Produto</label>
                <select class="form-select" name="id_produto" required><option value="">Selecione...</option>@foreach ($produtos as $p)<option value="{{ $p->id_produto }}">{{ $p->nome_produto }} ({{ $p->unidade_medida }})</option>@endforeach</select></div>
            <div class="form-group"><label class="form-label">Quantidade</label><input class="form-control" type="number" name="qtd_produto" min="0.01" step="0.01" required></div>
            <button class="btn btn-outline-secondary">Adicionar ingrediente</button>
        </form>
    @endcan
</div></div>

@can('estoque.movimentar')
    <div class="card mb-3"><div class="card-body">
        <div class="card-title"><i class="ti ti-flame"></i> Registrar produção</div>
        <p class="text-muted small mb-3">Baixa os ingredientes proporcionalmente às porções. Se faltar um deles, nada é baixado.</p>
        <form method="POST" action="{{ route('receitas.produzir', $receita) }}" class="inline-form" onsubmit="return confirm('Baixar os ingredientes do estoque?')">
            @csrf
            <div class="form-group"><label class="form-label" for="porcoes">Porções produzidas</label><input class="form-control" type="number" id="porcoes" name="porcoes" min="0.01" step="0.01" value="{{ old('porcoes') }}" required></div>
            <button class="btn btn-primary">Produzir</button>
        </form>
    </div></div>
@endcan

<div class="actions">
    <a href="{{ route('receitas.index') }}" class="btn btn-outline-secondary">Voltar</a>
    @can('receitas.editar')
        <form method="POST" action="{{ route('receitas.destroy', $receita) }}" onsubmit="return confirm('Excluir a receita?')">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger">Excluir receita</button>
        </form>
    @endcan
</div>
@endsection
