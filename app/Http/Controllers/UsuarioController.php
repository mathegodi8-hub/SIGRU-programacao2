<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Models\CategoriaUsuario;
use App\Models\Usuario;
use App\Services\Procedimentos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $busca = trim($request->string('busca'));
        $situacao = $request->query('situacao') === 'inativos' ? 'inativos' : 'ativos';

        return view('usuarios.index', [
            'title' => 'Usuários',
            'busca' => $busca,
            'situacao' => $situacao,
            'usuarios' => Usuario::query()
                ->with(['categoria', 'carteira', 'acesso'])
                ->busca($busca)
                ->where('ativo', $situacao === 'ativos')
                ->orderBy('nome_completo')
                ->paginate(15)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->formulario(new Usuario, 'Cadastrar usuário');
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        // A carteira é criada pelo trigger trg_usuario_cria_carteira
        $usuario = Usuario::create($request->validated());

        return redirect()->route('usuarios.edit', $usuario)
            ->with('success', 'Usuário cadastrado com carteira zerada. Se ele for usar o sistema, crie o acesso abaixo.');
    }

    public function edit(Usuario $usuario): View
    {
        return $this->formulario($usuario->load(['acesso', 'carteira']), 'Editar usuário');
    }

    public function update(UsuarioRequest $request, Usuario $usuario): RedirectResponse
    {
        $usuario->update($request->validated());

        return redirect()->route('usuarios.index')->with('success', 'Usuário atualizado.');
    }

    public function destroy(Usuario $usuario, Procedimentos $banco): RedirectResponse
    {
        $mensagem = $banco->excluirUsuario($usuario->id_usuario) === 'EXCLUIDO'
            ? 'Usuário excluído.'
            : 'O usuário tem histórico, por isso foi desativado (o acesso também). Nada foi apagado.';

        return redirect()->route('usuarios.index')->with('success', $mensagem);
    }

    public function reativar(Usuario $usuario): RedirectResponse
    {
        DB::transaction(function () use ($usuario) {
            $usuario->update(['ativo' => true]);
            $usuario->acesso?->update(['ativo' => true]);
        });

        return redirect()->route('usuarios.index')->with('success', 'Usuário reativado.');
    }

    private function formulario(Usuario $usuario, string $titulo): View
    {
        return view('usuarios.form', [
            'title' => $titulo,
            'usuario' => $usuario,
            'categorias' => CategoriaUsuario::orderBy('descricao')->get(),
            'bairros' => $this->bairrosComCidade(),
        ]);
    }
}
