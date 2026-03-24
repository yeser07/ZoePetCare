<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\RazaRepositoryInterface;
use App\Models\Raza;
use App\Support\SearchQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentRazaRepository implements RazaRepositoryInterface
{
    public function allOrdered(?int $idEspecie = null): Collection
    {
        $q = Raza::query()->orderBy('nombre_raza');
        if ($idEspecie !== null) {
            $q->where('id_especie', $idEspecie);
        }

        return $q->get();
    }

    public function paginateOrdered(?int $idEspecie, int $perPage, int $page, ?string $q, bool $withTrashed = false): LengthAwarePaginator
    {
        $qry = Raza::query()->with('especie');
        if ($withTrashed) {
            $qry->withTrashed();
        }
        $qry->orderBy('nombre_raza');
        if ($idEspecie !== null) {
            $qry->where('id_especie', $idEspecie);
        }
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where('nombre_raza', 'like', $like);
        }

        return $qry->paginate($perPage, ['*'], 'page', $page);
    }

    public function create(array $attributes): Raza
    {
        return Raza::query()->create($attributes);
    }

    public function update(Raza $raza, array $attributes): Raza
    {
        $raza->update($attributes);

        return $raza->fresh(['especie']);
    }

    public function find(int $id): ?Raza
    {
        return Raza::withTrashed()->with('especie')->find($id);
    }

    public function delete(Raza $raza): bool
    {
        return (bool) $raza->delete();
    }

    public function restore(Raza $raza): bool
    {
        return (bool) $raza->restore();
    }
}
