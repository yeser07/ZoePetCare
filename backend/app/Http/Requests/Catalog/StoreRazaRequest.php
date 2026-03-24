<?php

namespace App\Http\Requests\Catalog;

use App\Application\DTOs\CreateRazaDTO;
use Illuminate\Foundation\Http\FormRequest;

class StoreRazaRequest extends FormRequest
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

    public function toDto(): CreateRazaDTO
    {
        return CreateRazaDTO::fromValidated($this->validated());
    }
}
