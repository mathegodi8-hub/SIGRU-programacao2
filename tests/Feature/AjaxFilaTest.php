<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Chamadas AJAX da fila do dia: respostas em JSON. */
class AjaxFilaTest extends TestCase
{
    public function test_lista_a_fila_em_json(): void
    {
        $this->actingAs($this->conta('atendente'))->getJson('/fila/dados')
            ->assertOk()
            ->assertJsonPath('contadores.espera', 4)
            ->assertJsonStructure(['contadores', 'itens' => [['id', 'nome', 'matricula', 'situacao', 'urlCancelar']]]);
    }

    public function test_inclui_e_cancela_sem_recarregar(): void
    {
        $this->actingAs($this->conta('atendente'));

        $this->postJson('/fila', ['matricula' => '202410013', 'id_fila' => 2])
            ->assertOk()->assertJsonPath('contadores.espera', 5)->assertJsonStructure(['mensagem', 'itens']);

        // Recusa do banco vira mensagem em JSON
        $this->postJson('/fila', ['matricula' => '202410013', 'id_fila' => 2])
            ->assertStatus(422)->assertJsonPath('message', 'Este usuário já está na fila.');

        $this->postJson('/fila', ['matricula' => '999', 'id_fila' => 2])
            ->assertStatus(422)->assertJsonValidationErrors('matricula');

        $item = (int) $this->admin()->table('itens_fila')->where('id_usuario', 8)->value('id_itens_fila');
        $this->deleteJson("/fila/{$item}")->assertOk()->assertJsonPath('contadores.espera', 4);
    }

    public function test_exige_permissao(): void
    {
        $this->getJson('/fila/dados')->assertUnauthorized();
        $this->actingAs($this->conta('aluno'))->getJson('/fila/dados')->assertForbidden();
    }
}
