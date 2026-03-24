<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateVacunaDTO;
use App\Models\Vacuna;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface VacunaVetServiceInterface
{
    public function all(): Collection;

    public function paginate(int $perPage, int $page, ?string $q): LengthAwarePaginator;

    public function create(CreateVacunaDTO $dto): Vacuna;
}
