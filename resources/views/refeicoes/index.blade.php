@extends('layouts.app')

@section('content')
@if ($podeEscolher)
    <div class="card mb-3"><div class="card-body">
        <form method="GET" class="inline-form">
            <div class="form-group"><label class="form-label" for="data">Data</label><input class="form-control" type="date" id="data" name="data" value="{{ $data }}"></div>
            <button class="btn btn-primary">Ver</button>
        </form>
    </div></div>
@endif
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-tools-kitchen-2"></i> Refeições de @data($data)</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Entrada</th><th>Usuário</th><th>Item</th><th class="text-end">Valor</th><th>Saída</th>@can('refeicoes.estornar')<th>Estorno</th>@endcan</tr></thead>
            <tbody>
                @forelse ($refeicoes as $r)
                    <tr>
                        <td>@hora($r->horario_entrada)</td>
                        <td><strong>{{ $r->nome_completo }}</strong><br><span class="text-muted small">{{ $r->matricula }}</span></td>
                        <td>{{ $r->tipo_item }} · {{ $r->turno }}<br><span class="text-muted small">{{ $r->detalhe }}</span></td>
                        <td class="text-end">@brl($r->valor)
                            @if ($r->motivo_preco === 'REPETICAO')<br><span class="badge rounded-pill pill-amber">visitante</span>@endif
                        </td>
                        <td>
                            @if ($r->estornada_em)
                                <span class="badge rounded-pill pill-teal">Estornada</span><br><span class="text-muted small">{{ $r->motivo_estorno }}</span>
                            @elseif ($r->horario_saida)
                                @hora($r->horario_saida)
                            @else
                                <form method="POST" action="{{ route('refeicoes.saida', $r->id_refeicao) }}">
                                    @csrf
                                    <button class="btn btn-outline-secondary btn-sm"><i class="ti ti-logout"></i> Registrar saída</button>
                                </form>
                            @endif
                        </td>
                        @can('refeicoes.estornar')
                            <td>
                                @unless ($r->estornada_em)
                                    <form method="POST" action="{{ route('refeicoes.estornar', $r->id_refeicao) }}" class="inline-form" onsubmit="return confirm('Estornar esta refeição?')">
                                        @csrf
                                        <input class="form-control" type="text" name="motivo" placeholder="Motivo" maxlength="200" required aria-label="Motivo do estorno">
                                        <button class="btn btn-outline-danger btn-sm">Estornar</button>
                                    </form>
                                @endunless
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="6" class="vazio">Nenhuma refeição nesta data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $refeicoes->links() }}
</div></div>
@endsection
