<?php

namespace App\Http\Controllers;

use App\Http\Requests\FuncionarioRequest;
use App\Models\Funcionario;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FuncionarioController extends Controller
{
    public function index(): View
    {
        return view('funcionarios.index', [
            'title' => 'Funcionários',
            'funcionarios' => Funcionario::with('acesso')->orderBy('nome_funcionario')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return $this->formulario(new Funcionario, 'Cadastrar funcionário');
    }

    public function store(FuncionarioRequest $request): RedirectResponse
    {
        $funcionario = Funcionario::create($request->paraGravar());

        return redirect()->route('funcionarios.edit', $funcionario->cpf)
            ->with('success', 'Funcionário cadastrado. Se ele for usar o sistema, crie o acesso abaixo.');
    }

    public function edit(Funcionario $funcionario): View
    {
        return $this->formulario($funcionario->load('acesso'), 'Editar funcionário');
    }

    public function update(FuncionarioRequest $request, Funcionario $funcionario): RedirectResponse
    {
        $dados = $request->paraGravar();

        if (! $dados['ativo'] && $funcionario->cpf === $this->conta()->cpf) {
            return back()->with('error', 'Você não pode desativar o próprio cadastro.')->withInput();
        }

        // O trigger impede a desativação do último administrador
        $funcionario->update($dados);

        return redirect()->route('funcionarios.index')->with('success', 'Funcionário atualizado.');
    }

    private function formulario(Funcionario $funcionario, string $titulo): View
    {
        return view('funcionarios.form', [
            'title' => $titulo,
            'funcionario' => $funcionario,
            'bairros' => $this->bairrosComCidade(),
        ]);
    }
}
