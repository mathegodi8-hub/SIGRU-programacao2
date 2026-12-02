@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-history"></i> Movimentações</div>
    <p class="text-muted small mb-3">Movimentos não são alterados nem apagados: um erro é corrigido com um novo movimento.</p>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Data</th><th>Produto</th><th>Tipo</th><th class="text-end">Quantidade</th><th>Fornecedor</th><th>Responsável</th></tr></thead>
            <tbody>
                @forelse ($movimentos as $m)
                    <tr>
                        <td class="text-nowrap">@datahora($m->data_movimento)</td>
                        <td>{{ $m->produto->nome_produto }}</td>
                        <td><span class="badge rounded-pill {{ $m->tipo_movimento === 'ENTRADA' ? 'pill-green' : 'pill-red' }}">{{ $m->tipo_movimento === 'ENTRADA' ? 'Entrada' : 'Saída' }}</span></td>
                        <td class="text-end">@qtd($m->quantidade_mov) {{ $m->produto->unidade_medida }}</td>
                        <td>{{ $m->fornecedor?->razao_social ?? '—' }}</td>
                        <td class="text-muted small">{{ $m->conta?->funcionario?->nome_funcionario ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="vazio">Nenhuma movimentação.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $movimentos->links() }}
</div></div>
<a href="{{ route('estoque.index') }}" class="btn btn-outline-secondary">Voltar ao estoque</a>
@endsection
