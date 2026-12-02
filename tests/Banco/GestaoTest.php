<?php

namespace Tests\Banco;

use App\Services\Procedimentos;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Estoque, cardápio, preços, contas, senha e permissões do banco. */
class GestaoTest extends TestCase
{
    private function quantidade(int $produto): float
    {
        return (float) $this->admin()->table('estoque')->where('id_produto', $produto)->value('quantidade');
    }

    public function test_movimento_atualiza_estoque_e_aceita_fracoes(): void
    {
        $antes = $this->quantidade(1);

        (new Procedimentos)->movimentarEstoque('SAIDA', '0.5', 1, null, $this->conta('chef')->id_conta);

        $this->assertEqualsWithDelta($antes - 0.5, $this->quantidade(1), 0.0001);
    }

    public function test_saida_maior_que_o_estoque_e_recusada(): void
    {
        $antes = $this->quantidade(1);

        $this->assertRecusa(fn () => (new Procedimentos)->movimentarEstoque('SAIDA', '999999', 1, null, 1), 'insuficiente');
        $this->assertSame($antes, $this->quantidade(1));
    }

    public function test_movimentos_sao_imutaveis(): void
    {
        (new Procedimentos)->movimentarEstoque('ENTRADA', '1', 1, null, 1);
        $linha = fn () => $this->admin()->table('movimento_estoque')->orderByDesc('id_movimento')->limit(1);

        $this->assertRecusa(fn () => $linha()->update(['quantidade_mov' => 50]), 'não são alterados');
        $this->assertRecusa(fn () => $linha()->delete(), 'não são apagados');
    }

    public function test_producao_baixa_ingredientes_proporcionalmente(): void
    {
        $ingredientes = $this->admin()->table('itens_receita_produto')->where('id_receita', 1)->get();
        $antes = $ingredientes->mapWithKeys(fn ($i) => [$i->id_produto => $this->quantidade($i->id_produto)]);

        (new Procedimentos)->produzirReceita(1, '25', $this->conta('chef')->id_conta); // meia receita (rende 50)

        foreach ($ingredientes as $i) {
            $this->assertEqualsWithDelta($antes[$i->id_produto] - $i->qtd_produto / 2, $this->quantidade($i->id_produto), 0.001);
        }
    }

    public function test_producao_sem_um_ingrediente_nao_baixa_nenhum(): void
    {
        $ingredientes = $this->admin()->table('itens_receita_produto')->where('id_receita', 4)->orderBy('id_produto')->get();
        $this->assertGreaterThan(1, $ingredientes->count());
        // Zera o último ingrediente processado
        $ultimo = $ingredientes->last()->id_produto;
        (new Procedimentos)->movimentarEstoque('SAIDA', (string) $this->quantidade($ultimo), $ultimo, null, 1);
        $primeiro = $ingredientes->first()->id_produto;
        $antes = $this->quantidade($primeiro);

        $this->assertRecusa(fn () => (new Procedimentos)->produzirReceita(4, '1', 1), 'insuficiente');
        $this->assertSame($antes, $this->quantidade($primeiro));
    }

    public function test_cardapio_passado_e_item_consumido_sao_protegidos(): void
    {
        $this->assertRecusa(fn () => $this->admin()->statement("INSERT INTO cardapio (data_servico, turno) VALUES (DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'Almoço')"), 'passado');

        $consumido = $this->admin()->table('refeicao')->whereRaw('DATE(horario_entrada) = CURDATE()')->value('id_itens_cardapio');
        $item = fn () => $this->admin()->table('itens_cardapio')->where('id_itens_cardapio', $consumido);

        $this->assertRecusa(fn () => $item()->update(['descricao' => 'outro']), 'consumido');
        $this->assertRecusa(fn () => $item()->delete(), 'consumido');

        $passado = $this->admin()->table('cardapio')->whereRaw('data_servico < CURDATE()')->value('id_cardapio');
        $this->assertRecusa(fn () => $this->admin()->table('itens_cardapio')->insert(['id_cardapio' => $passado, 'id_tipo' => 1]), 'passados');
    }

    public function test_preco_gera_historico_e_precisa_ser_positivo(): void
    {
        $admin = $this->conta('admin')->id_conta;

        (new Procedimentos)->salvarPreco(1, 1, '9.25', $admin);

        $h = $this->admin()->table('historico_preco')->orderByDesc('id_historico')->first();
        $this->assertSame(['8.50', '9.25', $admin], [$h->valor_anterior, $h->valor_novo, $h->id_conta]);
        $this->assertRecusa(fn () => (new Procedimentos)->salvarPreco(1, 1, '0', $admin), 'maior que zero');
    }

    public function test_conta_paga_recebe_data_e_precisa_ser_reaberta(): void
    {
        $id = $this->admin()->table('conta_pagar')->insertGetId([
            'valor' => 10, 'data_vencimento' => '2030-01-01', 'origem' => 'CEMIG', 'status' => 'PAGO',
        ]);
        $conta = fn () => $this->admin()->table('conta_pagar')->where('id_conta_pagar', $id);
        $this->assertSame('PENDENTE', $conta()->value('status'));

        $conta()->update(['status' => 'PAGO']);
        $this->assertNotNull($conta()->value('data_pagamento'));
        $this->assertRecusa(fn () => $conta()->update(['valor' => 1]), 'reabra');
        $this->assertRecusa(fn () => $conta()->delete(), 'não pode ser excluída');

        $conta()->update(['status' => 'PENDENTE']);
        $this->assertNull($conta()->value('data_pagamento'));
        $this->assertRecusa(fn () => $this->admin()->table('conta_pagar')->insert(['valor' => 10, 'data_vencimento' => '2030-01-01', 'origem' => 'FORNECEDOR']), 'fornecedor');
    }

    public function test_banco_recusa_senha_que_nao_seja_hash_bcrypt(): void
    {
        foreach (['Sigru@2026', md5('x'), hash('sha256', 'x'), str_repeat('a', 60)] as $valor) {
            $this->assertRecusa(
                fn () => $this->admin()->table('conta_acesso')->where('login', '202310001')->update(['senha_hash' => $valor]),
                'hash bcrypt',
            );
        }
    }

    public function test_ultimo_administrador_nao_pode_ser_removido(): void
    {
        $this->assertRecusa(fn () => $this->admin()->table('conta_acesso')->where('perfil', 'ADMIN')->update(['ativo' => 0]), 'último administrador');
        $this->assertRecusa(fn () => $this->admin()->table('funcionario')->where('cpf', '33344455566')->update(['ativo' => 0]), 'último administrador');
        $this->assertRecusa(fn () => $this->admin()->table('conta_acesso')->where('perfil', 'ADMIN')->delete(), 'administrador');
    }

    public function test_usuario_da_aplicacao_nao_grava_dados_protegidos(): void
    {
        $comandos = [
            'UPDATE carteira_digital SET saldo = 1000',
            'INSERT INTO refeicao (id_usuario, id_itens_cardapio) VALUES (8, 1)',
            'UPDATE refeicao SET valor = 0',
            'DELETE FROM movimento_carteira',
            "UPDATE itens_fila SET situacao = 'cancelado'",
            'UPDATE estoque SET quantidade = 0',
            'UPDATE itens_cardapio_tipo_categorias_valores SET valor = 0.01',
            'INSERT INTO recarga_historico (id_carteira, valor) VALUES (1, 100)',
            'DELETE FROM usuario WHERE id_usuario = 8',
            'DROP TRIGGER trg_refeicao_valida',
        ];

        foreach ($comandos as $sql) {
            $this->assertRecusa(fn () => DB::statement($sql), 'denied');
        }
    }
}
