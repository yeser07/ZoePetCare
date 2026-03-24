<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\MascotaRepositoryInterface;
use App\Models\Mascota;
use App\Support\SearchQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentMascotaRepository implements MascotaRepositoryInterface
{
    public function allWithRelations(bool $soloActivos = false): Collection
    {
        $q = Mascota::query()
            ->with(['cliente', 'especie', 'raza'])
            ->orderByDesc('id_mascota');
        if ($soloActivos) {
            $q->where('activo', true);
        }

        return $q->get();
    }

    public function paginateWithRelations(bool $soloActivos, int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        $qry = Mascota::query()
            ->with(['cliente', 'especie', 'raza'])
            ->orderByDesc('id_mascota');
        if ($soloActivos) {
            $qry->where('activo', true);
        }
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where(function ($w) use ($like) {
                $w->where('nombre', 'like', $like)
                    ->orWhereHas('cliente', function ($c) use ($like) {
                        $c->where('nombre', 'like', $like)
                            ->orWhere('apellido', 'like', $like);
                    });
            });
        }

        return $qry->paginate($perPage, ['*'], 'page', $page);
    }

    public function lookup(?string $q, ?int $idCliente, int $limit, bool $soloActivos): Collection
    {
        $qry = Mascota::query()
            ->with(['cliente', 'especie', 'raza'])
            ->orderByDesc('id_mascota');
        if ($soloActivos) {
            $qry->where('activo', true);
        }
        if ($idCliente !== null) {
            $qry->where('id_cliente', $idCliente);
        }
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where(function ($w) use ($like) {
                $w->where('nombre', 'like', $like)
                    ->orWhereHas('cliente', function ($c) use ($like) {
                        $c->where('nombre', 'like', $like)
                            ->orWhere('apellido', 'like', $like);
                    });
            });
        }

        return $qry->limit($limit)->get();
    }

    public function create(array $attributes): Mascota
    {
        return Mascota::query()->create(array_merge($attributes, [
            'activo' => $attributes['activo'] ?? true,
        ]));
    }

    public function findWithRelationsOrFail(int $idMascota): Mascota
    {
        return Mascota::query()
            ->with(['cliente', 'especie', 'raza'])
            ->findOrFail($idMascota);
    }

    public function findOrFail(int $idMascota): Mascota
    {
        return Mascota::query()->findOrFail($idMascota);
    }

    public function update(int $idMascota, array $attributes): Mascota
    {
        $m = $this->findOrFail($idMascota);
        $m->update($attributes);

        return $m->fresh()->load(['cliente', 'especie', 'raza']);
    }

    public function softDelete(int $idMascota): void
    {
        $this->findOrFail($idMascota)->delete();
    }
}
