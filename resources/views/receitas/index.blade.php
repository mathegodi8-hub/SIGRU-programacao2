@extends('layouts.app')

@section('content')
<div class="card mb-3"><div class="card-body">
    <div class="card-title spread">
        <span><i class="ti ti-chef-hat"></i> Fichas técnicas</span>
        @can('receitas.editar')<a href="{{ route('receitas.create') }}" class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> Nova receita</a>@endcan
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Receita</th><th class="text-end">Rendimento</th><th class="text-end">Ingredientes</th><th></th></tr></thead>
            <tbody>
                @forelse ($receitas as $r)
                    <tr>
                        <td><strong>{{ $r->nome }}</strong></td>
                        <td class="text-end">@qtd($r->rendimento) porções</td>
                        <td class="text-end">{{ $r->ingredientes_count }}</td>
                        <td><a href="{{ route('receitas.show', $r) }}" class="btn btn-outline-secondary btn-sm">Abrir</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="vazio">Nenhuma receita cadastrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $receitas->links() }}
</div></div>
@endsection
