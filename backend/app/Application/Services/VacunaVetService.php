<?php

namespace App\Application\Services;

use App\Application\Contracts\VacunaRepositoryInterface;
use App\Application\Contracts\VacunaVetServiceInterface;
use App\Application\DTOs\CreateVacunaDTO;
use App\Models\Vacuna;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class VacunaVetService implements VacunaVetServiceInterface
{
    public function __construct(private readonly VacunaRepositoryInterface $vacunas) {}

    public function all(): Collection
    {
        return $this->vacunas->allWithMascotaOrdered();
    }

    public function paginate(int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        return $this->vacunas->paginateWithMascota($perPage, $page, $q);
    }

    public function create(CreateVacunaDTO $dto): Vacuna
    {
        return $this->vacunas->create([
            'id_mascota' => $dto->idMascota,
            'id_consulta' => $dto->idConsulta,
            'nombre_vacuna' => $dto->nombreVacuna,
            'fecha_aplicacion' => $dto->fechaAplicacion,
            'proxima_dosis' => $dto->proximaDosis,
            'created_at' => now(),
        ])->load('mascota');
    }
}
