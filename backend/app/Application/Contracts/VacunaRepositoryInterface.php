<?php

namespace App\Application\Contracts;

use App\Models\Vacuna;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface VacunaRepositoryInterface
{
    public function allWithMascotaOrdered(): Collection;

    public function paginateWithMascota(int $perPage, int $page, ?string $q): LengthAwarePaginator;

    /** @return Collection<int, Vacuna> */
    public function forMascotaOrdered(int $idMascota): Collection;

    public function create(array $attributes): Vacuna;

    public function proximasEnRango(string $desdeYmd, string $hastaYmd): Collection;
}
