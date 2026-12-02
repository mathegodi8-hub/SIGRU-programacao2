<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Autenticavel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Conta de acesso ao sistema. Frequentadores entram com a matrícula e
 * funcionários com o CPF. A senha só é gravada como hash bcrypt (o banco
 * recusa qualquer outro formato).
 */
class ContaAcesso extends Autenticavel
{
    public const FREQUENTADOR = 'FREQUENTADOR';

    public const ATENDENTE = 'ATENDENTE';

    public const COZINHA = 'COZINHA';

    public const NUTRICIONISTA = 'NUTRICIONISTA';

    public const ADMIN = 'ADMIN';

    public const PERFIS = [
        self::FREQUENTADOR => 'Frequentador',
        self::ATENDENTE => 'Atendente',
        self::COZINHA => 'Cozinha',
        self::NUTRICIONISTA => 'Nutricionista',
        self::ADMIN => 'Administrador',
    ];

    /** Perfis que um funcionário pode receber. */
    public const PERFIS_EQUIPE = [
        self::ATENDENTE, self::COZINHA, self::NUTRICIONISTA, self::ADMIN,
    ];

    protected $table = 'conta_acesso';

    protected $primaryKey = 'id_conta';

    public $timestamps = false;

    protected $authPasswordName = 'senha_hash';

    protected $fillable = [
        'login', 'senha_hash', 'perfil', 'id_usuario', 'cpf', 'ativo', 'trocar_senha', 'ultimo_acesso',
    ];

    protected $hidden = ['senha_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'trocar_senha' => 'boolean',
            'ultimo_acesso' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function funcionario(): BelongsTo
    {
        return $this->belongsTo(Funcionario::class, 'cpf', 'cpf');
    }

    public function temPerfil(string ...$perfis): bool
    {
        return in_array($this->perfil, $perfis, true);
    }

    public function nome(): string
    {
        return $this->id_usuario
            ? (string) $this->usuario?->nome_completo
            : (string) $this->funcionario?->nome_funcionario;
    }

    public function perfilNome(): string
    {
        return self::PERFIS[$this->perfil] ?? $this->perfil;
    }

    /** A conta e a pessoa vinculada precisam estar ativas. */
    public function podeEntrar(): bool
    {
        if (! $this->ativo) {
            return false;
        }

        $pessoa = $this->id_usuario ? $this->usuario : $this->funcionario;

        return (bool) $pessoa?->ativo;
    }

    /** Senha temporária legível (sem caracteres que se confundem). */
    public static function gerarSenhaTemporaria(): string
    {
        $letras = 'abcdefghjkmnpqrstuvwxyz';
        $numeros = '23456789';
        $senha = '';

        for ($i = 0; $i < 7; $i++) {
            $senha .= $letras[random_int(0, strlen($letras) - 1)];
        }
        for ($i = 0; $i < 3; $i++) {
            $senha .= $numeros[random_int(0, strlen($numeros) - 1)];
        }

        return Str::ucfirst($senha);
    }

    /** Define uma senha temporária, que precisa ser trocada no próximo acesso. */
    public function redefinirSenha(): string
    {
        $senha = self::gerarSenhaTemporaria();

        $this->forceFill([
            'senha_hash' => Hash::make($senha),
            'trocar_senha' => true,
            'remember_token' => null,
        ])->save();

        return $senha;
    }
}
