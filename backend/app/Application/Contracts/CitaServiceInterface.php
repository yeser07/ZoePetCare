<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateCitaDTO;
use Illuminate\Support\Collection;

interface CitaServiceInterface
{
    public function all(): Collection;

    public function create(CreateCitaDTO $dto): array;

    /**
     * Pasa la cita a Cancelada solo si estaba Programada.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function cancel(int $id): array;
}
