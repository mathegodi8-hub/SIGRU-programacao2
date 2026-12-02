<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LimpaCep;
use Illuminate\Foundation\Http\FormRequest;

class FornecedorRequest extends FormRequest
{
    use LimpaCep;

    public function authorize(): bool
    {
        return true; // permissão conferida na rota
    }

    protected function prepareForValidation(): void
    {
        $this->limparCep();

        if (is_string($this->input('cnpj'))) {
            $this->merge(['cnpj' => preg_replace('/[.\-\s\/]/', '', $this->input('cnpj'))]);
        }
    }

    public function rules(): array
    {
        return [
            'cnpj' => $this->route('fornecedor') === null
                ? ['required', 'digits:14', 'unique:fornecedores,cnpj']
                : ['exclude'],
            'razao_social' => ['required', 'string', 'max:100'],
            'telefone' => ['nullable', 'string', 'max:15'],
            'id_bairro' => ['required', 'integer', 'exists:bairro,id_bairro'],
            'endereco' => ['required', 'string', 'max:100'],
            'cep' => ['nullable', 'digits:8'],
        ];
    }
}
