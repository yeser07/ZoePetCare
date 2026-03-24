<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\ClienteRepositoryInterface;
use App\Models\Cliente;
use App\Support\SearchQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentClienteRepository implements ClienteRepositoryInterface
{
    public function allOrdered(bool $soloActivos = false): Collection
    {
        $q = Cliente::query()->orderByDesc('id_cliente');
        if ($soloActivos) {
            $q->where('activo', true);
        }

        return $q->get();
    }

    public function paginateOrdered(bool $soloActivos, int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        $qry = Cliente::query()->orderByDesc('id_cliente');
        if ($soloActivos) {
            $qry->where('activo', true);
        }
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where(function ($w) use ($like) {
                $w->where('nombre', 'like', $like)
                    ->orWhere('apellido', 'like', $like)
                    ->orWhere('telefono', 'like', $like)
                    ->orWhere('correo', 'like', $like);
            });
        }

        return $qry->paginate($perPage, ['*'], 'page', $page);
    }

    public function lookup(?string $q, int $limit, bool $soloActivos): Collection
    {
        $qry = Cliente::query()->orderByDesc('id_cliente');
        if ($soloActivos) {
            $qry->where('activo', true);
        }
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where(function ($w) use ($like) {
                $w->where('nombre', 'like', $like)
                    ->orWhere('apellido', 'like', $like)
                    ->orWhere('telefono', 'like', $like)
                    ->orWhere('correo', 'like', $like);
            });
        }

        return $qry->limit($limit)->get();
    }

    public function create(array $attributes): Cliente
    {
        return Cliente::query()->create(array_merge($attributes, [
            'created_at' => now(),
            'activo' => $attributes['activo'] ?? true,
        ]));
    }

    public function findOrFail(int $idCliente): Cliente
    {
        return Cliente::query()->findOrFail($idCliente);
    }

    public function update(int $idCliente, array $attributes): Cliente
    {
        $c = $this->findOrFail($idCliente);
        $c->update($attributes);

        return $c->fresh();
    }

    public function softDelete(int $idCliente): void
    {
        $this->findOrFail($idCliente)->delete();
    }
}
