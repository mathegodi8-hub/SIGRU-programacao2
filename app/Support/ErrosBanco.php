<?php

namespace App\Support;

use Illuminate\Database\QueryException;

class ErrosBanco
{
    /** Mensagem para o usuário, ou null quando o erro não é uma recusa esperada. */
    public static function mensagem(QueryException $e): ?string
    {
        $estado = (string) ($e->errorInfo[0] ?? '');
        $codigo = (int) ($e->errorInfo[1] ?? 0);

        // Recusa feita por trigger ou procedure: a mensagem já está pronta
        if ($estado === '45000') {
            return (string) ($e->errorInfo[2] ?? 'Operação recusada pelo banco de dados.');
        }

        return match ($codigo) {
            1062 => 'Já existe um registro com esses dados.',
            // 1216/1217: mesmas recusas, sem detalhes, para o usuário restrito
            1217, 1451 => 'Não é possível excluir ou alterar: há registros vinculados.',
            1216, 1452 => 'Um dos itens escolhidos não existe mais.',
            1264, 1406 => 'Um dos valores informados é grande demais.',
            3819 => 'Valor fora das regras permitidas.',
            1205, 1213 => 'O sistema estava ocupado com outra operação. Tente novamente.',
            default => null,
        };
    }
}
