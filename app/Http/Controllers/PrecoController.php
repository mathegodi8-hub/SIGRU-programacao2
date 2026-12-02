<?php

namespace App\Http\Controllers;

use App\Models\CategoriaUsuario;
use App\Models\HistoricoPreco;
use App\Models\ItensCardapioTipo;
use App\Models\Preco;
use App\Services\Procedimentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PrecoController extends Controller
{
    public function index(): View
    {
        return view('precos.index', [
            'title' => 'Preços',
            'tipos' => ItensCardapioTipo::orderBy('id_tipo')->get(),
            'categorias' => CategoriaUsuario::orderBy('id_categoria')->get(),
            'precos' => Preco::all()->mapWithKeys(fn ($p) => [$p->id_tipo.'-'.$p->id_categoria => $p->valor]),
            'historico' => Gate::allows('precos.editar')
                ? HistoricoPreco::with(['tipo', 'categoria', 'conta.funcionario'])
                    ->orderByDesc('id_historico')->limit(20)->get()
                : collect(),
        ]);
    }

    /** Recebe a tabela inteira e grava somente o que mudou. */
    public function update(Request $request, Procedimentos $banco): RedirectResponse
    {
        $dados = $request->validate([
            'precos' => ['required', 'array'],
            'precos.*' => ['array'],
            'precos.*.*' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:1000'],
        ]);

        $atuais = Preco::all()->mapWithKeys(fn ($p) => [$p->id_tipo.'-'.$p->id_categoria => (float) $p->valor]);
        $tipos = ItensCardapioTipo::pluck('id_tipo')->flip();
        $categorias = CategoriaUsuario::pluck('id_categoria')->flip();
        $alterados = 0;

        foreach ($dados['precos'] as $idTipo => $porCategoria) {
            foreach ($porCategoria as $idCategoria => $valor) {
                if ($valor === null || ! $tipos->has($idTipo) || ! $categorias->has($idCategoria)) {
                    continue;
                }

                if (($atuais[$idTipo.'-'.$idCategoria] ?? null) === (float) $valor) {
                    continue;
                }

                $banco->salvarPreco((int) $idTipo, (int) $idCategoria, (string) $valor, $this->conta()->id_conta);
                $alterados++;
            }
        }

        return redirect()->route('precos.index')->with(
            'success',
            $alterados ? "{$alterados} preço(s) atualizado(s)." : 'Nenhum preço foi alterado.'
        );
    }

    public function storeTipo(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'descricao' => ['required', 'string', 'max:50', 'unique:itens_cardapio_tipo,descricao'],
            'refeicao_principal' => ['required', 'boolean'],
        ]);

        ItensCardapioTipo::create($dados);

        return redirect()->route('precos.index')->with('success', 'Tipo de item criado. Defina os preços.');
    }
}
