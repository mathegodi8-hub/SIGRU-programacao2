<?php

namespace Tests\Banco;

use App\Services\Procedimentos;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RefeicaoTest extends TestCase
{
    private const PRATO = 1;

    private const MARMITEX = 2;

    private const FIT = 3;

    private const SOBREMESA = 5;

    /** Coloca o usuário na fila, chama e registra a refeição pelas procedures. */
    private function comer(int $usuario, string $turno, int $tipo): object
    {
        $banco = new Procedimentos;
        $item = $this->admin()->table('itens_fila')->where('id_usuario', $usuario)
            ->whereIn('situacao', ['em espera', 'atendendo'])->first();

        if (! $item) {
            $banco->entrarFila($usuario, 2);
            $item = $this->admin()->table('itens_fila')->where('id_usuario', $usuario)->orderByDesc('id_itens_fila')->first();
        }
        if ($item->situacao === 'em espera') {
            $banco->atenderFila($item->id_itens_fila);
        }

        $banco->registrarRefeicao($item->id_itens_fila, $this->itemDeHoje($turno, $tipo), $this->conta('atendente')->id_conta);

        return $this->admin()->table('refeicao')->where('id_itens_fila', $item->id_itens_fila)->first();
    }

    public static function categorias(): array
    {
        // usuário, preço normal, preço de visitante (Prato Livre)
        return [
            'aluno' => [8, 8.50, 17.00],
            'bolsista' => [10, 2.00, 17.00],
            'servidor (professor)' => [11, 13.00, 17.00],
        ];
    }

    #[DataProvider('categorias')]
    public function test_segundo_almoco_paga_preco_de_visitante(int $usuario, float $normal, float $visitante): void
    {
        $this->admin()->statement('CALL sp_recarregar_carteira(?, 100, NULL)', [$usuario]);
        $this->assertFalse($this->admin()->table('refeicao')->where('id_usuario', $usuario)->whereRaw('DATE(horario_entrada)=CURDATE()')->exists());
        $inicial = $this->saldo($usuario);

        $primeira = $this->comer($usuario, 'Almoço', self::PRATO);
        $segunda = $this->comer($usuario, 'Almoço', self::PRATO);

        $this->assertSame([$normal, 'CATEGORIA'], [(float) $primeira->valor, $primeira->motivo_preco]);
        $this->assertSame([$visitante, 'REPETICAO'], [(float) $segunda->valor, $segunda->motivo_preco]);
        $this->assertEqualsWithDelta($inicial - $normal - $visitante, $this->saldo($usuario), 0.001);
    }

    public function test_marmitex_depois_do_prato_tambem_e_repeticao(): void
    {
        $this->comer(8, 'Almoço', self::PRATO);

        $marmitex = $this->comer(8, 'Almoço', self::MARMITEX);

        $this->assertSame([20.00, 'REPETICAO'], [(float) $marmitex->valor, $marmitex->motivo_preco]);
    }

    public function test_um_almoco_e_um_jantar_pagam_o_preco_normal(): void
    {
        $this->comer(8, 'Almoço', self::PRATO);

        $jantar = $this->comer(8, 'Jantar', self::PRATO);

        $this->assertSame([8.50, 'CATEGORIA'], [(float) $jantar->valor, $jantar->motivo_preco]);
    }

    public function test_sobremesa_nao_conta_nem_muda_de_preco(): void
    {
        $sobremesa = $this->comer(8, 'Almoço', self::SOBREMESA);
        $prato = $this->comer(8, 'Almoço', self::PRATO);
        $outra = $this->comer(8, 'Almoço', self::SOBREMESA);

        $this->assertSame(3.00, (float) $sobremesa->valor);
        $this->assertSame(8.50, (float) $prato->valor);
        $this->assertSame([3.00, 'CATEGORIA'], [(float) $outra->valor, $outra->motivo_preco]);
    }

    public function test_refeicao_estornada_nao_conta_e_devolve_o_valor(): void
    {
        $primeira = $this->comer(8, 'Almoço', self::PRATO);
        (new Procedimentos)->estornarRefeicao($primeira->id_refeicao, 'erro de lançamento', $this->conta('admin')->id_conta);

        $this->assertSame(60.00, $this->saldo(8));
        $this->assertSame(8.50, (float) $this->comer(8, 'Almoço', self::PRATO)->valor);
        $this->assertRecusa(
            fn () => (new Procedimentos)->estornarRefeicao($primeira->id_refeicao, 'de novo', $this->conta('admin')->id_conta),
            'já foi estornada',
        );
    }

    public function test_preco_enviado_pela_aplicacao_e_ignorado(): void
    {
        $this->admin()->table('refeicao')->insert([
            'id_usuario' => 8, 'id_itens_cardapio' => $this->itemDeHoje('Almoço', self::PRATO),
            'valor' => 0.01, 'id_categoria_valores' => 2, 'motivo_preco' => 'CATEGORIA',
        ]);

        $this->assertSame(51.50, $this->saldo(8));
    }

    public function test_saldo_insuficiente_nao_registra_nada(): void
    {
        // Deixa o saldo menor que o preço do prato
        $this->admin()->statement('CALL sp_ajustar_carteira((SELECT id_carteira FROM carteira_digital WHERE id_usuario = 8), 5, ?, ?)', ['teste', $this->conta('admin')->id_conta]);

        $this->assertRecusa(fn () => $this->comer(8, 'Almoço', self::PRATO), 'Saldo insuficiente');
        $this->assertSame(5.00, $this->saldo(8));
        $this->assertSame('atendendo', $this->admin()->table('itens_fila')->where('id_usuario', 8)->value('situacao'));
    }

    public function test_item_de_outro_dia_e_recusado(): void
    {
        $amanha = $this->admin()->table('itens_cardapio as i')->join('cardapio as c', 'c.id_cardapio', '=', 'i.id_cardapio')
            ->whereRaw('c.data_servico > CURDATE()')->value('i.id_itens_cardapio');

        $this->assertRecusa(
            fn () => $this->admin()->table('refeicao')->insert(['id_usuario' => 8, 'id_itens_cardapio' => $amanha]),
            'cardápio de hoje',
        );
    }

    public function test_usuario_inativo_e_item_sem_preco_sao_recusados(): void
    {
        // Bolsista não tem preço para Marmitex Fit
        $this->assertRecusa(fn () => $this->comer(10, 'Jantar', self::FIT), 'sem preço');

        $this->admin()->table('usuario')->where('id_usuario', 8)->update(['ativo' => 0]);
        $this->assertRecusa(
            fn () => $this->admin()->table('refeicao')->insert(['id_usuario' => 8, 'id_itens_cardapio' => $this->itemDeHoje('Almoço', self::PRATO)]),
            'inativo',
        );
    }

    public function test_entrada_finalizada_nao_gera_segunda_cobranca(): void
    {
        $refeicao = $this->comer(8, 'Almoço', self::PRATO);
        $saldo = $this->saldo(8);

        $this->assertRecusa(
            fn () => (new Procedimentos)->registrarRefeicao($refeicao->id_itens_fila, $this->itemDeHoje('Almoço', 1), 1),
            'não está em atendimento',
        );
        $this->assertSame($saldo, $this->saldo(8));
    }

    public function test_refeicao_nao_e_alterada_nem_apagada(): void
    {
        $r = $this->comer(8, 'Almoço', self::PRATO);
        $consulta = fn () => $this->admin()->table('refeicao')->where('id_refeicao', $r->id_refeicao);

        $this->assertRecusa(fn () => $consulta()->update(['valor' => 1]), 'não pode ser alterada');
        $this->assertRecusa(fn () => $consulta()->delete(), 'estorno');
    }

    public function test_saida_e_registrada_uma_vez_e_depois_da_entrada(): void
    {
        $r = $this->comer(8, 'Almoço', self::PRATO);

        $this->assertRecusa(
            fn () => $this->admin()->table('refeicao')->where('id_refeicao', $r->id_refeicao)->update(['horario_saida' => '2000-01-01 00:00:00']),
            'anterior à entrada',
        );

        (new Procedimentos)->registrarSaida($r->id_refeicao);
        $this->assertRecusa(fn () => (new Procedimentos)->registrarSaida($r->id_refeicao), 'saída já registrada');
    }
}
