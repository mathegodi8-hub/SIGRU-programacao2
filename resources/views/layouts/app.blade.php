@php
    $conta = auth()->user();
    $liberado = ! $conta->trocar_senha;
    // [permissão, rota, rótulo, ícone, rotas que marcam o item]
    $menu = [
        ['painel.frequentador', 'painel.index', 'Meu painel', 'ti-home', ['painel.index']],
        ['painel.frequentador', 'painel.extrato', 'Extrato', 'ti-receipt', ['painel.extrato']],
        ['painel.frequentador', 'painel.refeicoes', 'Minhas refeições', 'ti-tools-kitchen-2', ['painel.refeicoes']],
        ['painel.equipe', 'inicio', 'Início', 'ti-layout-dashboard', ['inicio']],
        ['fila.gerenciar', 'fila.index', 'Fila do dia', 'ti-list-numbers', ['fila.*', 'refeicoes.create']],
        ['refeicoes.registrar', 'refeicoes.index', 'Refeições', 'ti-tools-kitchen-2', ['refeicoes.index']],
        ['carteiras.consultar', 'carteiras.index', 'Carteiras', 'ti-wallet', ['carteiras.*']],
        ['cardapio.ver', 'cardapio.index', 'Cardápio', 'ti-calendar-event', ['cardapio.*']],
        ['receitas.ver', 'receitas.index', 'Receitas', 'ti-chef-hat', ['receitas.*']],
        ['estoque.ver', 'estoque.index', 'Estoque', 'ti-package', ['estoque.*']],
        ['precos.ver', 'precos.index', 'Preços', 'ti-tag', ['precos.*']],
        ['contas.gerenciar', 'contas.index', 'Contas', 'ti-file-invoice', ['contas.*']],
        ['usuarios.ver', 'usuarios.index', 'Usuários', 'ti-users', ['usuarios.*']],
        ['funcionarios.gerenciar', 'funcionarios.index', 'Funcionários', 'ti-id-badge', ['funcionarios.*']],
        ['fornecedores.gerenciar', 'fornecedores.index', 'Fornecedores', 'ti-truck', ['fornecedores.*']],
        ['relatorios.ver', 'relatorios.index', 'Relatórios', 'ti-chart-bar', ['relatorios.*']],
    ];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SIGRU — {{ $title ?? 'Sistema' }}</title>
    <link rel="stylesheet" href="{{ asset('lib/tabler-icons/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('lib/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
<div class="app-layout">
    <aside class="sidebar offcanvas-lg offcanvas-start" id="menu-lateral" tabindex="-1" aria-label="Menu lateral">
        <div class="sidebar-brand">
            <i class="ti ti-building-community" aria-hidden="true"></i>
            <div>
                <span class="brand-name">SIGRU</span>
                <span class="brand-sub">RU · Unimontes</span>
            </div>
            <button type="button" class="btn-close btn-close-white d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#menu-lateral" aria-label="Fechar menu"></button>
        </div>
        <nav class="sidebar-nav nav nav-pills flex-column flex-nowrap" aria-label="Menu principal">
            @if ($liberado)
                @foreach ($menu as [$permissao, $rota, $rotulo, $icone, $marcas])
                    @can($permissao)
                        <a href="{{ route($rota) }}" class="nav-link {{ request()->routeIs(...$marcas) ? 'active' : '' }}">
                            <i class="ti {{ $icone }}" aria-hidden="true"></i>
                            <span>{{ $rotulo }}</span>
                        </a>
                    @endcan
                @endforeach
            @endif
        </nav>
        <div class="sidebar-footer">Laravel · MySQL</div>
    </aside>
    <div class="main-wrapper">
        <header class="topbar">
            <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#menu-lateral" aria-controls="menu-lateral" aria-label="Abrir menu">
                <i class="ti ti-menu-2" aria-hidden="true"></i>
            </button>
            <h1 class="topbar-title">{{ $title ?? 'SIGRU' }}</h1>
            <div class="topbar-user">
                <div class="who">
                    <strong>{{ $conta->nome() }}</strong>
                    <span>{{ $conta->perfilNome() }} · {{ now()->format('d/m/Y') }}</span>
                </div>
                <a href="{{ route('senha.edit') }}" class="btn btn-outline-secondary btn-sm" title="Trocar senha">
                    <i class="ti ti-key" aria-hidden="true"></i><span class="d-none d-md-inline">Trocar senha</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="Sair">
                        <i class="ti ti-logout" aria-hidden="true"></i><span class="d-none d-md-inline">Sair</span>
                    </button>
                </form>
            </div>
        </header>
        <main class="content">
            @include('partials.alertas')
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('lib/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('lib/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/sigru.js') }}"></script>
@stack('scripts')
</body>
</html>
