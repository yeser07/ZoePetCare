<?php

namespace App\Application\DTOs;

final readonly class CreateVacunaDTO
{
    public function __construct(
        public int $idMascota,
        public ?int $idConsulta,
        public string $nombreVacuna,
        public string $fechaAplicacion,
        public ?string $proximaDosis,
    ) {}

    /**
     * @param  array{id_mascota: int, id_consulta?: int|null, nombre_vacuna: string, fecha_aplicacion: string, proxima_dosis?: string|null}  $v
     */
    public static function fromValidated(array $v): self
    {
        return new self(
            (int) $v['id_mascota'],
            isset($v['id_consulta']) ? (int) $v['id_consulta'] : null,
            $v['nombre_vacuna'],
            $v['fecha_aplicacion'],
            $v['proxima_dosis'] ?? null,
        );
    }
}
