<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ItemCardapioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permissão conferida na rota (can:cardapio.editar)
    }

    public function rules(): array
    {
        return [
            'id_tipo' => ['required', 'integer', 'exists:itens_cardapio_tipo,id_tipo'],
            'descricao' => ['required', 'string', 'max:200'],
            'id_receita' => ['nullable', 'integer', 'exists:receita,id_receita'],
            'porcoes' => ['nullable', 'required_with:id_receita', 'numeric', 'decimal:0,2', 'gt:0', 'max:100000'],
        ];
    }
}
