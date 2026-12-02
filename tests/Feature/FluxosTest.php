<?php

namespace Tests\Feature;

use Tests\TestCase;

class FluxosTest extends TestCase
{
    public function test_atendimento_completo_pela_tela(): void
    {
        $prato = $this->itemDeHoje('Almoço', 1);
        $this->actingAs($this->conta('atendente'));

        $this->post('/fila', ['matricula' => '202410013', 'id_fila' => 2])->assertSessionHas('success');
        $this->post('/fila', ['matricula' => '202410013', 'id_fila' => 2])->assertSessionHas('error', 'Este usuário já está na fila.');

        $item = (int) $this->admin()->table('itens_fila')->where('id_usuario', 8)->value('id_itens_fila');
        $this->post("/fila/{$item}/atender")->assertRedirect("/fila/{$item}/refeicao");
        $this->get("/fila/{$item}/refeicao")->assertOk()->assertSee('8,50');

        // Um preço enviado junto é ignorado
        $this->post("/fila/{$item}/refeicao", ['id_itens_cardapio' => $prato, 'valor' => 0.01])
            ->assertRedirect('/fila')->assertSessionHas('success');
        $this->assertSame(51.50, $this->saldo(8));

        // Reenvio do formulário não cobra de novo
        $this->post("/fila/{$item}/refeicao", ['id_itens_cardapio' => $prato])->assertSessionHas('error');
        $this->assertSame(51.50, $this->saldo(8));

        // Segunda vez: a tela avisa e o banco cobra o preço de visitante
        $this->post('/fila', ['matricula' => '202410013', 'id_fila' => 2]);
        $segundo = (int) $this->admin()->table('itens_fila')->where('id_usuario', 8)->where('situacao', 'em espera')->value('id_itens_fila');
        $this->post("/fila/{$segundo}/atender");
        $this->get("/fila/{$segundo}/refeicao")->assertSee('Segunda refeição neste turno')->assertSee('17,00');
        $this->post("/fila/{$segundo}/refeicao", ['id_itens_cardapio' => $prato])->assertSessionHas('success');
        $this->assertStringContainsString('preço de visitante', session('success'));
        $this->assertSame(34.50, $this->saldo(8));

        $refeicao = (int) $this->admin()->table('refeicao')->where('id_itens_fila', $segundo)->value('id_refeicao');
        $this->post("/refeicoes/{$refeicao}/saida")->assertSessionHas('success');
        $this->get('/refeicoes')->assertOk()->assertSee('Rafael Augusto');

        $this->actingAs($this->conta('admin'))
            ->post("/refeicoes/{$refeicao}/estorno", ['motivo' => 'Cobrança indevida'])->assertSessionHas('success');
        $this->assertSame(51.50, $this->saldo(8));
    }

    public function test_chamar_proximo_abre_o_registro(): void
    {
        $this->actingAs($this->conta('atendente'))->post('/fila/chamar')->assertRedirectContains('/refeicao');
        $this->assertSame(7, (int) $this->admin()->table('itens_fila')->where('situacao', 'atendendo')->value('id_usuario'));
    }

    public function test_recarga_ajuste_e_erros_amigaveis(): void
    {
        $this->actingAs($this->conta('atendente'));
        $this->post('/carteiras/1/recarga', ['valor' => '20.50'])->assertRedirect('/carteiras/1');
        $this->assertSame(70.50, $this->saldo(1));

        foreach (['-5', '0', 'abc', '501', '1.999'] as $invalido) {
            $this->post('/carteiras/1/recarga', ['valor' => $invalido])->assertSessionHasErrors('valor');
        }

        $this->actingAs($this->conta('admin'));
        $this->post('/carteiras/1/ajuste', ['novo_saldo' => '10'])->assertSessionHasErrors('motivo');
        $this->post('/carteiras/1/ajuste', ['novo_saldo' => '10', 'motivo' => 'Conferência'])->assertSessionHas('success');
        $this->get('/carteiras/1')->assertSee('Conferência')->assertSee('Roberto Almeida Costa');
        $this->get('/carteiras?busca=Matheus')->assertSee('Matheus')->assertDontSee('carteiras/1"', false);
        $this->get('/carteiras/999')->assertNotFound();
        $this->get('/relatorios?data_inicio=abc&data_fim=2026-13-99')->assertOk();
    }

