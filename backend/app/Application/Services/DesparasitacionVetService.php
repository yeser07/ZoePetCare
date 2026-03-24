<?php

namespace App\Application\Services;

use App\Application\Contracts\DesparasitacionRepositoryInterface;
use App\Application\Contracts\DesparasitacionVetServiceInterface;
use App\Application\DTOs\CreateDesparasitacionDTO;
use App\Models\Desparasitacion;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class DesparasitacionVetService implements DesparasitacionVetServiceInterface
{
    public function __construct(private readonly DesparasitacionRepositoryInterface $desparasitaciones) {}

    public function all(): Collection
    {
        return $this->desparasitaciones->allWithMascotaOrdered();
    }

    public function paginate(int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        return $this->desparasitaciones->paginateWithMascota($perPage, $page, $q);
    }

    public function create(CreateDesparasitacionDTO $dto): Desparasitacion
    {
        return $this->desparasitaciones->create([
            'id_mascota' => $dto->idMascota,
            'id_consulta' => $dto->idConsulta,
            'tipo' => $dto->tipo,
            'producto' => $dto->producto,
            'fecha_aplicacion' => $dto->fechaAplicacion,
            'proxima_aplicacion' => $dto->proximaAplicacion,
            'created_at' => now(),
        ])->load('mascota');
    }
}
