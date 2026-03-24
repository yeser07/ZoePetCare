<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\ConsultaMedicaRepositoryInterface;
use App\Models\Consulta;
use App\Support\SearchQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentConsultaMedicaRepository implements ConsultaMedicaRepositoryInterface
{
    public function allWithMascotaVeterinarioArchivos(): Collection
    {
        return Consulta::query()
            ->with(['mascota', 'veterinario', 'archivos'])
            ->orderByDesc('id_consulta')
            ->get();
    }

    public function paginateWithMascotaVeterinarioArchivos(int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        $qry = Consulta::query()
            ->with(['mascota', 'veterinario', 'archivos'])
            ->orderByDesc('id_consulta');
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where(function ($w) use ($like) {
                $w->where('motivo', 'like', $like)
                    ->orWhere('diagnostico', 'like', $like)
                    ->orWhere('tratamiento_aplicado', 'like', $like)
                    ->orWhereHas('mascota', fn ($m) => $m->where('nombre', 'like', $like))
                    ->orWhereHas('veterinario', function ($v) use ($like) {
                        $v->where('nombre', 'like', $like)
                            ->orWhere('apellido', 'like', $like);
                    });
            });
        }

        return $qry->paginate($perPage, ['*'], 'page', $page);
    }

    public function lookupWithMascotaVeterinarioArchivos(int $limit, ?string $q): Collection
    {
        $qry = Consulta::query()
            ->with(['mascota', 'veterinario', 'archivos'])
            ->orderByDesc('id_consulta');
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where(function ($w) use ($like) {
                $w->where('motivo', 'like', $like)
                    ->orWhere('diagnostico', 'like', $like)
                    ->orWhereHas('mascota', fn ($m) => $m->where('nombre', 'like', $like));
            });
        }

        return $qry->limit($limit)->get();
    }

    public function create(array $attributes): Consulta
    {
        return Consulta::query()->create($attributes);
    }

    public function recentWithMascotaVeterinario(int $limit): Collection
    {
        return Consulta::query()
            ->with(['mascota', 'veterinario'])
            ->orderByDesc('id_consulta')
            ->limit($limit)
            ->get();
    }
}