    public function test_frequentador_ve_apenas_os_proprios_dados(): void
    {
        $this->actingAs($this->conta('aluno'))->get('/painel?id_usuario=2')
            ->assertOk()->assertSee('50,00')->assertSee('preço de visitante')->assertDontSee('Matheus');
        $this->get('/painel/extrato?id_usuario=2')->assertOk()->assertDontSee('20,00&lt;');

        // Aluno 2 está na fila; o aluno 1 não consegue tirá-lo
        $item = (int) $this->admin()->table('itens_fila')->where('id_usuario', 2)->where('situacao', 'em espera')->value('id_itens_fila');
        $this->delete("/painel/fila/{$item}")->assertSessionHas('error', 'Entrada na fila não encontrada.');

        $this->post('/painel/fila', ['id_fila' => 2, 'id_usuario' => 8])->assertSessionHas('success');
        $this->assertTrue($this->admin()->table('itens_fila')->where('id_usuario', 1)->where('situacao', 'em espera')->exists());
        $this->assertFalse($this->admin()->table('itens_fila')->where('id_usuario', 8)->exists());
        $this->get('/painel')->assertSee('º da fila');

        $meu = (int) $this->admin()->table('itens_fila')->where('id_usuario', 1)->where('situacao', 'em espera')->value('id_itens_fila');
        $this->delete("/painel/fila/{$meu}")->assertSessionHas('success');
    }

    public function test_cozinha_monta_edita_e_copia_cardapio(): void
    {
        $this->actingAs($this->conta('chef'));
        $destino = today()->addDays(30)->toDateString();

        $this->post('/cardapio', ['data_servico' => $destino, 'turno' => 'Almoço'])->assertSessionHas('success');
        $this->post('/cardapio', ['data_servico' => $destino, 'turno' => 'Almoço'])->assertSessionHasErrors('turno');
        $this->post('/cardapio', ['data_servico' => today()->subDay()->toDateString(), 'turno' => 'Almoço'])->assertSessionHasErrors('data_servico');

        $id = (int) $this->admin()->table('cardapio')->where('data_servico', $destino)->value('id_cardapio');
        $this->post("/cardapio/{$id}/itens", ['id_tipo' => 1, 'descricao' => 'Prato de teste', 'id_receita' => 1, 'porcoes' => 100])->assertSessionHas('success');
        $item = (int) $this->admin()->table('itens_cardapio')->where('id_cardapio', $id)->value('id_itens_cardapio');
        $this->put("/cardapio/itens/{$item}", ['descricao' => 'Prato alterado'])->assertSessionHas('success');
        $this->get("/cardapio?inicio={$destino}")->assertSee('Prato alterado');

        $copia = today()->addDays(37)->toDateString();
        $this->post('/cardapio/copiar', ['origem' => $destino, 'destino' => $copia])->assertSessionHas('success');
        $this->assertSame(1, $this->admin()->table('cardapio as c')->join('itens_cardapio as i', 'i.id_cardapio', '=', 'c.id_cardapio')
            ->join('itens_cardapio_receita as r', 'r.id_itens_cardapio', '=', 'i.id_itens_cardapio')
            ->where('c.data_servico', $copia)->count());

        $this->delete("/cardapio/itens/{$item}")->assertSessionHas('success');
        $this->delete("/cardapio/{$id}")->assertSessionHas('success');

        // Cardápio de hoje já consumido: recusado e nada se perde
        $antes = $this->admin()->table('itens_cardapio_receita')->count();
        $this->delete('/cardapio/1')->assertSessionHas('error');
        $this->assertSame($antes, $this->admin()->table('itens_cardapio_receita')->count());
        $this->assertTrue($this->admin()->table('cardapio')->where('id_cardapio', 1)->exists());
    }

