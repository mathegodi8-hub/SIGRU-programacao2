<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Entrada</th><th>Prato</th><th>Turno</th><th class="text-end">Valor</th></tr></thead>
        <tbody>
            @forelse ($linhas as $r)
                <tr>
                    <td class="text-nowrap">@datahora($r->horario_entrada)</td>
                    <td><strong>{{ $r->tipo_item }}</strong><br><span class="text-muted small">{{ $r->detalhe }}</span></td>
                    <td>{{ $r->turno }}</td>
                    <td class="text-end">
                        @brl($r->valor)
                        @if ($r->motivo_preco === 'REPETICAO')<br><span class="badge rounded-pill pill-amber">preço de visitante</span>@endif
                        @if ($r->estornada_em)<br><span class="badge rounded-pill pill-teal">estornada</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="vazio">Nenhuma refeição registrada.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
