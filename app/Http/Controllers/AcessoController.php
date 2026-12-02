<?php

namespace App\Http\Controllers;

use App\Models\ContaAcesso;
use App\Models\Funcionario;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Criação e manutenção de logins (somente administrador). */
class AcessoController extends Controller
{
    public function criarUsuario(Usuario $usuario): RedirectResponse
    {
        return $this->criar([
            'login' => (string) $usuario->matricula,
            'perfil' => ContaAcesso::FREQUENTADOR,
            'id_usuario' => $usuario->id_usuario,
        ], $usuario->acesso !== null);
    }

    public function criarFuncionario(Request $request, Funcionario $funcionario): RedirectResponse
    {
        $dados = $request->validate(['perfil' => ['required', Rule::in(ContaAcesso::PERFIS_EQUIPE)]]);

        return $this->criar([
            'login' => $funcionario->cpf,
            'perfil' => $dados['perfil'],
            'cpf' => $funcionario->cpf,
        ], $funcionario->acesso !== null);
    }

    public function redefinirSenha(ContaAcesso $conta): RedirectResponse
    {
        if ($this->ehPropria($conta)) {
            return back()->with('error', 'Para a sua própria senha, use "Trocar senha".');
        }

        return $this->comSenha($conta->login, $conta->redefinirSenha());
    }

    public function alternarSituacao(ContaAcesso $conta): RedirectResponse
    {
        if ($this->ehPropria($conta)) {
            return back()->with('error', 'Você não pode desativar o próprio acesso.');
        }

        $conta->update(['ativo' => ! $conta->ativo]);

        return back()->with('success', $conta->ativo ? 'Acesso reativado.' : 'Acesso desativado.');
    }

    public function alterarPerfil(Request $request, ContaAcesso $conta): RedirectResponse
    {
        abort_if($conta->perfil === ContaAcesso::FREQUENTADOR, 404);

        if ($this->ehPropria($conta)) {
            return back()->with('error', 'Você não pode alterar o próprio perfil.');
        }

        $dados = $request->validate(['perfil' => ['required', Rule::in(ContaAcesso::PERFIS_EQUIPE)]]);
        $conta->update($dados);

        return back()->with('success', 'Perfil alterado.');
    }

    private function criar(array $dados, bool $jaExiste): RedirectResponse
    {
        if ($jaExiste) {
            return back()->with('error', 'Esta pessoa já tem acesso.');
        }

        $senha = ContaAcesso::gerarSenhaTemporaria();

        ContaAcesso::create($dados + [
            'senha_hash' => Hash::make($senha),
            'trocar_senha' => true,
            'ativo' => true,
        ]);

        return $this->comSenha($dados['login'], $senha);
    }

    /** A senha temporária aparece uma única vez; no banco fica só o hash. */
    private function comSenha(string $login, string $senha): RedirectResponse
    {
        return back()->with('senha_temporaria', ['login' => $login, 'senha' => $senha]);
    }

    private function ehPropria(ContaAcesso $conta): bool
    {
        return $conta->id_conta === $this->conta()->id_conta;
    }
}
