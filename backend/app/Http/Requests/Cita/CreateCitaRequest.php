<?php

namespace App\Http\Requests\Cita;

use Illuminate\Foundation\Http\FormRequest;

class CreateCitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_mascota' => ['required', 'integer', 'exists:mascotas,id_mascota'],
            'id_veterinario' => ['nullable', 'integer', 'exists:veterinarios,id_veterinario'],
            'fecha_hora' => ['required', 'date'],
            'motivo' => ['required', 'string', 'max:255'],
        ];
    }
}
