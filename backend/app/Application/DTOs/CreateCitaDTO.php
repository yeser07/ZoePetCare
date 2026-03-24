<?php

namespace App\Application\DTOs;

final readonly class CreateCitaDTO
{
    public function __construct(
        public int $idMascota,
        public ?int $idVeterinario,
        public string $fechaHora,
        public string $motivo,
    ) {}
}
