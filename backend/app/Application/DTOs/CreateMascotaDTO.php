<?php

namespace App\Application\DTOs;

final readonly class CreateMascotaDTO
{
    public function __construct(
        public int $idCliente,
        public int $idEspecie,
        public int $idRaza,
        public string $nombre,
        public string $sexo,
        public ?string $fechaNacimiento,
    ) {}

    /**
     * @param  array{id_cliente: int, id_especie: int, id_raza: int, nombre: string, sexo: string, fecha_nacimiento?: string|null}  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            (int) $validated['id_cliente'],
            (int) $validated['id_especie'],
            (int) $validated['id_raza'],
            $validated['nombre'],
            $validated['sexo'],
            $validated['fecha_nacimiento'] ?? null,
        );
    }
}
