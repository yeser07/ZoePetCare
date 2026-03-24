<?php

namespace App\Application\DTOs;

final readonly class CreateEspecieDTO
{
    public function __construct(
        public string $nombreEspecie,
    ) {}

    /** @param  array{nombre_especie: string}  $validated */
    public static function fromValidated(array $validated): self
    {
        return new self($validated['nombre_especie']);
    }
}
