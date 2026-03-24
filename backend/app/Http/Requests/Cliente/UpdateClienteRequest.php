<?php

namespace App\Http\Requests\Cliente;

use App\Application\DTOs\UpdateClienteDTO;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:100'],
            'apellido' => ['sometimes', 'required', 'string', 'max:100'],
            'telefono' => ['sometimes', 'nullable', 'string', 'max:20'],
            'correo' => ['sometimes', 'nullable', 'string', 'max:150'],
            'direccion' => ['sometimes', 'nullable', 'string'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): UpdateClienteDTO
    {
        return UpdateClienteDTO::fromValidated($this->validated());
    }
}
