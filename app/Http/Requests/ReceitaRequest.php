<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permissão conferida na rota
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:50'],
            'rendimento' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100000'],
            'preparo' => ['required', 'string', 'max:2000'],
        ];
    }
}
