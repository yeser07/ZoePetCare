<?php

namespace App\Application\DTOs;

use Illuminate\Http\Request;

final readonly class CreateConsultaVetDTO
{
    public function __construct(
        public int $idMascota,
        public int $idVeterinario,
        public ?float $pesoKg,
        public ?float $temperaturaC,
        public string $motivo,
        public string $diagnostico,
        public ?string $tratamientoAplicado,
        public ?int $idCita,
        public bool $requiereVacuna,
        public ?string $vacunaNombre,
        public ?string $vacunaProximaDosis,
        public bool $requiereDesparasitacion,
        public ?string $desparasitacionTipo,
        public ?string $desparasitacionProducto,
        public ?string $desparasitacionProximaAplicacion,
        public bool $requiereHospitalizacion,
        public ?string $hospitalizacionCuidadosEspeciales,
    ) {}

    public static function fromRequest(Request $request, array $validated): self
    {
        return new self(
            (int) $validated['id_mascota'],
            (int) $validated['id_veterinario'],
            isset($validated['peso_kg']) ? (float) $validated['peso_kg'] : null,
            isset($validated['temperatura_c']) ? (float) $validated['temperatura_c'] : null,
            $validated['motivo'],
            $validated['diagnostico'],
            $validated['tratamiento_aplicado'] ?? null,
            isset($validated['id_cita']) ? (int) $validated['id_cita'] : null,
            $request->boolean('requiere_vacuna'),
            $request->input('vacuna.nombre_vacuna'),
            $request->input('vacuna.proxima_dosis'),
            $request->boolean('requiere_desparasitacion'),
            $request->input('desparasitacion.tipo'),
            $request->input('desparasitacion.producto'),
            $request->input('desparasitacion.proxima_aplicacion'),
            $request->boolean('requiere_hospitalizacion'),
            $request->input('hospitalizacion.cuidados_especiales'),
        );
    }
}
