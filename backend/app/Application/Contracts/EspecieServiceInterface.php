<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateEspecieDTO;
use App\Models\Especie;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface EspecieServiceInterface
{
    public function all(): Collection;

    public function paginate(int $perPage, int $page, ?string $q, bool $withTrashed = false): LengthAwarePaginator;

    /** Para combos: especies activas con búsqueda, máx. 100. */
    public function lookup(int $limit, ?string $q): Collection;

    public function create(CreateEspecieDTO $dto): Especie;

    public function update(int $id, string $nombreEspecie): Especie;

    public function delete(int $id): void;

    public function restore(int $id): Especie;
}
