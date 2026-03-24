<?php

namespace App\Http\Requests\Veterinario;

use App\Application\DTOs\CreateVeterinarioDTO;
use Illuminate\Foundation\Http\FormRequest;

class StoreVeterinarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'numero_licencia' => ['nullable', 'string', 'max:50', 'unique:veterinarios,numero_licencia'],
        ];
    }

    public function toDto(): CreateVeterinarioDTO
    {
        return CreateVeterinarioDTO::fromValidated($this->validated());
    }
}
