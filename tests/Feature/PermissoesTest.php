<?php

namespace Tests\Feature;

use Tests\TestCase;

class PermissoesTest extends TestCase
{
    private const PERFIS = ['aluno', 'atendente', 'chef', 'auxiliar', 'nutricionista', 'admin'];

    /** Quem pode abrir cada tela; os demais recebem 403. */
    private function telas(): array
    {
        $equipe = ['atendente', 'chef', 'auxiliar', 'nutricionista', 'admin'];
        $caixa = ['atendente', 'admin'];
        $admin = ['admin'];
        $estoque = ['chef', 'auxiliar', 'nutricionista', 'admin'];

        return [
            '/painel' => ['aluno'],
            '/painel/extrato' => ['aluno'],
            '/painel/refeicoes' => ['aluno'],
            '/fila' => $caixa,
            '/refeicoes' => $caixa,
            '/carteiras' => $caixa,
            '/carteiras/1' => $caixa,
            '/cardapio' => self::PERFIS,
            '/precos' => $caixa,
            '/estoque' => $estoque,
            '/estoque/movimentos' => $estoque,
            '/receitas' => $estoque,
            '/receitas/1' => $estoque,
            '/receitas/criar' => ['chef', 'nutricionista', 'admin'],
            '/contas' => $admin,
            '/usuarios' => $caixa,
            '/usuarios/criar' => $admin,
            '/usuarios/1/editar' => $admin,
            '/funcionarios' => $admin,
            '/funcionarios/criar' => $admin,
            '/funcionarios/33344455566/editar' => $admin,
            '/fornecedores' => $admin,
            '/fornecedores/criar' => $admin,
            '/fornecedores/12345678000190/editar' => $admin,
            '/relatorios' => $equipe,
            '/relatorios/exportar/vendas' => $caixa,
            '/relatorios/exportar/estoque' => ['chef', 'auxiliar', 'admin'],
            '/relatorios/exportar/consumo' => ['nutricionista', 'admin'],
            '/relatorios/exportar/financeiro' => $admin,
        ];
    }

    public function test_matriz_de_telas_por_perfil(): void
    {
        foreach (self::PERFIS as $perfil) {
            $conta = $this->conta($perfil);

            foreach ($this->telas() as $url => $permitidos) {
                $esperado = in_array($perfil, $permitidos, true) ? 200 : 403;
                $resposta = $this->actingAs($conta)->get($url);

                $this->assertSame($esperado, $resposta->baseResponse->getStatusCode(), "{$perfil} em {$url}");
            }

            // A tela inicial abre para todos (o frequentador vai para o painel)
            $this->actingAs($conta)->get('/')->assertStatus($perfil === 'aluno' ? 302 : 200);
        }
    }

    public function test_operacoes_sao_negadas_no_servidor(): void
    {
        $negadas = [
            ['aluno', 'post', '/carteiras/1/recarga'],
            ['aluno', 'post', '/carteiras/1/ajuste'],
            ['aluno', 'post', '/fila/chamar'],
            ['aluno', 'post', '/cardapio'],
            ['atendente', 'post', '/carteiras/1/ajuste'],
            ['atendente', 'post', '/refeicoes/11/estorno'],
            ['atendente', 'put', '/precos'],
            ['atendente', 'delete', '/usuarios/1'],
            ['atendente', 'post', '/acessos/usuario/8'],
            ['atendente', 'post', '/estoque/movimentos'],
            ['chef', 'post', '/carteiras/1/recarga'],
            ['chef', 'post', '/fila/4/atender'],
            ['auxiliar', 'post', '/cardapio'],
            ['auxiliar', 'delete', '/cardapio/1'],
            ['auxiliar', 'post', '/receitas'],
            ['nutricionista', 'post', '/estoque/movimentos'],
            ['nutricionista', 'post', '/receitas/1/produzir'],
            ['nutricionista', 'post', '/contas/pagar'],
            ['admin', 'post', '/painel/fila'],
        ];

        foreach ($negadas as [$perfil, $metodo, $url]) {
            $status = $this->actingAs($this->conta($perfil))->{$metodo}($url)->status();
            $this->assertSame(403, $status, "{$perfil} {$metodo} {$url}");
        }

        $this->assertSame(50.00, $this->saldo(1));
    }

    public function test_menu_mostra_somente_o_que_o_perfil_pode(): void
    {
        $this->actingAs($this->conta('aluno'))->get('/painel')
            ->assertSee('Meu painel')->assertDontSee('/carteiras')->assertDontSee('/usuarios')->assertDontSee('/relatorios');

        $this->actingAs($this->conta('chef'))->get('/')
            ->assertSee('/estoque')->assertSee('/receitas')->assertDontSee('/carteiras')->assertDontSee('/contas')
            ->assertDontSee('Financeiro');

        $this->actingAs($this->conta('admin'))->get('/')
            ->assertSee('/contas')->assertSee('/funcionarios')->assertSee('Financeiro');
    }

    public function test_cada_inicio_traz_os_blocos_do_perfil(): void
    {
        $this->actingAs($this->conta('atendente'))->get('/')->assertSee('Últimas refeições')->assertDontSee('Estoque abaixo');
        $this->actingAs($this->conta('chef'))->get('/')->assertSee('Estoque abaixo')->assertSee('Na fila')->assertDontSee('Últimas refeições');
        $this->actingAs($this->conta('nutricionista'))->get('/')->assertSee('Mais servidos')->assertDontSee('Cobrado hoje');
    }

    public function test_atendente_so_ve_relatorio_do_dia(): void
    {
        $this->actingAs($this->conta('atendente'))
            ->get('/relatorios?data_inicio=2000-01-01&data_fim=2000-12-31&secao=financeiro')
            ->assertOk()
            ->assertSee('Relatório do dia')
            ->assertSee(today()->format('d/m/Y'))
            ->assertDontSee('Fluxo de caixa');
    }
}
