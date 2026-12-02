@extends('layouts.app')

@section('content')
<div id="avisos" aria-live="polite"></div>

<div class="metric-grid">
    <div class="metric-card accent"><div class="metric-label">Em espera</div><div class="metric-value" data-contador="espera">{{ $dados['contadores']['espera'] }}</div></div>
    <div class="metric-card"><div class="metric-label">Em atendimento</div><div class="metric-value" data-contador="atendendo">{{ $dados['contadores']['atendendo'] }}</div></div>
    <div class="metric-card"><div class="metric-label">Atendidos hoje</div><div class="metric-value" data-contador="finalizado">{{ $dados['contadores']['finalizado'] }}</div></div>
</div>

<div class="grid-2">
    <div class="card mb-3"><div class="card-body">
        <div class="card-title"><i class="ti ti-bell-ringing"></i> Próximo atendimento</div>
        <p class="text-muted small mb-3">Chama primeiro a fila preferencial e, em cada fila, quem chegou antes.</p>
        <form method="POST" action="{{ route('fila.chamar') }}">
            @csrf
            <button class="btn btn-primary" id="chamar-proximo" @disabled($dados['contadores']['espera'] === 0)><i class="ti ti-player-play"></i> Chamar próximo</button>
        </form>
    </div></div>
    <div class="card mb-3"><div class="card-body">
        <div class="card-title"><i class="ti ti-user-plus"></i> Colocar na fila</div>
        <form method="POST" action="{{ route('fila.store') }}" class="inline-form" id="form-entrar">
            @csrf
            <div class="form-group">
                <label class="form-label" for="matricula">Matrícula</label>
                <input class="form-control" type="number" id="matricula" name="matricula" min="1" value="{{ old('matricula') }}" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="id_fila">Fila</label>
                <select class="form-select" name="id_fila" id="id_fila" required>
                    @foreach ($filas->sortBy('prioridade') as $f)
                        <option value="{{ $f->id_fila }}" @selected(old('id_fila') == $f->id_fila)>{{ $f->tipo_fila }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary"><i class="ti ti-plus"></i> Adicionar</button>
        </form>
    </div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-list-numbers"></i> Fila de hoje
        <span class="text-muted small atualizado" id="atualizado" role="status">atualiza sozinha a cada 5 segundos</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Pos.</th><th>Usuário</th><th>Categoria</th><th>Fila</th><th>Entrada</th><th>Situação</th><th>Ações</th></tr></thead>
            <tbody id="fila-corpo" data-url="{{ route('fila.dados') }}"></tbody>
        </table>
    </div>
</div></div>

<script type="application/json" id="fila-dados">@json($dados)</script>
@endsection

@push('scripts')
<script src="{{ asset('js/fila.js') }}"></script>
@endpush
