@extends('layouts.app')

@section('content')
<div class="metric-grid"><div class="metric-card accent"><div class="metric-label">Saldo atual</div><div class="metric-value">@brl($saldo)</div></div></div>
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-receipt"></i> Extrato da carteira</div>
    @include('partials.extrato', ['linhas' => $extrato])
    {{ $extrato->links() }}
</div></div>
@endsection
