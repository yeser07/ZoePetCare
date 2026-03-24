<?php

namespace App\Application\Contracts;

use App\Models\Veterinario;
use Illuminate\Support\Collection;

interface VeterinarioRepositoryInterface
{
    public function allOrderedByApellido(bool $soloActivos = false): Collection;

    public function create(array $attributes): Veterinario;

    public function findOrFail(int $idVeterinario): Veterinario;

    public function update(int $idVeterinario, array $attributes): Veterinario;

    public function softDelete(int $idVeterinario): void;
}
