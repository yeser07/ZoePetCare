<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRazaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_especie' => ['required', 'integer', 'exists:especies,id_especie'],
            'nombre_raza' => ['required', 'string', 'max:100'],
        ];
    }
}
