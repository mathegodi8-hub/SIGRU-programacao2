@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-tools-kitchen-2"></i> Histórico de refeições</div>
    @include('partials.refeicoes-usuario', ['linhas' => $refeicoes])
    {{ $refeicoes->links() }}
</div></div>
@endsection
