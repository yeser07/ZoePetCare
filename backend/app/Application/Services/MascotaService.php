<?php

namespace App\Application\Services;

use App\Application\Contracts\MascotaRepositoryInterface;
use App\Application\Contracts\MascotaServiceInterface;
use App\Application\DTOs\CreateMascotaDTO;
use App\Application\DTOs\UpdateMascotaDTO;
use App\Models\Mascota;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class MascotaService implements MascotaServiceInterface
{
    public function __construct(private readonly MascotaRepositoryInterface $mascotas) {}

    public function all(bool $soloActivos = false): Collection
    {
        return $this->mascotas->allWithRelations($soloActivos);
    }

    public function paginate(bool $soloActivos, int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        return $this->mascotas->paginateWithRelations($soloActivos, $perPage, $page, $q);
    }

    public function lookup(?string $q, ?int $idCliente, int $limit, bool $soloActivos): Collection
    {
        return $this->mascotas->lookup($q, $idCliente, $limit, $soloActivos);
    }

    public function create(CreateMascotaDTO $dto): Mascota
    {
        $m = $this->mascotas->create([
            'id_cliente' => $dto->idCliente,
            'id_especie' => $dto->idEspecie,
            'id_raza' => $dto->idRaza,
            'nombre' => $dto->nombre,
            'sexo' => $dto->sexo,
            'fecha_nacimiento' => $dto->fechaNacimiento,
        ]);

        return $m->load(['cliente', 'especie', 'raza']);
    }

    public function update(int $idMascota, UpdateMascotaDTO $dto): Mascota
    {
        if ($dto->data === []) {
            return $this->mascotas->findWithRelationsOrFail($idMascota);
        }

        return $this->mascotas->update($idMascota, $dto->data);
    }

    public function softDelete(int $idMascota): void
    {
        $this->mascotas->softDelete($idMascota);
    }
}
