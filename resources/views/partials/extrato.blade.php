@php
    $tipos = [
        'SALDO_INICIAL' => ['Saldo inicial', 'gray'], 'RECARGA' => ['Recarga', 'green'],
        'REFEICAO' => ['Refeição', 'purple'], 'ESTORNO' => ['Estorno', 'teal'], 'AJUSTE' => ['Ajuste', 'amber'],
    ];
@endphp
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr><th>Data</th><th>Operação</th><th class="text-end">Valor</th><th class="text-end">Saldo</th>@if (! empty($comResponsavel))<th>Responsável</th>@endif</tr>
        </thead>
        <tbody>
            @forelse ($linhas as $m)
                <tr>
                    <td class="text-nowrap">@datahora($m->data)</td>
                    <td>
                        <span class="badge rounded-pill pill-{{ $tipos[$m->tipo][1] }}">{{ $tipos[$m->tipo][0] }}</span>
                        @if ($m->motivo)<br><span class="text-muted small">{{ $m->motivo }}</span>@endif
                    </td>
                    <td class="text-end {{ $m->valor < 0 ? 'neg' : 'pos' }}">{{ $m->valor < 0 ? '−' : '+' }} @brl(abs($m->valor))</td>
                    <td class="text-end">@brl($m->saldo_posterior)</td>
                    @if (! empty($comResponsavel))<td class="text-muted small">{{ $m->responsavel ?? '—' }}</td>@endif
                </tr>
            @empty
                <tr><td colspan="5" class="vazio">Nenhuma movimentação.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
