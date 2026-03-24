<?php

namespace App\Application\Contracts;

use App\Models\ConsultaArchivo;

interface ConsultaArchivoRepositoryInterface
{
    /**
     * @param  list<array{ruta_archivo: string}>  $archivos
     */
    public function createManyForConsulta(int $consultaId, array $archivos): void;
}
