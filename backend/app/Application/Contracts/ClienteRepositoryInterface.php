<?php

namespace App\Application\Contracts;

use App\Models\Cliente;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ClienteRepositoryInterface
{
    public function allOrdered(bool $soloActivos = false): Collection;

    public function paginateOrdered(bool $soloActivos, int $perPage, int $page, ?string $q): LengthAwarePaginator;

    /**
     * @return Collection<int, Cliente>
     */
    public function lookup(?string $q, int $limit, bool $soloActivos): Collection;

    public function create(array $attributes): Cliente;

    public function findOrFail(int $idCliente): Cliente;

    public function update(int $idCliente, array $attributes): Cliente;

    public function softDelete(int $idCliente): void;
}
