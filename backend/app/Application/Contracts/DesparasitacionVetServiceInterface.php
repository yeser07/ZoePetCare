<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateDesparasitacionDTO;
use App\Models\Desparasitacion;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface DesparasitacionVetServiceInterface
{
    public function all(): Collection;

    public function paginate(int $perPage, int $page, ?string $q): LengthAwarePaginator;

    public function create(CreateDesparasitacionDTO $dto): Desparasitacion;
}
