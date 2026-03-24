<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\ConsultaArchivoRepositoryInterface;
use App\Models\ConsultaArchivo;

class EloquentConsultaArchivoRepository implements ConsultaArchivoRepositoryInterface
{
    public function createManyForConsulta(int $consultaId, array $archivos): void
    {
        foreach ($archivos as $row) {
            ConsultaArchivo::query()->create([
                'id_consulta' => $consultaId,
                'ruta_archivo' => $row['ruta_archivo'],
                'created_at' => now(),
            ]);
        }
    }
}
