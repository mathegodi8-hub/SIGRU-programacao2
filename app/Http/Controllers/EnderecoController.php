<?php

namespace App\Http\Controllers;

use App\Models\Bairro;
use App\Services\Procedimentos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnderecoController extends Controller
{
    /** Recebe a cidade e o bairro devolvidos pelo ViaCEP e responde com o id do bairro. */
    public function bairro(Request $request, Procedimentos $banco): JsonResponse
    {
        $dados = $request->validate([
            'cidade' => ['required', 'string', 'max:100'],
            'uf' => ['required', 'alpha:ascii', 'size:2'],
            'codigo_ibge' => ['required', 'digits:7'],
            'bairro' => ['required', 'string', 'max:100'],
        ]);

        $id = $banco->obterBairro($dados['cidade'], $dados['uf'], $dados['codigo_ibge'], $dados['bairro']);
        $bairro = Bairro::with('cidade')->findOrFail($id);

        return response()->json([
            'id_bairro' => $bairro->id_bairro,
            'rotulo' => $bairro->descricao.' — '.$bairro->cidade->descricao,
        ]);
    }
}
