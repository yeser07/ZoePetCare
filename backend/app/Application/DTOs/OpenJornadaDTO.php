<?php

namespace App\Application\DTOs;

final readonly class OpenJornadaDTO
{
    public function __construct(
        public string $fechaOperativa,
        public int $userId,
    ) {}
}
