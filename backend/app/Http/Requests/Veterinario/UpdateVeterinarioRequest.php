<?php

namespace App\Http\Requests\Veterinario;

use App\Application\DTOs\UpdateVeterinarioDTO;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVeterinarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = (int) $this->route('id');

        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:100'],
            'apellido' => ['sometimes', 'required', 'string', 'max:100'],
            'numero_licencia' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                Rule::unique('veterinarios', 'numero_licencia')->ignore($id, 'id_veterinario'),
            ],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): UpdateVeterinarioDTO
    {
        return UpdateVeterinarioDTO::fromValidated($this->validated());
    }
}
