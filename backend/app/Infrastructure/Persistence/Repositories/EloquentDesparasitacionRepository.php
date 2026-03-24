<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\DesparasitacionRepositoryInterface;
use App\Models\Desparasitacion;
use App\Support\SearchQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentDesparasitacionRepository implements DesparasitacionRepositoryInterface
{
    public function allWithMascotaOrdered(): Collection
    {
        return Desparasitacion::query()
            ->with('mascota')
            ->orderByDesc('id_desparasitacion')
            ->get();
    }

    public function paginateWithMascota(int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        $qry = Desparasitacion::query()
            ->with('mascota')
            ->orderByDesc('id_desparasitacion');
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where(function ($w) use ($like) {
                $w->where('producto', 'like', $like)
                    ->orWhere('tipo', 'like', $like)
                    ->orWhereHas('mascota', fn ($m) => $m->where('nombre', 'like', $like));
            });
        }

        return $qry->paginate($perPage, ['*'], 'page', $page);
    }

    public function forMascotaOrdered(int $idMascota): Collection
    {
        return Desparasitacion::query()
            ->where('id_mascota', $idMascota)
            ->orderByDesc('fecha_aplicacion')
            ->orderByDesc('id_desparasitacion')
            ->get();
    }

    public function create(array $attributes): Desparasitacion
    {
        return Desparasitacion::query()->create($attributes);
    }

    public function proximasEnRango(string $desdeYmd, string $hastaYmd): Collection
    {
        return Desparasitacion::query()
            ->with('mascota')
            ->whereNotNull('proxima_aplicacion')
            ->whereBetween('proxima_aplicacion', [$desdeYmd, $hastaYmd])
            ->get();
    }
}
