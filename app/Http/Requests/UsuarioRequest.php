<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LimpaCep;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsuarioRequest extends FormRequest
{
    use LimpaCep;

    public function authorize(): bool
    {
        return true; // permissão conferida na rota
    }

    protected function prepareForValidation(): void
    {
        $this->limparCep();
    }

    public function rules(): array
    {
        $usuario = $this->route('usuario');

        return [
            'matricula' => [
                'required', 'integer', 'min:1', 'max:4294967295',
                Rule::unique('usuario', 'matricula')->ignore($usuario?->id_usuario, 'id_usuario'),
            ],
            'nome_completo' => ['required', 'string', 'max:100'],
            'id_categoria' => ['required', 'integer', 'exists:categoria_usuario,id_categoria'],
            'id_bairro' => ['required', 'integer', 'exists:bairro,id_bairro'],
            'endereco' => ['required', 'string', 'max:100'],
            'cep' => ['nullable', 'digits:8'],
        ];
    }
}
