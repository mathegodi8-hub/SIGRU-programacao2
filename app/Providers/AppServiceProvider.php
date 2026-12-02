<?php

namespace App\Providers;

use App\Models\ContaAcesso as Conta;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->definirPermissoes();

        Paginator::defaultView('partials.paginacao');

        // Formatação brasileira nas telas
        Blade::directive('brl', fn ($e) => "<?php echo 'R$&nbsp;'.number_format((float) ($e), 2, ',', '.'); ?>");
        Blade::directive('qtd', fn ($e) => "<?php echo rtrim(rtrim(number_format((float) ($e), 3, ',', '.'), '0'), ','); ?>");
        Blade::directive('data', fn ($e) => "<?php echo ($e) ? \Illuminate\Support\Carbon::parse($e)->format('d/m/Y') : '—'; ?>");
        Blade::directive('datahora', fn ($e) => "<?php echo ($e) ? \Illuminate\Support\Carbon::parse($e)->format('d/m/Y H:i') : '—'; ?>");
        Blade::directive('hora', fn ($e) => "<?php echo ($e) ? \Illuminate\Support\Carbon::parse($e)->format('H:i') : '—'; ?>");
    }

    /**
     * Matriz de permissões. Todas as rotas conferem uma destas permissões
     * no servidor; o menu usa as mesmas para esconder o que não se aplica.
     */
    private function definirPermissoes(): void
    {
        $equipe = Conta::PERFIS_EQUIPE;
        $caixa = [Conta::ATENDENTE, Conta::ADMIN];
        $admin = [Conta::ADMIN];

        $matriz = [
            'painel.frequentador' => [Conta::FREQUENTADOR],
            'painel.equipe' => $equipe,

            'usuarios.ver' => $caixa,
            'usuarios.gerenciar' => $admin,
            'funcionarios.gerenciar' => $admin,
            'fornecedores.gerenciar' => $admin,
            'enderecos.consultar' => $admin,
            'acessos.gerenciar' => $admin,

            'fila.gerenciar' => $caixa,
            'fila.ver-quantidade' => [Conta::ATENDENTE, Conta::COZINHA, Conta::ADMIN],
            'refeicoes.registrar' => $caixa,
            'refeicoes.estornar' => $admin,

            'carteiras.consultar' => $caixa,
            'recargas.registrar' => $caixa,
            'carteiras.ajustar' => $admin,

            'precos.ver' => $caixa,
            'precos.editar' => $admin,
            'contas.gerenciar' => $admin,

            'cardapio.ver' => array_keys(Conta::PERFIS),

            'estoque.ver' => [Conta::COZINHA, Conta::NUTRICIONISTA, Conta::ADMIN],
            'estoque.movimentar' => [Conta::COZINHA, Conta::ADMIN],
            'receitas.ver' => [Conta::COZINHA, Conta::NUTRICIONISTA, Conta::ADMIN],

            'relatorios.ver' => $equipe,
            'relatorios.vendas' => $caixa,
            'relatorios.estoque' => [Conta::COZINHA, Conta::ADMIN],
            'relatorios.consumo' => [Conta::NUTRICIONISTA, Conta::ADMIN],
            'relatorios.financeiro' => $admin,
        ];

        foreach ($matriz as $permissao => $perfis) {
            Gate::define($permissao, fn (Conta $conta) => $conta->temPerfil(...$perfis));
        }

        // Na cozinha, só edita quem tem o privilégio CARDAPIO (o auxiliar não tem)
        $editaCardapio = fn (Conta $conta) => $conta->temPerfil(Conta::ADMIN, Conta::NUTRICIONISTA)
            || ($conta->temPerfil(Conta::COZINHA) && $conta->funcionario?->temPrivilegio('CARDAPIO'));

        Gate::define('cardapio.editar', $editaCardapio);
        Gate::define('receitas.editar', $editaCardapio);
    }
}
