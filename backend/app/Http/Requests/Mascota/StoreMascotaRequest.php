<?php

namespace App\Http\Requests\Mascota;

use App\Application\DTOs\CreateMascotaDTO;
use Illuminate\Foundation\Http\FormRequest;

class StoreMascotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_cliente' => ['required', 'integer', 'exists:clientes,id_cliente'],
            'id_especie' => ['required', 'integer', 'exists:especies,id_especie'],
            'id_raza' => ['required', 'integer', 'exists:razas,id_raza'],
            'nombre' => ['required', 'string', 'max:100'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'sexo' => ['required', 'in:M,F'],
        ];
    }

    public function toDto(): CreateMascotaDTO
    {
        return CreateMascotaDTO::fromValidated($this->validated());
    }
}
