@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="actions mb-3">
        @foreach ($secoes as $chave => $nome)
            <a href="{{ route('relatorios.index', ['secao' => $chave, 'data_inicio' => $inicio, 'data_fim' => $fim]) }}"
               class="btn btn-sm {{ $atual === $chave ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $nome }}</a>
        @endforeach
    </div>
    @if ($somenteHoje)
        <p class="text-muted small mb-3">Relatório do dia @data($inicio).</p>
    @else
        <form method="GET" class="inline-form mb-3">
            <input type="hidden" name="secao" value="{{ $atual }}">
            <div class="form-group"><label class="form-label" for="data_inicio">Data inicial</label><input class="form-control" type="date" id="data_inicio" name="data_inicio" value="{{ $inicio }}"></div>
            <div class="form-group"><label class="form-label" for="data_fim">Data final</label><input class="form-control" type="date" id="data_fim" name="data_fim" value="{{ $fim }}"></div>
            <button class="btn btn-primary"><i class="ti ti-filter"></i> Aplicar</button>
            @foreach (['7 dias' => today()->subDays(6), '30 dias' => today()->subDays(29), 'Este mês' => today()->startOfMonth()] as $rotulo => $de)
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('relatorios.index', ['secao' => $atual, 'data_inicio' => $de->toDateString(), 'data_fim' => today()->toDateString()]) }}">{{ $rotulo }}</a>
            @endforeach
        </form>
    @endif
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('relatorios.exportar', ['secao' => $atual, 'data_inicio' => $inicio, 'data_fim' => $fim]) }}">
        <i class="ti ti-download"></i> Exportar CSV
    </a>
</div></div>

@foreach ($tabelas as $tabela)
    <div class="card mb-3"><div class="card-body">
        <div class="card-title">{{ $tabela['titulo'] }}</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr>@foreach ($tabela['colunas'] as $coluna)<th>{{ $coluna }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse ($tabela['linhas'] as $linha)
                        <tr>@foreach ($linha as $valor)<td>{{ $valor }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($tabela['colunas']) }}" class="vazio">Nada a mostrar.</td></tr>
                    @endforelse
                    @if ($tabela['total'])
                        <tr class="total">@foreach ($tabela['total'] as $valor)<td><strong>{{ $valor }}</strong></td>@endforeach</tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div></div>
@endforeach
@endsection
