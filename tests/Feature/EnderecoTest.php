<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Endereço preenchido pela consulta de CEP. */
class EnderecoTest extends TestCase
{
    private const VIACEP = ['cidade' => 'Montes Claros', 'uf' => 'MG', 'codigo_ibge' => '3143302', 'bairro' => 'Vila Mauricéia'];

    public function test_cadastra_o_bairro_uma_unica_vez(): void
    {
        $this->actingAs($this->conta('admin'));
        $antes = $this->admin()->table('bairro')->count();

        $id = $this->postJson('/enderecos/bairro', self::VIACEP)
            ->assertOk()->assertJsonPath('rotulo', 'Vila Mauricéia — Montes Claros')->json('id_bairro');

        $this->postJson('/enderecos/bairro', self::VIACEP)->assertOk()->assertJsonPath('id_bairro', $id);
        $this->assertSame($antes + 1, $this->admin()->table('bairro')->count());
        $this->assertSame(5, $this->admin()->table('cidade')->count());
    }

    public function test_reaproveita_bairro_existente_e_cria_cidade_nova(): void
    {
        $this->actingAs($this->conta('admin'));

        $this->postJson('/enderecos/bairro', ['bairro' => 'centro'] + self::VIACEP)->assertJsonPath('id_bairro', 1);

        $this->postJson('/enderecos/bairro', ['cidade' => 'Belo Horizonte', 'uf' => 'MG', 'codigo_ibge' => '3106200', 'bairro' => 'Savassi'])
            ->assertOk()->assertJsonPath('rotulo', 'Savassi — Belo Horizonte');
        $this->assertSame(6, $this->admin()->table('cidade')->count());
    }

    public function test_valida_os_dados_e_a_permissao(): void
    {
        $this->actingAs($this->conta('admin'))->postJson('/enderecos/bairro', ['bairro' => ''] + self::VIACEP)
            ->assertStatus(422)->assertJsonValidationErrors('bairro');

        $this->actingAs($this->conta('atendente'))->postJson('/enderecos/bairro', self::VIACEP)->assertForbidden();
    }

    public function test_cep_e_gravado_sem_mascara(): void
    {
        $this->actingAs($this->conta('admin'))->post('/fornecedores', [
            'cnpj' => '11222333000181', 'razao_social' => 'Fornecedor com CEP', 'id_bairro' => 1,
            'endereco' => 'Rua A, 10', 'cep' => '39400-001',
        ])->assertSessionHasNoErrors();

        $this->assertSame('39400001', $this->admin()->table('fornecedores')->where('cnpj', '11222333000181')->value('cep'));
        $this->get('/fornecedores/11222333000181/editar')->assertOk()->assertSee('value="39400-001"', false);

        $this->put('/fornecedores/11222333000181', [
            'razao_social' => 'Fornecedor com CEP', 'id_bairro' => 1, 'endereco' => 'Rua A, 10', 'cep' => '123',
        ])->assertSessionHasErrors('cep');
    }
}
