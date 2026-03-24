<?php

namespace App\Application\DTOs;

final readonly class CreateRazaDTO
{
    public function __construct(
        public int $idEspecie,
        public string $nombreRaza,
    ) {}

    /** @param  array{id_especie: int, nombre_raza: string}  $validated */
    public static function fromValidated(array $validated): self
    {
        return new self((int) $validated['id_especie'], $validated['nombre_raza']);
    }
}
