<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateRecetaVetDTO;
use App\Models\Receta;
use Illuminate\Support\Collection;

interface RecetaVetServiceInterface
{
    public function all(): Collection;

    public function create(CreateRecetaVetDTO $dto): Receta;
}
