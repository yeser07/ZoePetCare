<?php

namespace App\Http\Requests\Receta;

use App\Application\DTOs\CreateRecetaVetDTO;
use Illuminate\Foundation\Http\FormRequest;

class StoreRecetaVetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_consulta' => ['required', 'integer', 'exists:consultas,id_consulta'],
            'indicaciones_generales' => ['nullable', 'string'],
            'detalles' => ['required', 'array', 'min:1'],
            'detalles.*.medicamento' => ['required', 'string', 'max:150'],
            'detalles.*.dosis' => ['nullable', 'string', 'max:50'],
            'detalles.*.frecuencia' => ['nullable', 'string', 'max:100'],
            'detalles.*.duracion' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function toDto(): CreateRecetaVetDTO
    {
        return CreateRecetaVetDTO::fromValidated($this->validated());
    }
}
