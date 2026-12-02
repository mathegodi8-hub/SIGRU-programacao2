<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Funcionario extends Model
{
    public const PRIVILEGIOS = [
        'CAIXA' => 'Caixa',
        'FILA' => 'Fila',
        'ESTOQUE' => 'Estoque',
        'CARDAPIO' => 'Cardápio (permite à cozinha editar)',
        'RELATORIOS' => 'Relatórios',
        'TOTAL' => 'Total',
    ];

    protected $table = 'funcionario';

    protected $primaryKey = 'cpf';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'cpf',
        'nome_funcionario',
        'cargo',
        'privilegios',
        'id_bairro',
        'endereco',
        'cep',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function bairro(): BelongsTo
    {
        return $this->belongsTo(Bairro::class, 'id_bairro', 'id_bairro');
    }

    public function acesso(): HasOne
    {
        return $this->hasOne(ContaAcesso::class, 'cpf', 'cpf');
    }

    public function listaPrivilegios(): array
    {
        return array_filter(array_map('trim', explode(',', (string) $this->privilegios)));
    }

    public function temPrivilegio(string $privilegio): bool
    {
        return in_array($privilegio, $this->listaPrivilegios(), true);
    }
}
