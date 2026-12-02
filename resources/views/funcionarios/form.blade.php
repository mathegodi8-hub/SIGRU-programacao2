@extends('layouts.app')

@section('content')
@php
    $edicao = $funcionario->exists;
    $marcados = old('privilegios', $funcionario->listaPrivilegios());
@endphp
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-id-badge"></i> {{ $title }}</div>
    <form method="POST" action="{{ $edicao ? route('funcionarios.update', $funcionario->cpf) : route('funcionarios.store') }}">
        @csrf
        @if ($edicao) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="nome_funcionario">Nome</label><input class="form-control" type="text" id="nome_funcionario" name="nome_funcionario" maxlength="100" value="{{ old('nome_funcionario', $funcionario->nome_funcionario) }}" required></div>
            <div class="col-md-6"><label class="form-label" for="cpf">CPF</label>
                <input class="form-control" type="text" id="cpf" name="cpf" maxlength="14" inputmode="numeric" value="{{ old('cpf', $funcionario->cpf) }}" @readonly($edicao) required></div>
            <div class="col-md-6"><label class="form-label" for="cargo">Cargo</label><input class="form-control" type="text" id="cargo" name="cargo" maxlength="50" value="{{ old('cargo', $funcionario->cargo) }}" required></div>
            @if ($edicao)
                <div class="col-md-6"><label class="form-label" for="ativo">Situação</label>
                    <select class="form-select" name="ativo" id="ativo"><option value="1">Ativo</option><option value="0" @selected((string) old('ativo', (int) $funcionario->ativo) === '0')>Inativo (não entra no sistema)</option></select></div>
            @endif
            <div class="col-12">
                <label class="form-label">Privilégios</label>
                <div class="checks">
                    @foreach (\App\Models\Funcionario::PRIVILEGIOS as $valor => $rotulo)
                        <label class="check"><input class="form-check-input" type="checkbox" name="privilegios[]" value="{{ $valor }}" @checked(in_array($valor, $marcados))> {{ $rotulo }}</label>
                    @endforeach
                </div>
            </div>
            @include('partials.endereco', ['registro' => $funcionario])
        </div>
        <div class="actions" style="margin-top:1.25rem">
            <button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Salvar</button>
            <a href="{{ route('funcionarios.index') }}" class="btn btn-outline-secondary">Voltar</a>
        </div>
    </form>
</div></div>
@if ($edicao)
    @include('partials.acesso', ['acesso' => $funcionario->acesso, 'rotaCriar' => route('acessos.funcionario', $funcionario->cpf), 'ehFuncionario' => true])
@endif
@endsection
