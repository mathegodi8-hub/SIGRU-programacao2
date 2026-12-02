@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="card-title spread">
        <span><i class="ti ti-users"></i> Usuários {{ $situacao }}</span>
        @can('usuarios.gerenciar')<a href="{{ route('usuarios.create') }}" class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> Novo usuário</a>@endcan
    </div>
    <form method="GET" class="inline-form mb-3">
        <div class="form-group grow"><label class="form-label" for="busca">Nome ou matrícula</label><input class="form-control" type="search" id="busca" name="busca" value="{{ $busca }}"></div>
        <div class="form-group"><label class="form-label" for="situacao">Situação</label>
            <select class="form-select" name="situacao" id="situacao"><option value="ativos">Ativos</option><option value="inativos" @selected($situacao === 'inativos')>Inativos</option></select></div>
        <button class="btn btn-outline-secondary">Filtrar</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Matrícula</th><th>Nome</th><th>Categoria</th><th class="text-end">Saldo</th><th>Acesso</th>@can('usuarios.gerenciar')<th>Ações</th>@endcan</tr></thead>
            <tbody>
                @forelse ($usuarios as $u)
                    <tr>
                        <td>{{ $u->matricula }}</td>
                        <td><strong>{{ $u->nome_completo }}</strong></td>
                        <td>@include('partials.categoria', ['categoria' => $u->categoria->descricao])</td>
                        <td class="text-end">@brl($u->carteira?->saldo ?? 0)</td>
                        <td>
                            @if (! $u->acesso)<span class="badge rounded-pill pill-gray">sem acesso</span>
                            @elseif ($u->acesso->ativo)<span class="badge rounded-pill pill-green">ativo</span>
                            @else<span class="badge rounded-pill pill-red">desativado</span>@endif
                        </td>
                        @can('usuarios.gerenciar')
                            <td>
                                <div class="actions">
                                    <a href="{{ route('usuarios.edit', $u) }}" class="btn btn-outline-secondary btn-sm"><i class="ti ti-edit"></i> Editar</a>
                                    @if ($u->ativo)
                                        <form method="POST" action="{{ route('usuarios.destroy', $u) }}" onsubmit="return confirm('Excluir este usuário? Se houver histórico, ele será apenas desativado.')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm"><i class="ti ti-trash"></i> Excluir</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('usuarios.reativar', $u) }}">@csrf<button class="btn btn-outline-secondary btn-sm">Reativar</button></form>
                                    @endif
                                </div>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="vazio">Nenhum usuário encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $usuarios->links() }}
</div></div>
@endsection
