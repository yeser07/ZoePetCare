<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\GroomingRepositoryInterface;
use App\Models\Grooming;
use App\Support\SearchQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EloquentGroomingRepository implements GroomingRepositoryInterface
{
    public function nextTurnNumber(int $jornadaId): int
    {
        $max = Grooming::where('id_jornada', $jornadaId)->max('numero_turno');

        return ($max ?? 0) + 1;
    }

    public function create(array $data): Grooming
    {
        return Grooming::create(array_merge($data, [
            'created_at' => now(),
        ]));
    }

    public function hasInProgressByJornada(int $jornadaId): bool
    {
        return Grooming::where('id_jornada', $jornadaId)
            ->where('estado', 'En Proceso')
            ->exists();
    }

    public function listForDateWithMascota(string $fechaYmd, bool $soloPendientes = false): Collection
    {
        $q = Grooming::query()
            ->with('mascota')
            ->whereDate('fecha_servicio', $fechaYmd);

        if ($soloPendientes) {
            $q->whereNotIn('estado', ['Completada', 'Cancelada']);
        }

        return $q->orderBy('numero_turno')->get();
    }

    public function listBetweenDatesWithMascota(string $desdeYmd, string $hastaYmd, bool $soloPendientes = false): Collection
    {
        $q = Grooming::query()
            ->with('mascota')
            ->whereDate('fecha_servicio', '>=', $desdeYmd)
            ->whereDate('fecha_servicio', '<=', $hastaYmd);

        if ($soloPendientes) {
            $q->whereNotIn('estado', ['Completada', 'Cancelada']);
        }

        return $q->orderBy('fecha_servicio')->orderBy('numero_turno')->get();
    }

    public function paginateForDateWithMascota(string $fechaYmd, int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        $qry = Grooming::query()
            ->with('mascota')
            ->whereDate('fecha_servicio', $fechaYmd)
            ->orderByDesc('numero_turno');
        $like = SearchQuery::toLikePattern($q);
        if ($like !== null) {
            $qry->where(function ($w) use ($like) {
                $w->where('tipo_servicio', 'like', $like)
                    ->orWhere('notas_estetica', 'like', $like)
                    ->orWhereHas('mascota', fn ($m) => $m->where('nombre', 'like', $like));
            });
        }

        return $qry->paginate($perPage, ['*'], 'page', $page);
    }

    public function marcarServicioCompletado(int $idGrooming): Grooming
    {
        $g = Grooming::query()->findOrFail($idGrooming);
        if ($g->estado !== 'En Proceso') {
            throw new ConflictHttpException('Solo se pueden marcar como completados los servicios en proceso.');
        }
        $g->estado = 'Completada';
        $g->save();

        return $g->fresh(['mascota']);
    }
}
