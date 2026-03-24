<?php

namespace App\Http\Requests\ReservaGrooming;

use App\Application\DTOs\CompletarReservaGroomingDTO;
use Illuminate\Foundation\Http\FormRequest;

class CompletarReservaGroomingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_grooming' => ['nullable', 'integer', 'exists:grooming,id_grooming'],
        ];
    }

    public function toDto(): CompletarReservaGroomingDTO
    {
        return CompletarReservaGroomingDTO::fromValidated($this->validated());
    }
}
