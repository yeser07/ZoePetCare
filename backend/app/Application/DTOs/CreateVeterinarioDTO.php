<?php

namespace App\Application\DTOs;

final readonly class CreateVeterinarioDTO
{
    public function __construct(
        public string $nombre,
        public string $apellido,
        public ?string $numeroLicencia,
    ) {}

    /**
     * @param  array{nombre: string, apellido: string, numero_licencia?: string|null}  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            $validated['nombre'],
            $validated['apellido'],
            $validated['numero_licencia'] ?? null,
        );
    }
}
