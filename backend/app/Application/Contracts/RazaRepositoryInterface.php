<?php

namespace App\Application\Contracts;

use App\Models\Raza;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface RazaRepositoryInterface
{
    public function allOrdered(?int $idEspecie = null): Collection;

    public function paginateOrdered(?int $idEspecie, int $perPage, int $page, ?string $q, bool $withTrashed = false): LengthAwarePaginator;

    public function create(array $attributes): Raza;

    public function update(Raza $raza, array $attributes): Raza;

    public function find(int $id): ?Raza;

    public function delete(Raza $raza): bool;

    public function restore(Raza $raza): bool;
}
