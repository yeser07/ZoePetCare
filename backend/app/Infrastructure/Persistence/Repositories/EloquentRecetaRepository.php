<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\RecetaRepositoryInterface;
use App\Models\DetalleReceta;
use App\Models\Receta;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentRecetaRepository implements RecetaRepositoryInterface
{
    public function allWithDetallesAndConsulta(): Collection
    {
        return Receta::query()
            ->with(['consulta.mascota', 'detalles'])
            ->orderByDesc('id_receta')
            ->get();
    }

    public function forMascotaConsultaIds(int $idMascota, array $consultaIds): Collection
    {
        if ($consultaIds === []) {
            return new Collection;
        }

        return Receta::query()
            ->whereIn('id_consulta', $consultaIds)
            ->whereHas('consulta', fn ($q) => $q->where('id_mascota', $idMascota))
            ->with('detalles')
            ->orderByDesc('id_receta')
            ->get()
            ->unique('id_consulta')
            ->values();
    }

    public function createWithDetalles(int $idConsulta, ?string $indicacionesGenerales, array $detalles): Receta
    {
        return DB::transaction(function () use ($idConsulta, $indicacionesGenerales, $detalles) {
            $r = Receta::query()->create([
                'id_consulta' => $idConsulta,
                'indicaciones_generales' => $indicacionesGenerales,
                'created_at' => now(),
            ]);

            foreach ($detalles as $d) {
                DetalleReceta::query()->create([
                    'id_receta' => $r->id_receta,
                    'medicamento' => $d['medicamento'],
                    'dosis' => $d['dosis'] ?? null,
                    'frecuencia' => $d['frecuencia'] ?? null,
                    'duracion' => $d['duracion'] ?? null,
                    'created_at' => now(),
                ]);
            }

            return $r->load(['consulta.mascota', 'detalles']);
        });
    }
}
