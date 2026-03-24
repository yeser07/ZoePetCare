<?php

namespace App\Http\Requests\ReservaGrooming;

use App\Application\DTOs\CreateReservaGroomingDTO;
use App\Domain\Enums\RoleEnum;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservaGroomingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $fechaHora = ['required', 'date'];
        if ((int) $this->user()?->id_rol === RoleEnum::GROOMING->value) {
            $fechaHora[] = 'after:now';
        }

        return [
            'id_mascota' => ['required', 'integer', 'exists:mascotas,id_mascota'],
            'fecha_hora' => $fechaHora,
            'motivo' => ['nullable', 'string'],
        ];
    }

    public function toDto(): CreateReservaGroomingDTO
    {
        return CreateReservaGroomingDTO::fromValidated($this->validated());
    }
}
