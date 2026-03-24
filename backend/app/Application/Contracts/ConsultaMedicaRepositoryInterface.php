<?php

namespace App\Application\Contracts;

use App\Models\Consulta;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ConsultaMedicaRepositoryInterface
{
    public function allWithMascotaVeterinarioArchivos(): Collection;

    public function paginateWithMascotaVeterinarioArchivos(int $perPage, int $page, ?string $q): LengthAwarePaginator;

    /**
     * @return Collection<int, Consulta>
     */
    public function lookupWithMascotaVeterinarioArchivos(int $limit, ?string $q): Collection;

    public function create(array $attributes): Consulta;

    public function recentWithMascotaVeterinario(int $limit): Collection;
}
