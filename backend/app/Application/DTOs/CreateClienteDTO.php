<?php

namespace App\Application\DTOs;

final readonly class CreateClienteDTO
{
    public function __construct(
        public string $nombre,
        public string $apellido,
        public ?string $telefono,
        public ?string $correo,
        public ?string $direccion,
    ) {}

    /**
     * @param  array{nombre: string, apellido: string, telefono?: string|null, correo?: string|null, direccion?: string|null}  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            $validated['nombre'],
            $validated['apellido'],
            $validated['telefono'] ?? null,
            $validated['correo'] ?? null,
            $validated['direccion'] ?? null,
        );
    }
}
