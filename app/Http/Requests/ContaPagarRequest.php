<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContaPagarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permissão conferida na rota
    }

    public function rules(): array
    {
        return [
            'origem' => ['required', 'string', 'max:20'],
            'cnpj_fornecedor' => ['nullable', 'string', 'exists:fornecedores,cnpj'],
            'valor' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'data_vencimento' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
