<?php

namespace App\Http\Controllers;

use App\Http\Requests\FornecedorRequest;
use App\Models\Fornecedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FornecedorController extends Controller
{
    public function index(Request $request): View
    {
        $busca = trim($request->string('busca'));
        $like = addcslashes($busca, '%_\\');

        return view('fornecedores.index', [
            'title' => 'Fornecedores',
            'busca' => $busca,
            'fornecedores' => Fornecedor::with('bairro.cidade')
                ->when($busca !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('razao_social', 'like', "%{$like}%")
                    ->orWhere('cnpj', 'like', "{$like}%")))
                ->orderBy('razao_social')
                ->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->formulario(new Fornecedor, 'Cadastrar fornecedor');
    }

    public function store(FornecedorRequest $request): RedirectResponse
    {
        Fornecedor::create($request->validated());

        return redirect()->route('fornecedores.index')->with('success', 'Fornecedor cadastrado.');
    }

    public function edit(Fornecedor $fornecedor): View
    {
        return $this->formulario($fornecedor, 'Editar fornecedor');
    }

    public function update(FornecedorRequest $request, Fornecedor $fornecedor): RedirectResponse
    {
        $fornecedor->update($request->validated());

        return redirect()->route('fornecedores.index')->with('success', 'Fornecedor atualizado.');
    }

    public function destroy(Fornecedor $fornecedor): RedirectResponse
    {
        $fornecedor->delete(); // com histórico, a chave estrangeira recusa

        return redirect()->route('fornecedores.index')->with('success', 'Fornecedor excluído.');
    }

    private function formulario(Fornecedor $fornecedor, string $titulo): View
    {
        return view('fornecedores.form', [
            'title' => $titulo,
            'fornecedor' => $fornecedor,
            'bairros' => $this->bairrosComCidade(),
        ]);
    }
}
