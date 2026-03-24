<?php

namespace App\Application\Contracts;

use App\Models\Desparasitacion;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface DesparasitacionRepositoryInterface
{
    public function allWithMascotaOrdered(): Collection;

    public function paginateWithMascota(int $perPage, int $page, ?string $q): LengthAwarePaginator;

    /** @return Collection<int, Desparasitacion> */
    public function forMascotaOrdered(int $idMascota): Collection;

    public function create(array $attributes): Desparasitacion;

    public function proximasEnRango(string $desdeYmd, string $hastaYmd): Collection;
}
