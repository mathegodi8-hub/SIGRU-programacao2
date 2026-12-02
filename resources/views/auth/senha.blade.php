@extends('layouts.app')

@section('content')
@if ($obrigatoria)
    <div class="alert alert-warning"><i class="ti ti-lock"></i> Você entrou com uma senha temporária. Crie a sua senha para continuar.</div>
@endif
<div class="card narrow mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-key"></i> Trocar senha</div>
    <form method="POST" action="{{ route('senha.update') }}">
        @csrf @method('PUT')
        <div class="form-group mb-3">
            <label class="form-label" for="senha_atual">Senha atual</label>
            <input class="form-control" type="password" id="senha_atual" name="senha_atual" autocomplete="current-password" required>
        </div>
        <div class="form-group mb-3">
            <label class="form-label" for="senha">Nova senha (mínimo de 8 caracteres)</label>
            <input class="form-control" type="password" id="senha" name="senha" autocomplete="new-password" minlength="8" maxlength="72" required>
        </div>
        <div class="form-group mb-3">
            <label class="form-label" for="senha_confirmation">Repita a nova senha</label>
            <input class="form-control" type="password" id="senha_confirmation" name="senha_confirmation" autocomplete="new-password" minlength="8" maxlength="72" required>
        </div>
        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> Salvar nova senha</button>
    </form>
</div></div>
@endsection