    public function test_estoque_e_receitas(): void
    {
        $this->actingAs($this->conta('chef'));

        $this->post('/estoque/produtos', [
            'nome_produto' => 'Óleo de teste', 'unidade_medida' => 'LT', 'id_tipo_produto' => 5,
            'estoque_minimo' => '5', 'quantidade_inicial' => '2.5',
        ])->assertSessionHas('success');
        $produto = (int) $this->admin()->table('produto')->where('nome_produto', 'Óleo de teste')->value('id_produto');
        $this->get('/estoque?alertas=1')->assertSee('Óleo de teste');
        $this->put("/estoque/produtos/{$produto}", ['estoque_minimo' => '1'])->assertSessionHas('success');
        $this->get('/estoque?alertas=1')->assertDontSee('<strong>Óleo de teste</strong>', false);

        $movimento = ['id_produto' => $produto, 'tipo_movimento' => 'SAIDA', 'quantidade_mov' => '99'];
        $this->post('/estoque/movimentos', $movimento)->assertSessionHas('error', 'Quantidade insuficiente em estoque: Óleo de teste.');
        $this->post('/estoque/movimentos', ['quantidade_mov' => '1', 'cnpj_fornecedor' => '00000000000000', 'tipo_movimento' => 'ENTRADA'] + $movimento)
            ->assertSessionHasErrors('cnpj_fornecedor');
        $this->get('/estoque/movimentos')->assertSee('Carlos Eduardo Reis');

        $this->post('/receitas', ['nome' => 'Receita teste', 'rendimento' => 10, 'preparo' => 'Misturar.'])->assertRedirectContains('/receitas/');
        $receita = (int) $this->admin()->table('receita')->where('nome', 'Receita teste')->value('id_receita');
        $this->post("/receitas/{$receita}/ingredientes", ['id_produto' => $produto, 'qtd_produto' => 1])->assertSessionHas('success');
        $this->post("/receitas/{$receita}/ingredientes", ['id_produto' => $produto, 'qtd_produto' => 1])->assertSessionHasErrors('id_produto');
        $this->post("/receitas/{$receita}/produzir", ['porcoes' => 10])->assertSessionHas('success');
        $this->assertSame(1.5, (float) $this->admin()->table('estoque')->where('id_produto', $produto)->value('quantidade'));
        $this->get("/receitas/{$receita}")->assertOk();
        $this->delete("/receitas/{$receita}")->assertRedirect('/receitas');
        // Receita usada em cardápio é recusada e mantém os ingredientes
        $this->delete('/receitas/1')->assertSessionHas('error', 'Não é possível excluir ou alterar: há registros vinculados.');
        $this->assertTrue($this->admin()->table('itens_receita_produto')->where('id_receita', 1)->exists());
    }

    public function test_precos_e_contas(): void
    {
        $this->actingAs($this->conta('admin'));

        $this->put('/precos', ['precos' => [1 => [1 => '9.00', 2 => '2.00'], 2 => [1 => '']]])
            ->assertSessionHas('success', '1 preço(s) atualizado(s).');
        $this->put('/precos', ['precos' => [1 => [1 => '-1']]])->assertSessionHasErrors();
        $this->post('/precos/tipos', ['descricao' => 'Suco', 'refeicao_principal' => 0])->assertSessionHas('success');
        $this->get('/precos')->assertSee('Suco')->assertSee('9,00');

        $this->post('/contas/pagar', ['origem' => 'FORNECEDOR', 'valor' => 10, 'data_vencimento' => '2030-01-01'])
            ->assertSessionHas('error', 'Informe o fornecedor da conta.');
        $this->post('/contas/pagar', ['origem' => 'CEMIG', 'valor' => 10, 'data_vencimento' => 'ontem'])->assertSessionHasErrors('data_vencimento');
        $this->post('/contas/pagar', ['origem' => 'CEMIG', 'valor' => 10, 'data_vencimento' => '2030-01-01'])->assertSessionHas('success');
        $conta = (int) $this->admin()->table('conta_pagar')->max('id_conta_pagar');
        $this->put("/contas/pagar/{$conta}", ['valor' => 12, 'data_vencimento' => '2030-02-01'])->assertSessionHas('success');
        $this->post("/contas/pagar/{$conta}/baixa")->assertSessionHas('success');
        $this->delete("/contas/pagar/{$conta}")->assertSessionHas('error', 'Conta paga não pode ser excluída.');
        $this->post("/contas/pagar/{$conta}/reabrir");
        $this->delete("/contas/pagar/{$conta}")->assertSessionHas('success');

        $this->post('/contas/receber', ['origem' => 'Repasse', 'valor' => 100, 'data_prevista' => '2030-01-01'])->assertSessionHas('success');
        $this->delete('/contas/receber/'.$this->admin()->table('conta_receber')->max('id_conta_receber'))->assertSessionHas('success');
        foreach (['PENDENTE', 'PAGO', 'TODAS'] as $s) {
            $this->get("/contas?situacao={$s}")->assertOk();
        }
    }

