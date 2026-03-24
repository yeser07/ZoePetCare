<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\CitaRepositoryInterface;
use App\Models\Cita;
use Illuminate\Support\Collection;

class EloquentCitaRepository implements CitaRepositoryInterface
{
    public function all(): Collection
    {
        return Cita::query()->orderBy('fecha_hora')->get();
    }

    public function find(int $id): ?Cita
    {
        return Cita::query()->find($id);
    }

    public function create(array $data): Cita
    {
        return Cita::create(array_merge($data, [
            'created_at' => now(),
        ]));
    }

    public function update(int $id, array $attributes): void
    {
        Cita::query()->whereKey($id)->update($attributes);
    }

    public function markCompletadaVinculada(int $idCita, int $idMascota, int $idConsulta): bool
    {
        $affected = Cita::query()
            ->whereKey($idCita)
            ->where('id_mascota', $idMascota)
            ->where('estado', 'Programada')
            ->update([
                'id_consulta' => $idConsulta,
                'estado' => 'Completada',
            ]);

        return $affected > 0;
    }

    public function keyedByConsultaId(): Collection
    {
        return Cita::query()
            ->whereNotNull('id_consulta')
            ->get()
            ->keyBy('id_consulta');
    }

    public function keyedByConsultaIds(array $idsConsulta): Collection
    {
        if ($idsConsulta === []) {
            return collect();
        }

        return Cita::query()
            ->whereIn('id_consulta', $idsConsulta)
            ->get()
            ->keyBy('id_consulta');
    }
}
