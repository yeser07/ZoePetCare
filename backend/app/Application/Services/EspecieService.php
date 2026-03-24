<?php

namespace App\Application\Services;

use App\Application\Contracts\EspecieRepositoryInterface;
use App\Application\Contracts\EspecieServiceInterface;
use App\Application\DTOs\CreateEspecieDTO;
use App\Models\Especie;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EspecieService implements EspecieServiceInterface
{
    public function __construct(private readonly EspecieRepositoryInterface $especies) {}

    public function all(): Collection
    {
        return $this->especies->allOrderedByNombre();
    }

    public function paginate(int $perPage, int $page, ?string $q, bool $withTrashed = false): LengthAwarePaginator
    {
        return $this->especies->paginateOrderedByNombre($perPage, $page, $q, $withTrashed);
    }

    public function lookup(int $limit, ?string $q): Collection
    {
        return $this->especies->lookup($limit, $q);
    }

    public function create(CreateEspecieDTO $dto): Especie
    {
        return $this->especies->create([
            'nombre_especie' => $dto->nombreEspecie,
        ]);
    }

    public function update(int $id, string $nombreEspecie): Especie
    {
        $especie = $this->especies->find($id);
        if (! $especie) {
            throw new NotFoundHttpException('Especie no encontrada.');
        }
        if ($especie->trashed()) {
            throw new NotFoundHttpException('No se puede editar una especie eliminada. Restaúrala primero.');
        }

        return $this->especies->update($especie, ['nombre_especie' => $nombreEspecie]);
    }

    public function delete(int $id): void
    {
        $especie = $this->especies->find($id);
        if (! $especie) {
            throw new NotFoundHttpException('Especie no encontrada.');
        }
        if ($especie->trashed()) {
            return;
        }
        if ($especie->razas()->exists()) {
            throw new ConflictHttpException('No se puede eliminar una especie que tiene razas asociadas.');
        }

        $this->especies->delete($especie);
    }

    public function restore(int $id): Especie
    {
        $especie = $this->especies->find($id);
        if (! $especie) {
            throw new NotFoundHttpException('Especie no encontrada.');
        }
        if (! $especie->trashed()) {
            return $especie;
        }

        $this->especies->restore($especie);

        return $especie->fresh();
    }
}