    public function test_cadastros_de_pessoas_e_fornecedores(): void
    {
        $this->actingAs($this->conta('admin'));
        $pessoa = ['nome_completo' => 'Pessoa Nova', 'matricula' => '999000222', 'id_categoria' => 1, 'id_bairro' => 1, 'endereco' => 'Rua A'];

        $this->post('/usuarios', $pessoa)->assertSessionHas('success');
        $this->post('/usuarios', $pessoa)->assertSessionHasErrors('matricula');
        $id = (int) $this->admin()->table('usuario')->where('matricula', 999000222)->value('id_usuario');
        $this->post("/acessos/usuario/{$id}")->assertSessionHas('senha_temporaria');
        // Mudar a matrícula muda o login (trigger)
        $this->put("/usuarios/{$id}", ['matricula' => '999000333'] + $pessoa)->assertSessionHas('success');
        $this->assertSame('999000333', $this->admin()->table('conta_acesso')->where('id_usuario', $id)->value('login'));
        $this->delete("/usuarios/{$id}")->assertSessionHas('success', 'Usuário excluído.');

        $this->delete('/usuarios/1')->assertSessionHas('success');
        $this->get('/usuarios?situacao=inativos')->assertSee('202310001');
        $this->post('/usuarios/1/reativar')->assertSessionHas('success');
        $this->assertTrue($this->conta('aluno')->ativo);
        $this->get('/usuarios?busca=%25')->assertOk()->assertSee('Nenhum usuário');

        $funcionario = ['cpf' => '123.456.789-01', 'nome_funcionario' => 'Func Novo', 'cargo' => 'Atendente',
            'privilegios' => ['CAIXA', 'FILA'], 'id_bairro' => 1, 'endereco' => 'Rua B'];
        $this->post('/funcionarios', $funcionario)->assertSessionHas('success');
        $this->post('/acessos/funcionario/12345678901', ['perfil' => 'FREQUENTADOR'])->assertSessionHasErrors('perfil');
        $this->post('/acessos/funcionario/12345678901', ['perfil' => 'ATENDENTE'])->assertSessionHas('senha_temporaria');
        $conta = (int) $this->admin()->table('conta_acesso')->where('cpf', '12345678901')->value('id_conta');
        $this->put("/acessos/{$conta}/perfil", ['perfil' => 'COZINHA'])->assertSessionHas('success');
        $this->put('/funcionarios/12345678901', ['ativo' => '0'] + $funcionario)->assertSessionHas('success');
        $this->put('/funcionarios/33344455566', ['ativo' => '0'] + $funcionario)->assertSessionHas('error');

        $fornecedor = ['cnpj' => '11.222.333/0001-44', 'razao_social' => 'Fornecedor Novo', 'id_bairro' => 1, 'endereco' => 'Rua C'];
        $this->post('/fornecedores', $fornecedor)->assertSessionHas('success');
        $this->put('/fornecedores/11222333000144', ['telefone' => '38999990000'] + $fornecedor)->assertSessionHas('success');
        $this->get('/fornecedores?busca=Novo')->assertSee('38999990000');
        $this->delete('/fornecedores/11222333000144')->assertSessionHas('success');
        $this->delete('/fornecedores/12345678000190')->assertSessionHas('error');
    }

    public function test_relatorios_e_exportacao_csv(): void
    {
        $this->actingAs($this->conta('admin'));
        $periodo = 'data_inicio='.today()->subDays(15)->toDateString().'&data_fim='.today()->addDays(15)->toDateString();

        foreach (['vendas', 'consumo', 'estoque', 'financeiro'] as $secao) {
            $this->get("/relatorios?secao={$secao}&{$periodo}")->assertOk();
            $csv = $this->get("/relatorios/exportar/{$secao}?{$periodo}")->assertOk()->streamedContent();
            $this->assertStringContainsString(';', $csv);
        }
        $this->get('/relatorios/exportar/qualquer')->assertNotFound();

        $this->admin()->table('conta_receber')->insert(['origem' => '=2+2', 'valor' => 1, 'data_prevista' => today()->toDateString()]);
        $this->assertStringContainsString("'=2+2", $this->get('/relatorios/exportar/financeiro')->streamedContent());
    }

    public function test_telas_restantes_abrem(): void
    {
        $this->actingAs($this->conta('admin'));
        foreach (['/', '/fila', '/carteiras', '/cardapio', '/precos', '/estoque', '/receitas', '/receitas/criar',
            '/usuarios', '/usuarios/criar', '/funcionarios', '/fornecedores', '/senha'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs($this->conta('bolsista'))->get('/cardapio')->assertOk()->assertSee('2,00')->assertSee('indisponível');
    }
}
