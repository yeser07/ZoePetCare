<?php

namespace App\Application\Services;

use App\Application\Contracts\RecetaRepositoryInterface;
use App\Application\Contracts\RecetaVetServiceInterface;
use App\Application\DTOs\CreateRecetaVetDTO;
use App\Models\Receta;
use Illuminate\Support\Collection;

class RecetaVetService implements RecetaVetServiceInterface
{
    public function __construct(private readonly RecetaRepositoryInterface $recetas) {}

    public function all(): Collection
    {
        return $this->recetas->allWithDetallesAndConsulta();
    }

    public function create(CreateRecetaVetDTO $dto): Receta
    {
        return $this->recetas->createWithDetalles(
            $dto->idConsulta,
            $dto->indicacionesGenerales,
            $dto->detalles
        );
    }
}
