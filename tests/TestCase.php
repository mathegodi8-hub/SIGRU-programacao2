<?php

namespace Tests;

use App\Models\ContaAcesso;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Tests\Support\ScriptsSql;

/**
 * Cada teste começa com o banco recém-criado a partir dos scripts.
 * A aplicação usa o usuário restrito (sigru_app), como em produção;
 * a conexão "admin" serve para preparar cenários e conferir os triggers.
 */
abstract class TestCase extends BaseTestCase
{
    /** Senha das contas de demonstração do seed. */
    protected const SENHA = 'Sigru@2026';

    protected function setUp(): void
    {
        parent::setUp();

        $banco = config('database.connections.mysql.database');
        if ($banco !== ScriptsSql::BANCO) {
            $this->fail("Os testes só podem usar o banco ".ScriptsSql::BANCO.", não \"{$banco}\".");
        }

        $admin = array_merge(config('database.connections.mysql'), [
            'username' => env('DB_ADMIN_USERNAME', 'root'),
            'password' => (string) env('DB_ADMIN_PASSWORD', ''),
        ]);

        ScriptsSql::recriar($admin);

        config(['database.connections.admin' => $admin]);
        DB::purge('admin');
        DB::purge('mysql');
    }

    protected function tearDown(): void
    {
        DB::disconnect('admin');
        DB::disconnect('mysql');

        parent::tearDown();
    }

    protected function admin(): Connection
    {
        return DB::connection('admin');
    }

    /** Conta de demonstração: admin, atendente, chef, auxiliar, nutricionista... */
    protected function conta(string $quem): ContaAcesso
    {
        $logins = [
            'admin' => '33344455566',
            'atendente' => '22233344455',
            'chef' => '11122233344',
            'auxiliar' => '77788899900',
            'nutricionista' => '66677788899',
            'aluno' => '202310001',
            'aluno2' => '202310002',
            'bolsista' => '202310003',
            'servidor' => '20251001',
            'visitante' => '202410010',
        ];

        return ContaAcesso::where('login', $logins[$quem])->firstOrFail();
    }

    /** Item do cardápio de hoje por turno e tipo. */
    protected function itemDeHoje(string $turno, int $tipo): int
    {
        return (int) $this->admin()->table('itens_cardapio as i')
            ->join('cardapio as c', 'c.id_cardapio', '=', 'i.id_cardapio')
            ->whereRaw('c.data_servico = CURDATE()')
            ->where('c.turno', $turno)->where('i.id_tipo', $tipo)
            ->value('i.id_itens_cardapio');
    }

    protected function saldo(int $usuario): float
    {
        return (float) $this->admin()->table('carteira_digital')->where('id_usuario', $usuario)->value('saldo');
    }

    /** Garante que o banco recusa a operação com a mensagem ou código esperado. */
    protected function assertRecusa(callable $operacao, string $trecho): void
    {
        try {
            $operacao();
        } catch (QueryException $e) {
            $this->assertStringContainsString($trecho, $e->getMessage());

            return;
        }

        $this->fail("A operação deveria ter sido recusada ({$trecho}).");
    }
}
