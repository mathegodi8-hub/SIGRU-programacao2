@extends('layouts.app')

@section('content')
@php $edicao = $usuario->exists; @endphp
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti {{ $edicao ? 'ti-edit' : 'ti-user-plus' }}"></i> {{ $title }}</div>
    <form method="POST" action="{{ $edicao ? route('usuarios.update', $usuario) : route('usuarios.store') }}">
        @csrf
        @if ($edicao) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="nome_completo">Nome completo</label><input class="form-control" type="text" id="nome_completo" name="nome_completo" maxlength="100" value="{{ old('nome_completo', $usuario->nome_completo) }}" required></div>
            <div class="col-md-6"><label class="form-label" for="matricula">Matrícula / SIAPE</label><input class="form-control" type="number" id="matricula" name="matricula" min="1" value="{{ old('matricula', $usuario->matricula) }}" required></div>
            <div class="col-md-6"><label class="form-label" for="id_categoria">Categoria (professor: Servidor)</label>
                <select class="form-select" name="id_categoria" id="id_categoria" required>
                    <option value="">Selecione...</option>
                    @foreach ($categorias as $c)<option value="{{ $c->id_categoria }}" @selected(old('id_categoria', $usuario->id_categoria) == $c->id_categoria)>{{ $c->descricao }}</option>@endforeach
                </select></div>
            @include('partials.endereco', ['registro' => $usuario])
        </div>
        <div class="actions" style="margin-top:1.25rem">
            <button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Salvar</button>
            <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Voltar</a>
        </div>
    </form>
</div></div>
@if ($edicao && $usuario->ativo)
    @include('partials.acesso', ['acesso' => $usuario->acesso, 'rotaCriar' => route('acessos.usuario', $usuario), 'ehFuncionario' => false])
@endif
@endsection
