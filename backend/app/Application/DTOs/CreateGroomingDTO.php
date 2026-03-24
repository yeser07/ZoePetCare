<?php

namespace App\Application\DTOs;

final readonly class CreateGroomingDTO
{
    public function __construct(
        public int $idMascota,
        public string $fechaServicio,
        public string $tipoServicio,
        public ?string $observaciones,
        public ?int $idReserva = null,
    ) {}
}
