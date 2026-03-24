<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\VacunaRepositoryInterface;
use App\Models\Vacuna;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Support\SearchQuery;

class EloquentVacunaRepository implements VacunaRepositoryInterface
{
    public function allWithMascotaOrdered(): Collection
    {
        return Vacuna::query()
            ->with('mascota')
            ->orderByDesc('id_vacuna')
            ->get();
    }

    public function paginateWithMascota(int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        $qry = Vacuna::query()
            ->with('mascota')
            ->orderByDesc('id_vacuna');
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where(function ($w) use ($like) {
                $w->where('nombre_vacuna', 'like', $like)
                    ->orWhereHas('mascota', fn ($m) => $m->where('nombre', 'like', $like));
            });
        }

        return $qry->paginate($perPage, ['*'], 'page', $page);
    }

    public function forMascotaOrdered(int $idMascota): Collection
    {
        return Vacuna::query()
            ->where('id_mascota', $idMascota)
            ->orderByDesc('fecha_aplicacion')
            ->orderByDesc('id_vacuna')
            ->get();
    }

    public function create(array $attributes): Vacuna
    {
        return Vacuna::query()->create($attributes);
    }

    public function proximasEnRango(string $desdeYmd, string $hastaYmd): Collection
    {
        return Vacuna::query()
            ->with('mascota')
            ->whereNotNull('proxima_dosis')
            ->whereBetween('proxima_dosis', [$desdeYmd, $hastaYmd])
            ->get();
    }
}
