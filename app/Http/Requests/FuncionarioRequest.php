<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LimpaCep;
use App\Models\Funcionario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FuncionarioRequest extends FormRequest
{
    use LimpaCep;

    public function authorize(): bool
    {
        return true; // permissão conferida na rota
    }

    protected function prepareForValidation(): void
    {
        $this->limparCep();

        if (is_string($this->input('cpf'))) {
            $this->merge(['cpf' => preg_replace('/[.\-\s]/', '', $this->input('cpf'))]);
        }
    }

    public function rules(): array
    {
        $novo = $this->route('funcionario') === null;

        return [
            // O CPF é a chave do cadastro: só é informado na criação
            'cpf' => $novo ? ['required', 'digits:11', 'unique:funcionario,cpf'] : ['exclude'],
            'nome_funcionario' => ['required', 'string', 'max:100'],
            'cargo' => ['required', 'string', 'max:50'],
            'privilegios' => ['required', 'array', 'min:1'],
            'privilegios.*' => [Rule::in(array_keys(Funcionario::PRIVILEGIOS))],
            'id_bairro' => ['required', 'integer', 'exists:bairro,id_bairro'],
            'endereco' => ['required', 'string', 'max:100'],
            'cep' => ['nullable', 'digits:8'],
            'ativo' => $novo ? ['exclude'] : ['required', 'boolean'],
        ];
    }

    /** Dados prontos para gravar (privilégios separados por vírgula). */
    public function paraGravar(): array
    {
        $dados = $this->validated();
        $dados['privilegios'] = implode(',', $dados['privilegios']);

        return $dados;
    }
}
