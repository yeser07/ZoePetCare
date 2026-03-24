<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\ReservaGroomingRepositoryInterface;
use App\Models\ReservaGrooming;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Support\SearchQuery;

class EloquentReservaGroomingRepository implements ReservaGroomingRepositoryInterface
{
    public function allWithMascotaOrdered(): Collection
    {
        return ReservaGrooming::query()
            ->with('mascota')
            ->orderByDesc('fecha_hora')
            ->get();
    }

    public function paginateWithMascota(int $perPage, int $page, ?string $estado, ?string $q): LengthAwarePaginator
    {
        $qry = ReservaGrooming::query()
            ->with('mascota')
            ->orderByDesc('fecha_hora');
        if ($estado !== null && $estado !== '') {
            $qry->where('estado', $estado);
        }
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where(function ($w) use ($like) {
                $w->where('motivo', 'like', $like)
                    ->orWhereHas('mascota', fn ($m) => $m->where('nombre', 'like', $like));
            });
        }

        return $qry->paginate($perPage, ['*'], 'page', $page);
    }

    public function create(array $attributes): ReservaGrooming
    {
        return ReservaGrooming::query()->create($attributes);
    }

    public function marcarCompletada(int $id, ?int $idGrooming, ?int $forMascotaId = null): ReservaGrooming
    {
        $r = ReservaGrooming::query()->findOrFail($id);
        if ($r->estado !== 'Programada') {
            throw new ConflictHttpException('Solo se pueden completar reservas en estado Programada.');
        }
        if ($forMascotaId !== null && (int) $r->id_mascota !== $forMascotaId) {
            throw new ConflictHttpException('La reserva no corresponde a la mascota del servicio.');
        }
        $r->estado = 'Completada';
        if ($idGrooming !== null) {
            $r->id_grooming = $idGrooming;
        }
        $r->save();

        return $r->fresh('mascota');
    }

    public function marcarCancelada(int $id): ReservaGrooming
    {
        $r = ReservaGrooming::query()->findOrFail($id);
        if ($r->estado !== 'Programada') {
            throw new ConflictHttpException('Solo se pueden cancelar reservas en estado Programada.');
        }
        $r->estado = 'Cancelada';
        $r->save();

        return $r->fresh('mascota');
    }
}
