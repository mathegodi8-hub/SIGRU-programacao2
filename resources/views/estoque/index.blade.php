@extends('layouts.app')

@section('content')
<div class="metric-grid">
    <div class="metric-card {{ $totalAlertas ? 'accent' : '' }}"><div class="metric-label">Produtos abaixo do mínimo</div><div class="metric-value">{{ $totalAlertas }}</div></div>
</div>

@can('estoque.movimentar')
    <div class="card mb-3"><div class="card-body">
        <div class="card-title"><i class="ti ti-arrows-exchange"></i> Registrar movimentação</div>
        <form method="POST" action="{{ route('estoque.movimentar') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Produto</label>
                    <select class="form-select" name="id_produto" required><option value="">Selecione...</option>
                        @foreach ($produtos as $p)<option value="{{ $p->id_produto }}" @selected(old('id_produto') == $p->id_produto)>{{ $p->nome_produto }} ({{ $p->unidade_medida }})</option>@endforeach
                    </select></div>
                <div class="col-md-6"><label class="form-label">Tipo</label>
                    <select class="form-select" name="tipo_movimento" required>
                        <option value="ENTRADA" @selected(old('tipo_movimento') === 'ENTRADA')>Entrada</option>
                        <option value="SAIDA" @selected(old('tipo_movimento') === 'SAIDA')>Saída</option>
                    </select></div>
                <div class="col-md-6"><label class="form-label">Quantidade</label><input class="form-control" type="number" name="quantidade_mov" min="0.001" step="0.001" value="{{ old('quantidade_mov') }}" required></div>
                <div class="col-md-6"><label class="form-label">Fornecedor (somente entrada)</label>
                    <select class="form-select" name="cnpj_fornecedor"><option value="">—</option>
                        @foreach ($fornecedores as $f)<option value="{{ $f->cnpj }}" @selected(old('cnpj_fornecedor') == $f->cnpj)>{{ $f->razao_social }}</option>@endforeach
                    </select></div>
            </div>
            <button class="btn btn-primary" style="margin-top:1rem">Registrar</button>
        </form>
        <details style="margin-top:1rem">
            <summary>Cadastrar nova mercadoria</summary>
            <form method="POST" action="{{ route('estoque.produtos.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Nome</label><input class="form-control" type="text" name="nome_produto" maxlength="100" value="{{ old('nome_produto') }}" required></div>
                    <div class="col-md-6"><label class="form-label">Categoria</label>
                        <select class="form-select" name="id_tipo_produto" required><option value="">Selecione...</option>
                            @foreach ($tiposProduto as $t)<option value="{{ $t->id_tipo }}" @selected(old('id_tipo_produto') == $t->id_tipo)>{{ $t->descricao_tipo }}</option>@endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Unidade</label>
                        <select class="form-select" name="unidade_medida">@foreach ($unidades as $u)<option @selected(old('unidade_medida') === $u)>{{ $u }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label">Estoque mínimo</label><input class="form-control" type="number" name="estoque_minimo" min="0" step="0.001" value="{{ old('estoque_minimo', 0) }}" required></div>
                    <div class="col-md-6"><label class="form-label">Quantidade inicial (opcional)</label><input class="form-control" type="number" name="quantidade_inicial" min="0" step="0.001" value="{{ old('quantidade_inicial') }}"></div>
                </div>
                <button class="btn btn-primary" style="margin-top:1rem">Cadastrar</button>
            </form>
        </details>
    </div></div>
@endcan

<div class="card mb-3"><div class="card-body">
    <div class="card-title spread">
        <span><i class="ti ti-package"></i> Estoque atual</span>
        <a href="{{ route('estoque.movimentos') }}" class="btn btn-outline-secondary btn-sm"><i class="ti ti-history"></i> Histórico de movimentações</a>
    </div>
    <form method="GET" class="inline-form mb-3">
        <div class="form-group grow"><label class="form-label" for="busca">Produto</label><input class="form-control" type="search" id="busca" name="busca" value="{{ $busca }}"></div>
        <label class="check"><input class="form-check-input" type="checkbox" name="alertas" value="1" @checked($somenteAlertas)> Só abaixo do mínimo</label>
        <button class="btn btn-outline-secondary">Filtrar</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Produto</th><th>Categoria</th><th class="text-end">Quantidade</th><th>Mínimo</th><th>Atualizado</th><th>Situação</th></tr></thead>
            <tbody>
                @forelse ($estoque as $e)
                    <tr>
                        <td><strong>{{ $e->nome_produto }}</strong></td>
                        <td>{{ $e->descricao_tipo }}</td>
                        <td class="text-end"><strong>@qtd($e->quantidade)</strong> {{ $e->unidade_medida }}</td>
                        <td>
                            @can('estoque.movimentar')
                                <form method="POST" action="{{ route('estoque.produtos.update', $e->id_produto) }}" class="inline-form">
                                    @csrf @method('PUT')
                                    <input type="number" class="preco form-control" name="estoque_minimo" min="0" step="0.001" value="{{ (float) $e->estoque_minimo }}" aria-label="Estoque mínimo de {{ $e->nome_produto }}">
                                    <button class="btn btn-outline-secondary btn-sm" title="Salvar mínimo"><i class="ti ti-check"></i></button>
                                </form>
                            @else
                                @qtd($e->estoque_minimo)
                            @endcan
                        </td>
                        <td class="text-muted small">@datahora($e->data_atualizacao)</td>
                        <td><span class="badge rounded-pill pill-{{ ['Zerado' => 'red', 'Baixo' => 'amber', 'OK' => 'green'][$e->status_estoque] }}">{{ $e->status_estoque }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="vazio">Nenhum produto encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $estoque->links() }}
</div></div>
@endsection
