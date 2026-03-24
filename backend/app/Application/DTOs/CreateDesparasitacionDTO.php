<?php

namespace App\Application\DTOs;

final readonly class CreateDesparasitacionDTO
{
    public function __construct(
        public int $idMascota,
        public ?int $idConsulta,
        public string $tipo,
        public string $producto,
        public string $fechaAplicacion,
        public ?string $proximaAplicacion,
    ) {}

    /**
     * @param  array{id_mascota: int, id_consulta?: int|null, tipo: string, producto: string, fecha_aplicacion: string, proxima_aplicacion?: string|null}  $v
     */
    public static function fromValidated(array $v): self
    {
        return new self(
            (int) $v['id_mascota'],
            isset($v['id_consulta']) ? (int) $v['id_consulta'] : null,
            $v['tipo'],
            $v['producto'],
            $v['fecha_aplicacion'],
            $v['proxima_aplicacion'] ?? null,
        );
    }
}
