<?php

namespace App\Http\Requests\Expediente;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExpedientePerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'alergias' => ['sometimes', 'nullable', 'string', 'max:65000'],
            'notas_cronicas' => ['sometimes', 'nullable', 'string', 'max:65000'],
        ];
    }
}
