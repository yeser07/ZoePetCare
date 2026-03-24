<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateConsultaVetDTO;
use App\Models\Consulta;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ConsultaVetServiceInterface
{
    public function listForApi(): Collection;

    public function paginateForApi(int $perPage, int $page, ?string $q): LengthAwarePaginator;

    public function lookupForApi(int $limit, ?string $q): Collection;

    /**
     * Crea consulta, expediente, cita vinculada, vacuna/desparasitación/hospitalización y archivos
     * en una única transacción de base de datos. Los archivos se guardan en disco dentro de la misma operación;
     * si algo falla, se revierte la BD y se eliminan los archivos ya subidos.
     *
     * @param  list<UploadedFile>  $archivosSubidos
     */
    public function create(CreateConsultaVetDTO $dto, array $archivosSubidos = []): Consulta;
}
