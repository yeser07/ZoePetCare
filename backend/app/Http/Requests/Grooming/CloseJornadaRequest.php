<?php

namespace App\Http\Requests\Grooming;

use Illuminate\Foundation\Http\FormRequest;

class CloseJornadaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha_operativa' => ['required', 'date'],
        ];
    }
}
