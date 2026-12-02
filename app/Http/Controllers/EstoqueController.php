<?php

namespace App\Http\Controllers;

use App\Http\Requests\MovimentoEstoqueRequest;
use App\Http\Requests\ProdutoRequest;
use App\Models\Fornecedor;
use App\Models\MovimentoEstoque;
use App\Models\Produto;
use App\Models\TipoProduto;
use App\Models\Visoes\EstoqueStatus;
use App\Services\Procedimentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EstoqueController extends Controller
{
    public function index(Request $request): View
    {
        $busca = trim($request->string('busca'));
        $alertas = $request->boolean('alertas');

        return view('estoque.index', [
            'title' => 'Estoque',
            'busca' => $busca,
            'somenteAlertas' => $alertas,
            'estoque' => EstoqueStatus::query()
                ->when($busca !== '', fn ($q) => $q->where('nome_produto', 'like', '%'.addcslashes($busca, '%_\\').'%'))
                ->when($alertas, fn ($q) => $q->where('status_estoque', '<>', 'OK'))
                ->orderBy('descricao_tipo')->orderBy('nome_produto')
                ->paginate(20)->withQueryString(),
            'totalAlertas' => EstoqueStatus::where('status_estoque', '<>', 'OK')->count(),
            'produtos' => Produto::orderBy('nome_produto')->get(),
            'fornecedores' => Fornecedor::orderBy('razao_social')->get(['cnpj', 'razao_social']),
            'tiposProduto' => TipoProduto::orderBy('descricao_tipo')->get(),
            'unidades' => ProdutoRequest::UNIDADES,
        ]);
    }

    public function movimentos(): View
    {
        return view('estoque.movimentos', [
            'title' => 'Movimentações de estoque',
            'movimentos' => MovimentoEstoque::query()
                ->with(['produto', 'fornecedor', 'conta.funcionario'])
                ->orderByDesc('data_movimento')->orderByDesc('id_movimento')
                ->paginate(20),
        ]);
    }

    public function storeProduto(ProdutoRequest $request, Procedimentos $banco): RedirectResponse
    {
        // O trigger trg_produto_cria_estoque cria o saldo zerado
        $produto = Produto::create($request->safe()->except('quantidade_inicial'));

        if ((float) $request->validated('quantidade_inicial') > 0) {
            $banco->movimentarEstoque(
                'ENTRADA',
                (string) $request->validated('quantidade_inicial'),
                $produto->id_produto,
                null,
                $this->conta()->id_conta,
            );
        }

        return redirect()->route('estoque.index')->with('success', 'Mercadoria "'.$produto->nome_produto.'" cadastrada.');
    }

    public function updateProduto(Request $request, Produto $produto): RedirectResponse
    {
        $dados = $request->validate([
            'estoque_minimo' => ['required', 'numeric', 'decimal:0,3', 'min:0', 'max:1000000'],
        ]);

        $produto->update($dados);

        return back()->with('success', 'Estoque mínimo de "'.$produto->nome_produto.'" atualizado.');
    }

    public function movimentar(MovimentoEstoqueRequest $request, Procedimentos $banco): RedirectResponse
    {
        $dados = $request->validated();

        $banco->movimentarEstoque(
            $dados['tipo_movimento'],
            (string) $dados['quantidade_mov'],
            (int) $dados['id_produto'],
            // Fornecedor só faz sentido em uma entrada
            $dados['tipo_movimento'] === 'ENTRADA' ? ($dados['cnpj_fornecedor'] ?? null) : null,
            $this->conta()->id_conta,
        );

        return redirect()->route('estoque.index')->with('success', 'Movimentação registrada e estoque atualizado.');
    }
}
