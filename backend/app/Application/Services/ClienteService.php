<?php

namespace App\Application\Services;

use App\Application\Contracts\ClienteRepositoryInterface;
use App\Application\Contracts\ClienteServiceInterface;
use App\Application\DTOs\CreateClienteDTO;
use App\Application\DTOs\UpdateClienteDTO;
use App\Models\Cliente;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ClienteService implements ClienteServiceInterface
{
    public function __construct(private readonly ClienteRepositoryInterface $clientes) {}

    public function all(bool $soloActivos = false): Collection
    {
        return $this->clientes->allOrdered($soloActivos);
    }

    public function paginate(bool $soloActivos, int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        return $this->clientes->paginateOrdered($soloActivos, $perPage, $page, $q);
    }

    public function lookup(?string $q, int $limit, bool $soloActivos): Collection
    {
        return $this->clientes->lookup($q, $limit, $soloActivos);
    }

    public function create(CreateClienteDTO $dto): Cliente
    {
        return $this->clientes->create([
            'nombre' => $dto->nombre,
            'apellido' => $dto->apellido,
            'telefono' => $dto->telefono,
            'correo' => $dto->correo,
            'direccion' => $dto->direccion,
        ]);
    }

    public function update(int $idCliente, UpdateClienteDTO $dto): Cliente
    {
        if ($dto->data === []) {
            return $this->clientes->findOrFail($idCliente);
        }

        return $this->clientes->update($idCliente, $dto->data);
    }

    public function softDelete(int $idCliente): void
    {
        $this->clientes->softDelete($idCliente);
    }
}
