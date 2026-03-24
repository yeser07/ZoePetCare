<?php

namespace App\Http\Requests\Consulta;

use App\Application\DTOs\CreateConsultaVetDTO;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConsultaVetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'id_mascota' => ['required', 'integer', 'exists:mascotas,id_mascota'],
            'id_veterinario' => ['required', 'integer', 'exists:veterinarios,id_veterinario'],
            'peso_kg' => ['nullable', 'numeric'],
            'temperatura_c' => ['nullable', 'numeric'],
            'motivo' => ['required', 'string'],
            'diagnostico' => ['required', 'string'],
            'tratamiento_aplicado' => ['nullable', 'string'],
            'id_cita' => [
                'nullable',
                'integer',
                Rule::exists('citas', 'id_cita')->where(function ($query) {
                    $idMascota = (int) $this->input('id_mascota');
                    $query->where('id_mascota', $idMascota)->where('estado', 'Programada');
                }),
            ],
            'requiere_vacuna' => ['sometimes', 'boolean'],
            'vacuna' => ['nullable', 'array'],
            'vacuna.nombre_vacuna' => ['required_with:vacuna', 'string', 'max:100'],
            'vacuna.proxima_dosis' => ['nullable', 'date'],
            'requiere_desparasitacion' => ['sometimes', 'boolean'],
            'desparasitacion' => ['nullable', 'array'],
            'desparasitacion.tipo' => ['required_with:desparasitacion', 'in:Interna,Externa,Ambas'],
            'desparasitacion.producto' => ['required_with:desparasitacion', 'string', 'max:100'],
            'desparasitacion.proxima_aplicacion' => ['nullable', 'date'],
            'requiere_hospitalizacion' => ['sometimes', 'boolean'],
            'hospitalizacion' => ['nullable', 'array'],
            'hospitalizacion.cuidados_especiales' => ['nullable', 'string'],
        ];

        // Adjuntos reales (multipart). No se aceptan rutas enviadas por el cliente.
        if ($this->hasFile('archivos')) {
            $rules['archivos'] = ['nullable'];
            $rules['archivos.*'] = ['file', 'max:20480', 'mimes:pdf,jpeg,jpg,png,gif,webp'];
        }

        return $rules;
    }

    public function toDto(): CreateConsultaVetDTO
    {
        return CreateConsultaVetDTO::fromRequest($this, $this->validated());
    }
}
