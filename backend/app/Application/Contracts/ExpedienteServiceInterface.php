<?php

namespace App\Application\Contracts;

interface ExpedienteServiceInterface
{
    /**
     * @return array{mascota: \App\Models\Mascota, expediente: ?\App\Models\Expediente, timeline: \Illuminate\Support\Collection, recetas_por_consulta: \Illuminate\Support\Collection}
     */
    public function getByMascota(int $idMascota): array;

    /**
     * @param  array{alergias?: string|null, notas_cronicas?: string|null}  $data
     */
    public function updatePerfilByMascota(int $idMascota, array $data): \App\Models\Expediente;
}
