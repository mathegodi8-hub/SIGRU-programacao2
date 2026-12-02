<?php

namespace App\Models\Visoes;

use Illuminate\Database\Eloquent\Model;

/** Base dos modelos somente leitura ligados às views do banco. */
abstract class Visao extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;
}
