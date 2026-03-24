<?php

namespace App\Application\DTOs;

final readonly class CreateReservaGroomingDTO
{
    public function __construct(
        public int $idMascota,
        public string $fechaHora,
        public ?string $motivo,
    ) {}

    /** @param  array{id_mascota: int, fecha_hora: string, motivo?: string|null}  $v */
    public static function fromValidated(array $v): self
    {
        return new self(
            (int) $v['id_mascota'],
            $v['fecha_hora'],
            $v['motivo'] ?? null,
        );
    }
}
