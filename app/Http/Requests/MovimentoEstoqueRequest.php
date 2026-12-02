<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MovimentoEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permissão conferida na rota
    }

    public function rules(): array
    {
        return [
            'id_produto' => ['required', 'integer', 'exists:produto,id_produto'],
            'tipo_movimento' => ['required', 'in:ENTRADA,SAIDA'],
            'quantidade_mov' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:1000000'],
            'cnpj_fornecedor' => ['nullable', 'string', 'exists:fornecedores,cnpj'],
        ];
    }
}
