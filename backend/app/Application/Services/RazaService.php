<?php

namespace App\Application\Services;

use App\Application\Contracts\RazaRepositoryInterface;
use App\Application\Contracts\RazaServiceInterface;
use App\Application\DTOs\CreateRazaDTO;
use App\Models\Raza;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RazaService implements RazaServiceInterface
{
    public function __construct(private readonly RazaRepositoryInterface $razas) {}

    public function all(?int $idEspecie = null): Collection
    {
        return $this->razas->allOrdered($idEspecie);
    }

    public function paginate(?int $idEspecie, int $perPage, int $page, ?string $q, bool $withTrashed = false): LengthAwarePaginator
    {
        return $this->razas->paginateOrdered($idEspecie, $perPage, $page, $q, $withTrashed);
    }

    public function create(CreateRazaDTO $dto): Raza
    {
        return $this->razas->create([
            'id_especie' => $dto->idEspecie,
            'nombre_raza' => $dto->nombreRaza,
        ]);
    }

    public function update(int $id, int $idEspecie, string $nombreRaza): Raza
    {
        $raza = $this->razas->find($id);
        if (! $raza) {
            throw new NotFoundHttpException('Raza no encontrada.');
        }
        if ($raza->trashed()) {
            throw new NotFoundHttpException('No se puede editar una raza eliminada. Restaúrala primero.');
        }

        return $this->razas->update($raza, [
            'id_especie' => $idEspecie,
            'nombre_raza' => $nombreRaza,
        ]);
    }

    public function delete(int $id): void
    {
        $raza = $this->razas->find($id);
        if (! $raza) {
            throw new NotFoundHttpException('Raza no encontrada.');
        }
        if ($raza->trashed()) {
            return;
        }

        $this->razas->delete($raza);
    }

    public function restore(int $id): Raza
    {
        $raza = $this->razas->find($id);
        if (! $raza) {
            throw new NotFoundHttpException('Raza no encontrada.');
        }
        if (! $raza->trashed()) {
            return $raza;
        }

        $this->razas->restore($raza);

        return $raza->fresh(['especie']);
    }
}
