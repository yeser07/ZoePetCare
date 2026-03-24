<?php

namespace App\Application\Contracts;

use App\Models\ReservaGrooming;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ReservaGroomingRepositoryInterface
{
    public function allWithMascotaOrdered(): Collection;

    public function paginateWithMascota(int $perPage, int $page, ?string $estado, ?string $q): LengthAwarePaginator;

    public function create(array $attributes): ReservaGrooming;

    /**
     * @param  int|null  $forMascotaId  Si se indica, debe coincidir con la mascota de la reserva (vínculo con grooming).
     */
    public function marcarCompletada(int $id, ?int $idGrooming, ?int $forMascotaId = null): ReservaGrooming;

    public function marcarCancelada(int $id): ReservaGrooming;
}
