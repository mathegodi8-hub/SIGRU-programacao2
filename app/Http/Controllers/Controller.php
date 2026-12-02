<?php

namespace App\Http\Controllers;

use App\Models\Bairro;
use App\Models\ContaAcesso;
use Illuminate\Support\Collection;

abstract class Controller
{
    /** Conta de quem está logado. */
    protected function conta(): ContaAcesso
    {
        return auth()->user();
    }

    protected function bairrosComCidade(): Collection
    {
        return Bairro::query()
            ->with('cidade')
            ->join('cidade', 'cidade.id_cidade', '=', 'bairro.id_cidade')
            ->orderBy('cidade.descricao')
            ->orderBy('bairro.descricao')
            ->select('bairro.*')
            ->get();
    }
}
