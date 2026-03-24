<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CompletarReservaGroomingDTO;
use App\Application\DTOs\CreateReservaGroomingDTO;
use App\Models\ReservaGrooming;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ReservaGroomingServiceInterface
{
    public function all(): Collection;

    public function paginate(int $perPage, int $page, ?string $estado, ?string $q): LengthAwarePaginator;

    public function create(CreateReservaGroomingDTO $dto): ReservaGrooming;

    public function marcarCompletada(int $id, CompletarReservaGroomingDTO $dto): ReservaGrooming;

    public function cancelar(int $id): ReservaGrooming;
}
