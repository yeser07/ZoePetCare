<?php

namespace App\Http\Requests\Desparasitacion;

use App\Application\DTOs\CreateDesparasitacionDTO;
use Illuminate\Foundation\Http\FormRequest;

class StoreDesparasitacionVetRequest extends FormRequest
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
            'tipo' => ['required', 'in:Interna,Externa,Ambas'],
            'producto' => ['required', 'string', 'max:100'],
            'fecha_aplicacion' => ['required', 'date'],
            'proxima_aplicacion' => ['nullable', 'date'],
        ];
    }

    public function toDto(): CreateDesparasitacionDTO
    {
        return CreateDesparasitacionDTO::fromValidated($this->validated());
    }
}
