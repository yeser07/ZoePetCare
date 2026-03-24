<?php

namespace App\Application\Contracts;

use App\Models\Grooming;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface GroomingRepositoryInterface
{
    public function nextTurnNumber(int $jornadaId): int;

    public function create(array $data): Grooming;

    public function hasInProgressByJornada(int $jornadaId): bool;

    /**
     * @param  bool  $soloPendientes  Si es true, excluye Completada y Cancelada (p. ej. dashboard).
     */
    public function listForDateWithMascota(string $fechaYmd, bool $soloPendientes = false): Collection;

    /**
     * @param  bool  $soloPendientes  Si es true, excluye Completada y Cancelada.
     */
    public function listBetweenDatesWithMascota(string $desdeYmd, string $hastaYmd, bool $soloPendientes = false): Collection;

    public function paginateForDateWithMascota(string $fechaYmd, int $perPage, int $page, ?string $q): LengthAwarePaginator;

    /** Solo desde estado «En Proceso». */
    public function marcarServicioCompletado(int $idGrooming): Grooming;
}
