@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="card-title spread">
        <span><i class="ti ti-truck"></i> Fornecedores</span>
        <a href="{{ route('fornecedores.create') }}" class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> Novo fornecedor</a>
    </div>
    <form method="GET" class="inline-form mb-3">
        <div class="form-group grow"><label class="form-label" for="busca">Razão social ou CNPJ</label><input class="form-control" type="search" id="busca" name="busca" value="{{ $busca }}"></div>
        <button class="btn btn-outline-secondary">Buscar</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Razão social</th><th>CNPJ</th><th>Telefone</th><th>Endereço</th><th>Ações</th></tr></thead>
            <tbody>
                @forelse ($fornecedores as $f)
                    <tr>
                        <td><strong>{{ $f->razao_social }}</strong></td>
                        <td>{{ $f->cnpj }}</td>
                        <td>{{ $f->telefone ?? '—' }}</td>
                        <td class="text-muted small">{{ $f->endereco }}, {{ $f->bairro->descricao }} — {{ $f->bairro->cidade->descricao }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('fornecedores.edit', $f->cnpj) }}" class="btn btn-outline-secondary btn-sm"><i class="ti ti-edit"></i> Editar</a>
                                <form method="POST" action="{{ route('fornecedores.destroy', $f->cnpj) }}" onsubmit="return confirm('Excluir o fornecedor?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" title="Excluir"><i class="ti ti-trash"></i></button></form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="vazio">Nenhum fornecedor encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $fornecedores->links() }}
</div></div>
@endsection
