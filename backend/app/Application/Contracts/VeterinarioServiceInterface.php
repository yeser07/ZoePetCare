<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateVeterinarioDTO;
use App\Application\DTOs\UpdateVeterinarioDTO;
use App\Models\Veterinario;
use Illuminate\Support\Collection;

interface VeterinarioServiceInterface
{
    public function all(bool $soloActivos = false): Collection;

    public function create(CreateVeterinarioDTO $dto): Veterinario;

    public function update(int $idVeterinario, UpdateVeterinarioDTO $dto): Veterinario;

    public function softDelete(int $idVeterinario): void;
}
