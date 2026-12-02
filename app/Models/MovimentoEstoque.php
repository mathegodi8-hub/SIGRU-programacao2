<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimentoEstoque extends Model
{
    protected $table = 'movimento_estoque';

    protected $primaryKey = 'id_movimento';

    public $timestamps = false;

    // Somente leitura: gravado apenas por procedures e triggers do banco
    protected $casts = [
        'data_movimento' => 'datetime',
    ];

    public function conta(): BelongsTo
    {
        return $this->belongsTo(ContaAcesso::class, 'id_conta', 'id_conta');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'id_produto', 'id_produto');
    }

    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class, 'cnpj_fornecedor', 'cnpj');
    }
}
