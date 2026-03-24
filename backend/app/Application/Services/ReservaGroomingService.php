<?php

namespace App\Application\Services;

use App\Application\Contracts\ReservaGroomingRepositoryInterface;
use App\Application\Contracts\ReservaGroomingServiceInterface;
use App\Application\DTOs\CompletarReservaGroomingDTO;
use App\Application\DTOs\CreateReservaGroomingDTO;
use App\Models\ReservaGrooming;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ReservaGroomingService implements ReservaGroomingServiceInterface
{
    public function __construct(private readonly ReservaGroomingRepositoryInterface $reservas) {}

    public function all(): Collection
    {
        return $this->reservas->allWithMascotaOrdered();
    }

    public function paginate(int $perPage, int $page, ?string $estado, ?string $q): LengthAwarePaginator
    {
        return $this->reservas->paginateWithMascota($perPage, $page, $estado, $q);
    }

    public function create(CreateReservaGroomingDTO $dto): ReservaGrooming
    {
        return $this->reservas->create([
            'id_mascota' => $dto->idMascota,
            'fecha_hora' => $dto->fechaHora,
            'motivo' => $dto->motivo,
            'estado' => 'Programada',
            'created_at' => now(),
        ])->load('mascota');
    }

    public function marcarCompletada(int $id, CompletarReservaGroomingDTO $dto): ReservaGrooming
    {
        return $this->reservas->marcarCompletada($id, $dto->idGrooming, null);
    }

    public function cancelar(int $id): ReservaGrooming
    {
        return $this->reservas->marcarCancelada($id);
    }
}
