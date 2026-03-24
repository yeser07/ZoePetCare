<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateClienteDTO;
use App\Application\DTOs\UpdateClienteDTO;
use App\Models\Cliente;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ClienteServiceInterface
{
    public function all(bool $soloActivos = false): Collection;

    public function paginate(bool $soloActivos, int $perPage, int $page, ?string $q): LengthAwarePaginator;

    /**
     * @return Collection<int, Cliente>
     */
    public function lookup(?string $q, int $limit, bool $soloActivos): Collection;

    public function create(CreateClienteDTO $dto): Cliente;

    public function update(int $idCliente, UpdateClienteDTO $dto): Cliente;

    public function softDelete(int $idCliente): void;
}
