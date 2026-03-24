<?php

namespace App\Http\Requests\Grooming;

use App\Models\ReservaGrooming;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateGroomingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_mascota' => ['required', 'integer', 'min:1'],
            'fecha_servicio' => ['required', 'date'],
            'tipo_servicio' => ['required', 'string', 'max:100'],
            'notas_estetica' => ['nullable', 'string', 'max:2000'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'id_reserva' => [
                'nullable',
                'integer',
                Rule::exists('reserva_grooming', 'id_reserva')->where('estado', 'Programada'),
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $idReserva = $this->input('id_reserva');
            if ($idReserva === null || $idReserva === '') {
                return;
            }
            $reserva = ReservaGrooming::query()->find((int) $idReserva);
            if ($reserva === null) {
                return;
            }
            if ((int) $reserva->id_mascota !== (int) $this->input('id_mascota')) {
                $validator->errors()->add('id_reserva', 'La reserva no corresponde a la mascota del servicio.');
            }
        });
    }
}
