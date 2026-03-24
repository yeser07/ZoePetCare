<?php

namespace App\Application\Contracts;

use App\Models\JornadaGrooming;
use Illuminate\Support\Collection;

interface JornadaGroomingRepositoryInterface
{
    public function findByDate(string $date): ?JornadaGrooming;

    public function create(array $data): JornadaGrooming;

    public function closeJornada(int $jornadaId, int $userId): void;

    public function hasOpenJornada(string $date): bool;

    /**
     * @return Collection<int, JornadaGrooming>
     */
    public function recentWithUsers(int $limit): Collection;

    /**
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function paginatedWithUsers(int $perPage, int $page): \Illuminate\Pagination\LengthAwarePaginator;
}
