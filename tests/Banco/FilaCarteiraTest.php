<?php

namespace Tests\Banco;

use App\Services\Procedimentos;
use Tests\TestCase;

class FilaCarteiraTest extends TestCase
{
    private Procedimentos $banco;

    protected function setUp(): void
    {
        parent::setUp();
        $this->banco = new Procedimentos;
    }

    public function test_um_usuario_so_tem_uma_entrada_ativa(): void
    {
        $this->assertRecusa(fn () => $this->banco->entrarFila(2, 2), 'já está na fila');
    }

    public function test_fila_fecha_sem_cardapio_hoje(): void
    {
        // Empurra todos os cardápios para o passado para simular um dia sem cardápio
        $this->admin()->statement('DROP TRIGGER trg_cardapio_valida_update');
        $this->admin()->statement('UPDATE cardapio SET data_servico = DATE_SUB(data_servico, INTERVAL 400 DAY)');

        $this->assertRecusa(fn () => $this->banco->entrarFila(8, 2), 'fila está fechada');
    }

    public function test_chamada_respeita_prioridade_e_ordem_de_chegada(): void
    {
        // Em espera no seed: 2, 5, 6 (filas comuns) e 7 (preferencial)
        $chamados = [];
        for ($i = 0; $i < 4; $i++) {
            $id = $this->banco->chamarProximo();
            $chamados[] = (int) $this->admin()->table('itens_fila')->where('id_itens_fila', $id)->value('id_usuario');
        }

        $this->assertSame(7, $chamados[0]);
        $this->assertEqualsCanonicalizing([2, 5, 6], array_slice($chamados, 1));
        $this->assertRecusa(fn () => $this->banco->chamarProximo(), 'ninguém esperando');
    }

    public function test_transicoes_invalidas_sao_recusadas(): void
    {
        $finalizado = $this->admin()->table('itens_fila')->where('situacao', 'finalizado')->value('id_itens_fila');
        $espera = $this->admin()->table('itens_fila')->where('situacao', 'em espera')->value('id_itens_fila');
        $mudar = fn ($id, $para) => fn () => $this->admin()->table('itens_fila')->where('id_itens_fila', $id)->update(['situacao' => $para]);

        $this->assertRecusa($mudar($finalizado, 'atendendo'), 'não permitida');
        $this->assertRecusa($mudar($espera, 'finalizado'), 'não permitida');
        $this->assertRecusa(fn () => $this->banco->atenderFila($finalizado), 'não está mais em espera');

        $this->banco->atenderFila($espera);
        $this->assertRecusa($mudar($espera, 'finalizado'), 'refeição registrada');
        $this->assertRecusa(fn () => $this->admin()->table('itens_fila')->where('id_itens_fila', $espera)->delete(), 'não são apagadas');
    }

    public function test_frequentador_so_cancela_a_propria_entrada_em_espera(): void
    {
        $item = $this->admin()->table('itens_fila')->where('id_usuario', 2)->where('situacao', 'em espera')->value('id_itens_fila');

        $this->assertRecusa(fn () => $this->banco->cancelarFila($item, 5), 'não encontrada');

        $this->banco->atenderFila($item);
        $this->assertRecusa(fn () => $this->banco->cancelarFila($item, 2), 'não pode mais ser cancelada');

        $this->banco->cancelarFila($item); // o atendente pode
        $this->assertSame('cancelado', $this->admin()->table('itens_fila')->where('id_itens_fila', $item)->value('situacao'));
    }

    public function test_entrada_esquecida_de_ontem_nao_bloqueia_o_usuario(): void
    {
        $this->admin()->statement('DROP TRIGGER trg_fila_valida_update');
        $this->admin()->statement('UPDATE itens_fila SET horario_inscricao = DATE_SUB(horario_inscricao, INTERVAL 1 DAY) WHERE id_usuario = 2');
        $this->admin()->unprepared("CREATE TRIGGER trg_fila_valida_update BEFORE UPDATE ON itens_fila FOR EACH ROW BEGIN END");

        $this->banco->entrarFila(2, 2);

        $this->assertSame(['cancelado', 'em espera'], $this->admin()->table('itens_fila')->where('id_usuario', 2)->orderBy('id_itens_fila')->pluck('situacao')->slice(-2)->values()->all());
    }

