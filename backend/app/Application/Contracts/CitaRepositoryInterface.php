<?php

namespace App\Application\Contracts;

use App\Models\Cita;
use Illuminate\Support\Collection;

interface CitaRepositoryInterface
{
    public function all(): Collection;

    public function find(int $id): ?Cita;

    public function create(array $data): Cita;

    public function update(int $id, array $attributes): void;

    /**
     * Marca una cita como Completada y la vincula a la consulta, solo si pertenece a la mascota y sigue Programada.
     */
    public function markCompletadaVinculada(int $idCita, int $idMascota, int $idConsulta): bool;

    /**
     * Citas con id_consulta no nulo, indexadas por id_consulta.
     *
     * @return Collection<int|string, Cita>
     */
    public function keyedByConsultaId(): Collection;

    /**
     * @param  list<int>  $idsConsulta
     * @return Collection<int|string, Cita>
     */
    public function keyedByConsultaIds(array $idsConsulta): Collection;
}
