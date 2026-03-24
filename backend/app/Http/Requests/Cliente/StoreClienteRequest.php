<?php

namespace App\Http\Requests\Cliente;

use App\Application\DTOs\CreateClienteDTO;
use Illuminate\Foundation\Http\FormRequest;

class StoreClienteRequest extends FormRequest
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
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'string', 'max:150'],
            'direccion' => ['nullable', 'string'],
        ];
    }

    public function toDto(): CreateClienteDTO
    {
        return CreateClienteDTO::fromValidated($this->validated());
    }
}
