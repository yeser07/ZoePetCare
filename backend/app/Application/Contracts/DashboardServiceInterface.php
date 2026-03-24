<?php

namespace App\Application\Contracts;

use Illuminate\Support\Collection;

interface DashboardServiceInterface
{
    /**
     * @param  string|null  $fechaReferenciaYmd  Y-m-d desde el cliente (hoy local); si es null, usa hoy del servidor.
     * @return array{
     *   internados: Collection,
     *   grooming_hoy: Collection,
     *   alertas_vacunas: Collection,
     *   alertas_desparasitaciones: Collection,
     *   consultas_recientes: Collection
     * }
     */
    public function summary(?string $fechaReferenciaYmd = null): array;
}
