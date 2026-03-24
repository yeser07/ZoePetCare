<?php

namespace App\Application\Services;

use App\Application\Contracts\VeterinarioRepositoryInterface;
use App\Application\Contracts\VeterinarioServiceInterface;
use App\Application\DTOs\CreateVeterinarioDTO;
use App\Application\DTOs\UpdateVeterinarioDTO;
use App\Models\Veterinario;
use Illuminate\Support\Collection;

class VeterinarioService implements VeterinarioServiceInterface
{
    public function __construct(private readonly VeterinarioRepositoryInterface $veterinarios) {}

    public function all(bool $soloActivos = false): Collection
    {
        return $this->veterinarios->allOrderedByApellido($soloActivos);
    }

    public function create(CreateVeterinarioDTO $dto): Veterinario
    {
        return $this->veterinarios->create([
            'nombre' => $dto->nombre,
            'apellido' => $dto->apellido,
            'numero_licencia' => $dto->numeroLicencia,
        ]);
    }

    public function update(int $idVeterinario, UpdateVeterinarioDTO $dto): Veterinario
    {
        if ($dto->data === []) {
            return $this->veterinarios->findOrFail($idVeterinario);
        }

        return $this->veterinarios->update($idVeterinario, $dto->data);
    }

    public function softDelete(int $idVeterinario): void
    {
        $this->veterinarios->softDelete($idVeterinario);
    }
}
