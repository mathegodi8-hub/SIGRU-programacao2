@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-plus"></i> Nova receita</div>
    <form method="POST" action="{{ route('receitas.store') }}">
        @csrf
        @include('receitas._campos')
        <div class="actions" style="margin-top:1rem">
            <button class="btn btn-primary">Salvar</button>
            <a href="{{ route('receitas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div></div>
@endsection
