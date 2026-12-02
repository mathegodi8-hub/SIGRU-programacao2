<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Preenchido pelos triggers da tabela de preços. */
class HistoricoPreco extends Model
{
    protected $table = 'historico_preco';

    protected $primaryKey = 'id_historico';

    public $timestamps = false;

    protected $casts = ['data' => 'datetime'];

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(ItensCardapioTipo::class, 'id_tipo', 'id_tipo');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaUsuario::class, 'id_categoria', 'id_categoria');
    }

    public function conta(): BelongsTo
    {
        return $this->belongsTo(ContaAcesso::class, 'id_conta', 'id_conta');
    }
}