    public function test_saldo_nao_muda_por_update_direto_nem_fica_negativo(): void
    {
        $carteira = fn () => $this->admin()->table('carteira_digital')->where('id_usuario', 1);

        $this->assertRecusa(fn () => $carteira()->update(['saldo' => 999999]), 'Saldo só muda');
        $this->assertRecusa(fn () => $carteira()->update(['saldo' => -1]), 'Saldo insuficiente');
    }

    public function test_recarga_grava_historico_e_extrato_com_responsavel(): void
    {
        $atendente = $this->conta('atendente')->id_conta;

        $this->banco->recarregarCarteira(2, '25.50', $atendente);

        $this->assertSame(45.50, $this->saldo(2));
        $extrato = $this->admin()->table('vw_extrato_usuario')->where('id_usuario', 2)->orderByDesc('id_movimento_carteira')->first();
        $this->assertSame(['RECARGA', '25.50', '45.50', 'Fernanda Lima Souza'], [$extrato->tipo, $extrato->valor, $extrato->saldo_posterior, $extrato->responsavel]);
        $this->assertSame($atendente, $this->admin()->table('recarga_historico')->orderByDesc('id_recarga')->value('id_conta'));
    }

    public function test_limites_de_recarga_e_motivo_do_ajuste(): void
    {
        $admin = $this->conta('admin')->id_conta;

        $this->assertRecusa(fn () => $this->banco->recarregarCarteira(2, '0', $admin), 'maior que zero');
        $this->assertRecusa(fn () => $this->banco->recarregarCarteira(2, '500.01', $admin), 'máximo');
        $this->assertRecusa(fn () => $this->banco->ajustarCarteira(2, '10', '   ', $admin), 'motivo');
        $this->assertSame(20.00, $this->saldo(2));
    }

    public function test_extrato_e_historico_de_recargas_sao_imutaveis(): void
    {
        foreach (['movimento_carteira' => 'id_movimento_carteira', 'recarga_historico' => 'id_recarga'] as $tabela => $pk) {
            $linha = fn () => $this->admin()->table($tabela)->where($pk, $this->admin()->table($tabela)->min($pk));
            $this->assertRecusa(fn () => $linha()->update(['valor' => 1000]), 'não pode');
            $this->assertRecusa(fn () => $linha()->delete(), 'não pode');
        }
    }

    public function test_usuario_novo_ganha_carteira_e_pode_ser_excluido(): void
    {
        $id = $this->admin()->table('usuario')->insertGetId([
            'matricula' => 999000111, 'nome_completo' => 'Pessoa Nova', 'id_categoria' => 1, 'id_bairro' => 1, 'endereco' => 'Rua A',
        ]);

        $this->assertSame(0.00, (float) $this->admin()->table('carteira_digital')->where('id_usuario', $id)->value('saldo'));
        $this->assertSame('EXCLUIDO', $this->banco->excluirUsuario($id));
        $this->assertFalse($this->admin()->table('usuario')->where('id_usuario', $id)->exists());
    }

    public function test_usuario_com_historico_e_desativado_e_nao_apagado(): void
    {
        $this->assertRecusa(fn () => $this->admin()->table('usuario')->where('id_usuario', 1)->delete(), 'histórico');

        $this->assertSame('DESATIVADO', $this->banco->excluirUsuario(1));
        $this->assertSame(0, (int) $this->admin()->table('usuario')->where('id_usuario', 1)->value('ativo'));
        $this->assertSame(0, (int) $this->admin()->table('conta_acesso')->where('id_usuario', 1)->value('ativo'));
    }

    public function test_extrato_do_seed_bate_com_os_saldos(): void
    {
        $divergentes = $this->admin()->selectOne('
            SELECT COUNT(*) AS n FROM carteira_digital c
              JOIN movimento_carteira m ON m.id_movimento_carteira =
                   (SELECT MAX(x.id_movimento_carteira) FROM movimento_carteira x WHERE x.id_carteira = c.id_carteira)
             WHERE m.saldo_posterior <> c.saldo')->n;

        $this->assertSame(0, (int) $divergentes);
    }
}
