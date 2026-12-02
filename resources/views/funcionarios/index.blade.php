@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="card-title spread">
        <span><i class="ti ti-id-badge"></i> Funcionários</span>
        <a href="{{ route('funcionarios.create') }}" class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> Novo funcionário</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nome</th><th>CPF</th><th>Privilégios</th><th>Perfil de acesso</th><th>Situação</th><th></th></tr></thead>
            <tbody>
                @foreach ($funcionarios as $f)
                    <tr>
                        <td><strong>{{ $f->nome_funcionario }}</strong><br><span class="text-muted small">{{ $f->cargo }}</span></td>
                        <td>{{ $f->cpf }}</td>
                        <td>@foreach ($f->listaPrivilegios() as $p)<span class="badge rounded-pill pill-gray">{{ $p }}</span> @endforeach</td>
                        <td>{{ $f->acesso ? $f->acesso->perfilNome() : '—' }}@if ($f->acesso && ! $f->acesso->ativo) <span class="badge rounded-pill pill-red">desativado</span>@endif</td>
                        <td><span class="badge rounded-pill {{ $f->ativo ? 'pill-green' : 'pill-red' }}">{{ $f->ativo ? 'Ativo' : 'Inativo' }}</span></td>
                        <td><a href="{{ route('funcionarios.edit', $f->cpf) }}" class="btn btn-outline-secondary btn-sm"><i class="ti ti-edit"></i> Editar</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $funcionarios->links() }}
</div></div>
@endsection
