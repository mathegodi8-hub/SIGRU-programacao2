<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProdutoRequest extends FormRequest
{
    public const UNIDADES = ['KG', 'LT', 'UN', 'CX', 'PT'];

    public function authorize(): bool
    {
        return true; // permissão conferida na rota
    }

    public function rules(): array
    {
        return [
            'nome_produto' => ['required', 'string', 'max:100'],
            'unidade_medida' => ['required', Rule::in(self::UNIDADES)],
            'id_tipo_produto' => ['required', 'integer', 'exists:tipo_produto,id_tipo'],
            'estoque_minimo' => ['required', 'numeric', 'decimal:0,3', 'min:0', 'max:1000000'],
            'quantidade_inicial' => ['nullable', 'numeric', 'decimal:0,3', 'min:0', 'max:1000000'],
        ];
    }
}
