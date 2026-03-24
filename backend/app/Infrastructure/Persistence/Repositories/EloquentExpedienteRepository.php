<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\ExpedienteRepositoryInterface;
use App\Models\DetalleExpediente;
use App\Models\Expediente;
use Illuminate\Support\Collection;

class EloquentExpedienteRepository implements ExpedienteRepositoryInterface
{
    public function firstOrCreateForMascota(int $mascotaId, array $defaults): Expediente
    {
        return Expediente::query()->firstOrCreate(
            ['id_mascota' => $mascotaId],
            $defaults
        );
    }

    public function findByMascotaId(int $mascotaId): ?Expediente
    {
        return Expediente::query()->where('id_mascota', $mascotaId)->first();
    }

    public function update(Expediente $expediente, array $attributes): Expediente
    {
        $expediente->update($attributes);

        return $expediente->fresh();
    }

    public function createDetalle(array $attributes): DetalleExpediente
    {
        return DetalleExpediente::query()->create($attributes);
    }

    public function marcarExpedienteActualizado(int $idExpediente): void
    {
        $expediente = Expediente::query()->find($idExpediente);
        if ($expediente !== null) {
            $expediente->touch();
        }
    }

    public function timelineForExpediente(int $expedienteId): Collection
    {
        return DetalleExpediente::query()
            ->where('id_expediente', $expedienteId)
            ->orderByDesc('fecha_evento')
            ->get();
    }
}
