<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\EspecieRepositoryInterface;
use App\Models\Especie;
use App\Support\SearchQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentEspecieRepository implements EspecieRepositoryInterface
{
    public function allOrderedByNombre(): Collection
    {
        return Especie::query()->orderBy('nombre_especie')->get();
    }

    public function paginateOrderedByNombre(int $perPage, int $page, ?string $q, bool $withTrashed = false): LengthAwarePaginator
    {
        $qry = Especie::query();
        if ($withTrashed) {
            $qry->withTrashed();
        }
        $qry->orderBy('nombre_especie');
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where('nombre_especie', 'like', $like);
        }

        return $qry->paginate($perPage, ['*'], 'page', $page);
    }

    public function lookup(int $limit, ?string $q): Collection
    {
        $qry = Especie::query()->orderBy('nombre_especie')->limit(min($limit, 100));
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where('nombre_especie', 'like', $like);
        }

        return $qry->get();
    }

    public function create(array $attributes): Especie
    {
        return Especie::query()->create($attributes);
    }

    public function update(Especie $especie, array $attributes): Especie
    {
        $especie->update($attributes);

        return $especie->fresh();
    }

    public function find(int $id): ?Especie
    {
        return Especie::withTrashed()->find($id);
    }

    public function delete(Especie $especie): bool
    {
        return (bool) $especie->delete();
    }

    public function restore(Especie $especie): bool
    {
        return (bool) $especie->restore();
    }
}
