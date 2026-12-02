<?php

namespace Tests\Feature;

use App\Models\ContaAcesso;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    private function entrar(string $login, string $senha = self::SENHA)
    {
        return $this->post('/login', ['login' => $login, 'senha' => $senha]);
    }

    public function test_sem_login_nenhuma_tela_abre(): void
    {
        foreach (['/', '/painel', '/fila', '/carteiras', '/cardapio', '/estoque', '/relatorios', '/usuarios', '/senha'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/carteiras/1/ajuste', ['novo_saldo' => 999999, 'motivo' => 'x'])->assertRedirect('/login');
        $this->assertSame(50.00, $this->saldo(1));
        $this->get('/health')->assertNotFound();
    }

    public function test_senhas_estao_somente_em_hash_bcrypt(): void
    {
        $hashes = $this->admin()->table('conta_acesso')->pluck('senha_hash');

        $this->assertNotEmpty($hashes);
        foreach ($hashes as $hash) {
            $this->assertStringStartsWith('$2y$', $hash);
            $this->assertTrue(Hash::check(self::SENHA, $hash));
        }
    }

    public function test_login_por_cpf_e_por_matricula(): void
    {
        $this->get('/login')->assertOk()->assertSee('Matrícula');

        $this->entrar('333.444.555-66')->assertRedirect('/');
        $this->assertAuthenticatedAs($this->conta('admin'));
        $this->assertNotNull($this->conta('admin')->ultimo_acesso);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->entrar('202310001')->assertRedirect('/');
        $this->get('/')->assertRedirect('/painel');
    }

    public function test_mensagem_igual_para_login_ou_senha_errados(): void
    {
        $mensagem = 'Matrícula/CPF ou senha incorretos.';

        $this->entrar('33344455566', 'errada-123')->assertSessionHasErrors(['login' => $mensagem]);
        $this->entrar('00000000000')->assertSessionHasErrors(['login' => $mensagem]);
        $this->assertGuest();
        $this->assertNull(session()->getOldInput('senha'));
    }

    public function test_bloqueia_depois_de_cinco_erros(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->entrar('33344455566', 'errada-123');
        }

        $this->entrar('33344455566')->assertSessionHasErrors('login');
        $this->assertStringContainsString('Muitas tentativas', session('errors')->first('login'));
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->entrar('33344455566')->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_conta_ou_pessoa_desativada_nao_entra_e_perde_a_sessao(): void
    {
        $this->actingAs($this->conta('atendente'))->get('/fila')->assertOk();

        $this->admin()->table('funcionario')->where('cpf', '22233344455')->update(['ativo' => 0]);

        $this->actingAs($this->conta('atendente'))->get('/fila')->assertRedirect('/login');
        $this->assertGuest();
        $this->entrar('22233344455')->assertSessionHasErrors('login');
    }

    public function test_senha_temporaria_obriga_a_troca(): void
    {
        $this->entrar('202410010')->assertRedirect('/');
        $this->get('/painel')->assertRedirect('/senha');
        $this->get('/cardapio')->assertRedirect('/senha');
        $this->get('/senha')->assertOk()->assertSee('senha temporária');

        $this->put('/senha', ['senha_atual' => 'errada', 'senha' => 'novaSenha123', 'senha_confirmation' => 'novaSenha123'])
            ->assertSessionHasErrors('senha_atual');
        $this->put('/senha', ['senha_atual' => self::SENHA, 'senha' => 'curta', 'senha_confirmation' => 'curta'])
            ->assertSessionHasErrors('senha');
        $this->put('/senha', ['senha_atual' => self::SENHA, 'senha' => self::SENHA, 'senha_confirmation' => self::SENHA])
            ->assertSessionHasErrors('senha');

        $this->put('/senha', ['senha_atual' => self::SENHA, 'senha' => 'novaSenha123', 'senha_confirmation' => 'novaSenha123'])
            ->assertRedirect('/');
        $this->get('/painel')->assertOk();

        $conta = $this->conta('visitante');
        $this->assertFalse($conta->trocar_senha);
        $this->assertTrue(Hash::check('novaSenha123', $conta->senha_hash));
    }

    public function test_administrador_cria_e_redefine_acesso(): void
    {
        $this->actingAs($this->conta('admin'))
            ->post('/acessos/usuario/8')
            ->assertSessionHas('senha_temporaria');
        $senha = session('senha_temporaria')['senha'];

        $conta = ContaAcesso::where('id_usuario', 8)->firstOrFail();
        $this->assertSame(['202410013', 'FREQUENTADOR', true], [$conta->login, $conta->perfil, $conta->trocar_senha]);
        $this->assertTrue(Hash::check($senha, $conta->senha_hash));
        $this->post('/acessos/usuario/8')->assertSessionHas('error');

        $this->post("/acessos/{$conta->id_conta}/senha")->assertSessionHas('senha_temporaria');
        $nova = session('senha_temporaria')['senha'];
        $this->assertNotSame($senha, $nova);

        $this->post('/logout');
        $this->entrar('202410013', $nova)->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_administrador_nao_desativa_a_si_mesmo(): void
    {
        $admin = $this->conta('admin');

        $this->actingAs($admin)->post("/acessos/{$admin->id_conta}/situacao")->assertSessionHas('error');
        $this->assertTrue($this->conta('admin')->ativo);
    }
}
