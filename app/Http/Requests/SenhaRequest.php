<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SenhaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'senha_atual' => ['required', 'string', 'current_password'],
            // 72 é o limite do bcrypt
            'senha' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:senha_atual'],
        ];
    }
}
