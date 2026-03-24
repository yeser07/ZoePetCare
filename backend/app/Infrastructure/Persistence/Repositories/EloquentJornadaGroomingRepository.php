<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\JornadaGroomingRepositoryInterface;
use App\Models\JornadaGrooming;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentJornadaGroomingRepository implements JornadaGroomingRepositoryInterface
{
    public function findByDate(string $date): ?JornadaGrooming
    {
        return JornadaGrooming::whereDate('fecha_operativa', $date)->first();
    }

    public function create(array $data): JornadaGrooming
    {
        return JornadaGrooming::create(array_merge($data, [
            'created_at' => now(),
        ]));
    }

    public function closeJornada(int $jornadaId, int $userId): void
    {
        JornadaGrooming::where('id_jornada', $jornadaId)->update([
            'estado' => 'Cerrada',
            'fecha_cierre' => now(),
            'id_usuario_cierre' => $userId,
        ]);
    }

    public function hasOpenJornada(string $date): bool
    {
        return JornadaGrooming::whereDate('fecha_operativa', $date)
            ->where('estado', 'Abierta')
            ->exists();
    }

    public function recentWithUsers(int $limit): Collection
    {
        return JornadaGrooming::query()
            ->with(['aperturador', 'cerrador'])
            ->orderByDesc('fecha_operativa')
            ->limit($limit)
            ->get();
    }

    public function paginatedWithUsers(int $perPage, int $page): LengthAwarePaginator
    {
        return JornadaGrooming::query()
            ->with(['aperturador', 'cerrador'])
            ->orderByDesc('fecha_operativa')
            ->paginate($perPage, ['*'], 'page', $page);
    }
}
