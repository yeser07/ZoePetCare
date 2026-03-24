<?php

namespace App\Application\DTOs;

final readonly class CreateRecetaVetDTO
{
    /**
     * @param  list<array{medicamento: string, dosis?: string|null, frecuencia?: string|null, duracion?: string|null}>  $detalles
     */
    public function __construct(
        public int $idConsulta,
        public ?string $indicacionesGenerales,
        public array $detalles,
    ) {}

    /**
     * @param  array{id_consulta: int, indicaciones_generales?: string|null, detalles: array<int, array<string, mixed>>}  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            (int) $validated['id_consulta'],
            $validated['indicaciones_generales'] ?? null,
            $validated['detalles'],
        );
    }
}
