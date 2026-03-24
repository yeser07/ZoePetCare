<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateMascotaDTO;
use App\Application\DTOs\UpdateMascotaDTO;
use App\Models\Mascota;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MascotaServiceInterface
{
    public function all(bool $soloActivos = false): Collection;

    public function paginate(bool $soloActivos, int $perPage, int $page, ?string $q): LengthAwarePaginator;

    /**
     * @return Collection<int, Mascota>
     */
    public function lookup(?string $q, ?int $idCliente, int $limit, bool $soloActivos): Collection;

    public function create(CreateMascotaDTO $dto): Mascota;

    public function update(int $idMascota, UpdateMascotaDTO $dto): Mascota;

    public function softDelete(int $idMascota): void;
}
