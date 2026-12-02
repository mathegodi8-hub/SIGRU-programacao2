<?php

namespace App\Http\Requests\Concerns;

trait LimpaCep
{
    /** Aceita o CEP com ou sem máscara; no banco ficam só os dígitos. */
    protected function limparCep(): void
    {
        if (is_string($this->input('cep'))) {
            $this->merge(['cep' => preg_replace('/[.\-\s]/', '', $this->input('cep'))]);
        }
    }
}
