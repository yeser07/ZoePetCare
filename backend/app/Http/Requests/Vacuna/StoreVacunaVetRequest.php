<?php

namespace App\Http\Requests\Vacuna;

use App\Application\DTOs\CreateVacunaDTO;
use Illuminate\Foundation\Http\FormRequest;

class StoreVacunaVetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_mascota' => ['required', 'integer', 'exists:mascotas,id_mascota'],
            'id_consulta' => ['nullable', 'integer', 'exists:consultas,id_consulta'],
            'nombre_vacuna' => ['required', 'string', 'max:100'],
            'fecha_aplicacion' => ['required', 'date'],
            'proxima_dosis' => ['nullable', 'date'],
        ];
    }

    public function toDto(): CreateVacunaDTO
    {
        return CreateVacunaDTO::fromValidated($this->validated());
    }
}
