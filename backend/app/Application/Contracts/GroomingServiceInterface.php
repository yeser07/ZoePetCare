<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateGroomingDTO;
use App\Application\DTOs\OpenJornadaDTO;
use App\Models\Grooming;
use App\Models\JornadaGrooming;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface GroomingServiceInterface
{
    public function openJornada(OpenJornadaDTO $dto): JornadaGrooming;

    public function closeJornada(string $fechaOperativa, int $userId): void;

    public function createGrooming(CreateGroomingDTO $dto): Grooming;

    public function marcarGroomingCompletado(int $idGrooming): Grooming;

    /**
     * @return Collection<int, Grooming>
     */
    public function listByFecha(string $fechaYmd): Collection;

    public function paginateByFecha(string $fechaYmd, int $perPage, int $page, ?string $q): LengthAwarePaginator;

    /**
     * @return Collection<int, JornadaGrooming>
     */
    public function listJornadasRecientes(int $limit = 120): Collection;

    public function paginateJornadas(int $perPage, int $page): LengthAwarePaginator;
}
