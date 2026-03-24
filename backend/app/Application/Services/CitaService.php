<?php

namespace App\Application\Services;

use App\Application\Contracts\CitaRepositoryInterface;
use App\Application\Contracts\CitaServiceInterface;
use App\Application\DTOs\CreateCitaDTO;
use App\Models\Cita;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CitaService implements CitaServiceInterface
{
    public function __construct(private readonly CitaRepositoryInterface $citas) {}

    public function all(): Collection
    {
        return $this->citas->all()->map(function ($c) {
            return [
                'id_cita' => $c->id_cita,
                'id_mascota' => $c->id_mascota,
                'id_veterinario' => $c->id_veterinario,
                'fecha_hora' => $c->fecha_hora,
                'motivo' => $c->motivo,
                'estado' => $c->estado,
                'id_consulta' => $c->id_consulta,
            ];
        });
    }

    public function create(CreateCitaDTO $dto): array
    {
        return DB::transaction(function () use ($dto) {
            $cita = $this->citas->create([
                'id_mascota' => $dto->idMascota,
                'id_veterinario' => $dto->idVeterinario,
                'fecha_hora' => $dto->fechaHora,
                'motivo' => $dto->motivo,
                'estado' => 'Programada',
            ]);

            return [
                'id_cita' => $cita->id_cita,
                'id_mascota' => $cita->id_mascota,
                'id_veterinario' => $cita->id_veterinario,
                'fecha_hora' => $cita->fecha_hora,
                'motivo' => $cita->motivo,
                'estado' => $cita->estado,
                'id_consulta' => $cita->id_consulta,
            ];
        });
    }

    public function cancel(int $id): array
    {
        $cita = $this->citas->find($id);
        if ($cita === null) {
            throw (new ModelNotFoundException)->setModel(Cita::class, [$id]);
        }
        if ($cita->estado !== 'Programada') {
            $msg = $cita->estado === 'Completada'
                ? 'No se pueden cancelar citas ya completadas.'
                : 'Solo se pueden cancelar citas en estado Programada.';

            throw ValidationException::withMessages([
                'estado' => [$msg],
            ]);
        }

        $this->citas->update($id, ['estado' => 'Cancelada']);
        $cita->refresh();

        return [
            'id_cita' => $cita->id_cita,
            'id_mascota' => $cita->id_mascota,
            'id_veterinario' => $cita->id_veterinario,
            'fecha_hora' => $cita->fecha_hora,
            'motivo' => $cita->motivo,
            'estado' => $cita->estado,
            'id_consulta' => $cita->id_consulta,
        ];
    }
}
