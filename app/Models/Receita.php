<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receita extends Model
{
    protected $table = 'receita';

    protected $primaryKey = 'id_receita';

    public $timestamps = false;

    protected $fillable = ['nome', 'rendimento', 'preparo'];

    public function ingredientes(): HasMany
    {
        return $this->hasMany(IngredienteReceita::class, 'id_receita', 'id_receita');
    }

    public function itensCardapio(): BelongsToMany
    {
        return $this->belongsToMany(ItensCardapio::class, 'itens_cardapio_receita', 'id_receita', 'id_itens_cardapio');
    }
}
