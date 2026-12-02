<?php

use App\Models\ContaAcesso;

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'contas',
        ],
    ],

    // As contas ficam na tabela conta_acesso (senha em bcrypt, coluna senha_hash)
    'providers' => [
        'contas' => [
            'driver' => 'eloquent',
            'model' => ContaAcesso::class,
        ],
    ],

    // Não há recuperação por e-mail: o administrador gera uma senha temporária
    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
