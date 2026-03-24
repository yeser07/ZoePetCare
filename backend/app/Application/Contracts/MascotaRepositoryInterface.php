<?php

namespace App\Application\Contracts;

use App\Models\Mascota;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MascotaRepositoryInterface
{
    public function allWithRelations(bool $soloActivos = false): Collection;

    public function paginateWithRelations(bool $soloActivos, int $perPage, int $page, ?string $q): LengthAwarePaginator;

    /**
     * @return Collection<int, Mascota>
     */
    public function lookup(?string $q, ?int $idCliente, int $limit, bool $soloActivos): Collection;

    public function create(array $attributes): Mascota;

    public function findWithRelationsOrFail(int $idMascota): Mascota;

    public function findOrFail(int $idMascota): Mascota;

    public function update(int $idMascota, array $attributes): Mascota;

    public function softDelete(int $idMascota): void;
}
