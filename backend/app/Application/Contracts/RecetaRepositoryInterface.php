<?php

namespace App\Application\Contracts;

use App\Models\Receta;
use Illuminate\Support\Collection;

interface RecetaRepositoryInterface
{
    public function allWithDetallesAndConsulta(): Collection;

    /**
     * Recetas cuya consulta pertenece a la mascota indicada (alcance del expediente).
     *
     * @param  list<int>  $consultaIds
     */
    public function forMascotaConsultaIds(int $idMascota, array $consultaIds): Collection;

    /**
     * @param  list<array{medicamento: string, dosis?: string|null, frecuencia?: string|null, duracion?: string|null}>  $detalles
     */
    public function createWithDetalles(int $idConsulta, ?string $indicacionesGenerales, array $detalles): Receta;
}
