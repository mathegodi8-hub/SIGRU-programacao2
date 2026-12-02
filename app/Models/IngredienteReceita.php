<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngredienteReceita extends Model
{
    protected $table = 'itens_receita_produto';

    protected $primaryKey = 'id_receita_produto';

    public $timestamps = false;

    protected $fillable = ['qtd_produto', 'id_receita', 'id_produto'];

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'id_produto', 'id_produto');
    }
}
