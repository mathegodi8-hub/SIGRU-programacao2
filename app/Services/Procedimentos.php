<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Chamadas às stored procedures. Cada procedure controla a própria
 * transação, por isso não deve ser envolvida em DB::transaction().
 * As recusas do banco chegam como QueryException (SQLSTATE 45000) e são
 * convertidas em mensagem para o usuário em bootstrap/app.php.
 */
class Procedimentos
{
    /** Cadastra a cidade e o bairro, se preciso, e retorna o id do bairro. */
    public function obterBairro(string $cidade, string $uf, string $codigoIbge, string $bairro): int
    {
        DB::statement('CALL sp_obter_bairro(?, ?, ?, ?, @sigru_bairro)', [$cidade, $uf, $codigoIbge, $bairro]);

        return (int) DB::selectOne('SELECT @sigru_bairro AS id')->id;
    }

    public function entrarFila(int $idUsuario, int $idFila): void
    {
        DB::statement('CALL sp_entrar_fila(?, ?)', [$idUsuario, $idFila]);
    }

    /** Retorna o id da entrada chamada. */
    public function chamarProximo(): int
    {
        DB::statement('CALL sp_chamar_proximo(@sigru_chamado)');

        return (int) DB::selectOne('SELECT @sigru_chamado AS id')->id;
    }

    public function atenderFila(int $idItemFila): void
    {
        DB::statement('CALL sp_atender_fila(?)', [$idItemFila]);
    }

    /** $idUsuario preenchido: o próprio frequentador cancelando a sua entrada. */
    public function cancelarFila(int $idItemFila, ?int $idUsuario = null): void
    {
        DB::statement('CALL sp_cancelar_fila(?, ?)', [$idItemFila, $idUsuario]);
    }

    public function registrarRefeicao(int $idItemFila, int $idItemCardapio, int $idConta): void
    {
        DB::statement('CALL sp_registrar_refeicao(?, ?, ?)', [$idItemFila, $idItemCardapio, $idConta]);
    }

    public function registrarSaida(int $idRefeicao): void
    {
        DB::statement('CALL sp_registrar_saida(?)', [$idRefeicao]);
    }

    public function estornarRefeicao(int $idRefeicao, string $motivo, int $idConta): void
    {
        DB::statement('CALL sp_estornar_refeicao(?, ?, ?)', [$idRefeicao, $motivo, $idConta]);
    }

    public function recarregarCarteira(int $idUsuario, string $valor, int $idConta): void
    {
        DB::statement('CALL sp_recarregar_carteira(?, ?, ?)', [$idUsuario, $valor, $idConta]);
    }

    public function ajustarCarteira(int $idCarteira, string $novoSaldo, string $motivo, int $idConta): void
    {
        DB::statement('CALL sp_ajustar_carteira(?, ?, ?, ?)', [$idCarteira, $novoSaldo, $motivo, $idConta]);
    }

    public function movimentarEstoque(string $tipo, string $quantidade, int $idProduto, ?string $cnpj, int $idConta): void
    {
        DB::statement('CALL sp_movimentar_estoque(?, ?, ?, ?, ?)', [$tipo, $quantidade, $idProduto, $cnpj, $idConta]);
    }

    public function produzirReceita(int $idReceita, string $porcoes, int $idConta): void
    {
        DB::statement('CALL sp_produzir_receita(?, ?, ?)', [$idReceita, $porcoes, $idConta]);
    }

    public function salvarPreco(int $idTipo, int $idCategoria, string $valor, int $idConta): void
    {
        DB::statement('CALL sp_salvar_preco(?, ?, ?, ?)', [$idTipo, $idCategoria, $valor, $idConta]);
    }

    /** Retorna 'EXCLUIDO' ou 'DESATIVADO'. */
    public function excluirUsuario(int $idUsuario): string
    {
        DB::statement('CALL sp_excluir_usuario(?, @sigru_exclusao)', [$idUsuario]);

        return (string) DB::selectOne('SELECT @sigru_exclusao AS resultado')->resultado;
    }
}
