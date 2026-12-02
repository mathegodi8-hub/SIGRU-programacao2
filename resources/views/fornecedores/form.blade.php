@extends('layouts.app')

@section('content')
@php $edicao = $fornecedor->exists; @endphp
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-truck"></i> {{ $title }}</div>
    <form method="POST" action="{{ $edicao ? route('fornecedores.update', $fornecedor->cnpj) : route('fornecedores.store') }}">
        @csrf
        @if ($edicao) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="razao_social">Razão social</label><input class="form-control" type="text" id="razao_social" name="razao_social" maxlength="100" value="{{ old('razao_social', $fornecedor->razao_social) }}" required></div>
            <div class="col-md-6"><label class="form-label" for="cnpj">CNPJ</label><input class="form-control" type="text" id="cnpj" name="cnpj" maxlength="18" inputmode="numeric" value="{{ old('cnpj', $fornecedor->cnpj) }}" @readonly($edicao) required></div>
            <div class="col-md-6"><label class="form-label" for="telefone">Telefone</label><input class="form-control" type="text" id="telefone" name="telefone" maxlength="15" value="{{ old('telefone', $fornecedor->telefone) }}"></div>
            @include('partials.endereco', ['registro' => $fornecedor])
        </div>
        <div class="actions" style="margin-top:1.25rem">
            <button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Salvar</button>
            <a href="{{ route('fornecedores.index') }}" class="btn btn-outline-secondary">Voltar</a>
        </div>
    </form>
</div></div>
@endsection
