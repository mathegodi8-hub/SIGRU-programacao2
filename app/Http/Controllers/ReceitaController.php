<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceitaRequest;
use App\Models\IngredienteReceita;
use App\Models\Produto;
use App\Models\Receita;
use App\Services\Procedimentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReceitaController extends Controller
{
    public function index(): View
    {
        return view('receitas.index', [
            'title' => 'Receitas',
            'receitas' => Receita::withCount('ingredientes')->orderBy('nome')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('receitas.create', ['title' => 'Nova receita', 'receita' => new Receita]);
    }

    public function store(ReceitaRequest $request): RedirectResponse
    {
        $receita = Receita::create($request->validated());

        return redirect()->route('receitas.show', $receita)->with('success', 'Receita criada. Informe os ingredientes.');
    }

    public function show(Receita $receita): View
    {
        return view('receitas.show', [
            'title' => $receita->nome,
            'receita' => $receita->load('ingredientes.produto.estoque'),
            'produtos' => Produto::orderBy('nome_produto')->get(),
        ]);
    }

    public function update(ReceitaRequest $request, Receita $receita): RedirectResponse
    {
        $receita->update($request->validated());

        return back()->with('success', 'Receita atualizada.');
    }

    public function destroy(Receita $receita): RedirectResponse
    {
        // Receita usada em um cardápio é protegida pela chave estrangeira
        DB::transaction(function () use ($receita) {
            $receita->ingredientes()->delete();
            $receita->delete();
        });

        return redirect()->route('receitas.index')->with('success', 'Receita excluída.');
    }

    public function storeIngrediente(Request $request, Receita $receita): RedirectResponse
    {
        $dados = $request->validate([
            'id_produto' => [
                'required', 'integer', 'exists:produto,id_produto',
                Rule::unique('itens_receita_produto', 'id_produto')->where('id_receita', $receita->id_receita),
            ],
            'qtd_produto' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100000'],
        ], ['id_produto.unique' => 'Este ingrediente já está na receita.']);

        $receita->ingredientes()->create($dados);

        return back()->with('success', 'Ingrediente adicionado.');
    }

    public function destroyIngrediente(Receita $receita, IngredienteReceita $ingrediente): RedirectResponse
    {
        abort_unless($ingrediente->id_receita === $receita->id_receita, 404);

        $ingrediente->delete();

        return back()->with('success', 'Ingrediente removido.');
    }

    public function produzir(Request $request, Receita $receita, Procedimentos $banco): RedirectResponse
    {
        $dados = $request->validate([
            'porcoes' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100000'],
        ]);

        $banco->produzirReceita($receita->id_receita, (string) $dados['porcoes'], $this->conta()->id_conta);

        return back()->with('success', 'Produção registrada: ingredientes baixados do estoque.');
    }
}
