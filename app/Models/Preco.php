<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Preço por tipo de item e categoria. Alterado só por sp_salvar_preco. */
class Preco extends Model
{
    protected $table = 'itens_cardapio_tipo_categorias_valores';

    protected $primaryKey = 'id_categoria_valores';

    public $timestamps = false;
}
