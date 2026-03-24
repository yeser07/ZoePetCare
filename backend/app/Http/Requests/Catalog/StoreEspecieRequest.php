<?php

namespace App\Http\Requests\Catalog;

use App\Application\DTOs\CreateEspecieDTO;
use Illuminate\Foundation\Http\FormRequest;

class StoreEspecieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre_especie' => ['required', 'string', 'max:50'],
        ];
    }

    public function toDto(): CreateEspecieDTO
    {
        return CreateEspecieDTO::fromValidated($this->validated());
    }
}
