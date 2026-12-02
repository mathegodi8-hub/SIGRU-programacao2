<?php

namespace Tests\Support;

use PDO;
use RuntimeException;

/** Recria o banco de testes executando os scripts reais de database/sql. */
class ScriptsSql
{
    public const BANCO = 'sigru_test';

    private const ARQUIVOS = ['sigru_create', 'sigru_seed', 'sigru_avancado', 'sigru_seguranca'];

    private static ?array $comandos = null;

    private static ?PDO $pdo = null;

    public static function recriar(array $config): void
    {
        self::$pdo ??= new PDO(
            sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $config['host'], $config['port'])
                .($config['unix_socket'] ? ';unix_socket='.$config['unix_socket'] : ''),
            $config['username'],
            $config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
        self::$pdo->exec("SET time_zone = '".$config['timezone']."'");

        foreach (self::comandos() as $comando) {
            self::$pdo->query($comando)->closeCursor();
        }
    }

    private static function comandos(): array
    {
        if (self::$comandos !== null) {
            return self::$comandos;
        }

        self::$comandos = [];

        foreach (self::ARQUIVOS as $arquivo) {
            $sql = file_get_contents(base_path("database/sql/{$arquivo}.sql"));

            // Troca o nome do banco; nada aqui pode alcançar o banco "sigru"
            $sql = preg_replace('/\b(DATABASE IF EXISTS|DATABASE|USE|ON) sigru\b/', '$1 '.self::BANCO, $sql);

            if (preg_match('/\b(DATABASE( IF EXISTS)?|USE) sigru\s*;|\bsigru\./', $sql)) {
                throw new RuntimeException("{$arquivo}.sql ainda referencia o banco principal.");
            }

            array_push(self::$comandos, ...self::separar($sql));
        }

        return self::$comandos;
    }

    /** Separa os comandos respeitando a diretiva DELIMITER do cliente mysql. */
    private static function separar(string $sql): array
    {
        $comandos = [];
        $delimitador = ';';
        $atual = '';

        foreach (preg_split('/\R/', $sql) as $linha) {
            $limpa = trim($linha);

            if ($atual === '' && ($limpa === '' || str_starts_with($limpa, '--'))) {
                continue;
            }

            if (preg_match('/^DELIMITER\s+(\S+)$/i', $limpa, $m)) {
                $delimitador = $m[1];

                continue;
            }

            // Remove comentário no fim da linha (depois do delimitador)
            $semComentario = rtrim(preg_replace('/'.preg_quote($delimitador, '/').'\s*--.*$/', $delimitador, $linha));

            if (str_ends_with($semComentario, $delimitador)) {
                $atual .= substr($semComentario, 0, -strlen($delimitador));
                $comandos[] = $atual;
                $atual = '';

                continue;
            }

            $atual .= $linha."\n";
        }

        return $comandos;
    }
}
