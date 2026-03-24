<?php

namespace App\Application\Contracts;

use App\Models\Especie;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface EspecieRepositoryInterface
{
    public function allOrderedByNombre(): Collection;

    public function paginateOrderedByNombre(int $perPage, int $page, ?string $q, bool $withTrashed = false): LengthAwarePaginator;

    public function lookup(int $limit, ?string $q): Collection;

    public function create(array $attributes): Especie;

    public function update(Especie $especie, array $attributes): Especie;

    public function find(int $id): ?Especie;

    public function delete(Especie $especie): bool;

    public function restore(Especie $especie): bool;
}
