<?php

namespace App\Http\Requests\Mascota;

use App\Application\DTOs\UpdateMascotaDTO;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMascotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_cliente' => ['sometimes', 'integer', 'exists:clientes,id_cliente'],
            'id_especie' => ['sometimes', 'integer', 'exists:especies,id_especie'],
            'id_raza' => ['sometimes', 'integer', 'exists:razas,id_raza'],
            'nombre' => ['sometimes', 'required', 'string', 'max:100'],
            'fecha_nacimiento' => ['sometimes', 'nullable', 'date'],
            'sexo' => ['sometimes', 'required', 'in:M,F'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): UpdateMascotaDTO
    {
        return UpdateMascotaDTO::fromValidated($this->validated());
    }
}
