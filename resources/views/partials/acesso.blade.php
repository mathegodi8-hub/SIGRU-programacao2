{{-- Cartão de acesso ao sistema. Espera: $acesso (ou null), $rotaCriar, $ehFuncionario --}}
<div class="card mb-3"><div class="card-body">
    <div class="card-title"><i class="ti ti-lock"></i> Acesso ao sistema</div>
    @if (! $acesso)
        <p class="mb-3">Sem login cadastrado. O sistema gera uma senha temporária, que a pessoa troca no primeiro acesso.</p>
        <form method="POST" action="{{ $rotaCriar }}" class="inline-form">
            @csrf
            @if ($ehFuncionario)
                <div class="form-group">
                    <label class="form-label" for="perfil-novo">Perfil</label>
                    <select class="form-select" name="perfil" id="perfil-novo" required>
                        @foreach (\App\Models\ContaAcesso::PERFIS_EQUIPE as $p)
                            <option value="{{ $p }}">{{ \App\Models\ContaAcesso::PERFIS[$p] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button type="submit" class="btn btn-primary"><i class="ti ti-user-plus"></i> Criar acesso</button>
        </form>
    @else
        <div class="report-row"><span class="label">Login</span><span class="value">{{ $acesso->login }}</span></div>
        <div class="report-row"><span class="label">Perfil</span><span class="value">{{ $acesso->perfilNome() }}</span></div>
        <div class="report-row"><span class="label">Situação</span><span class="value">
            <span class="badge rounded-pill {{ $acesso->ativo ? 'pill-green' : 'pill-red' }}">{{ $acesso->ativo ? 'Ativo' : 'Desativado' }}</span>
            @if ($acesso->trocar_senha)<span class="badge rounded-pill pill-amber">senha temporária</span>@endif
        </span></div>
        <div class="report-row"><span class="label">Último acesso</span><span class="value">@datahora($acesso->ultimo_acesso)</span></div>
        @if ($acesso->id_conta !== auth()->id())
            <div class="actions">
                <form method="POST" action="{{ route('acessos.senha', $acesso) }}" onsubmit="return confirm('Gerar uma nova senha temporária?')">
                    @csrf
                    <button class="btn btn-outline-secondary btn-sm"><i class="ti ti-key"></i> Redefinir senha</button>
                </form>
                <form method="POST" action="{{ route('acessos.situacao', $acesso) }}">
                    @csrf
                    <button class="btn {{ $acesso->ativo ? 'btn-outline-danger' : 'btn-outline-secondary' }} btn-sm">
                        {{ $acesso->ativo ? 'Desativar acesso' : 'Reativar acesso' }}
                    </button>
                </form>
                @if ($ehFuncionario)
                    <form method="POST" action="{{ route('acessos.perfil', $acesso) }}" class="inline-form">
                        @csrf @method('PUT')
                        <select class="form-select" name="perfil" aria-label="Perfil">
                            @foreach (\App\Models\ContaAcesso::PERFIS_EQUIPE as $p)
                                <option value="{{ $p }}" @selected($acesso->perfil === $p)>{{ \App\Models\ContaAcesso::PERFIS[$p] }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-outline-secondary btn-sm">Alterar perfil</button>
                    </form>
                @endif
            </div>
        @endif
    @endif
</div></div>
