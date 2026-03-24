<?php

namespace App\Application\Contracts;

use App\Models\DetalleExpediente;
use App\Models\Expediente;
use Illuminate\Support\Collection;

interface ExpedienteRepositoryInterface
{
    public function firstOrCreateForMascota(int $mascotaId, array $defaults): Expediente;

    public function findByMascotaId(int $mascotaId): ?Expediente;

    public function update(Expediente $expediente, array $attributes): Expediente;

    public function createDetalle(array $attributes): DetalleExpediente;

    /**
     * Marca el expediente como modificado (p. ej. tras una nueva consulta u otro evento clínico).
     */
    public function marcarExpedienteActualizado(int $idExpediente): void;

    public function timelineForExpediente(int $expedienteId): Collection;
}
