<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateRazaDTO;
use App\Models\Raza;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface RazaServiceInterface
{
    public function all(?int $idEspecie = null): Collection;

    public function paginate(?int $idEspecie, int $perPage, int $page, ?string $q, bool $withTrashed = false): LengthAwarePaginator;

    public function create(CreateRazaDTO $dto): Raza;

    public function update(int $id, int $idEspecie, string $nombreRaza): Raza;

    public function delete(int $id): void;

    public function restore(int $id): Raza;
}
