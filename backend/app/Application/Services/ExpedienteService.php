<?php

namespace App\Application\Services;

use App\Application\Contracts\DesparasitacionRepositoryInterface;
use App\Application\Contracts\ExpedienteRepositoryInterface;
use App\Application\Contracts\ExpedienteServiceInterface;
use App\Application\Contracts\MascotaRepositoryInterface;
use App\Application\Contracts\RecetaRepositoryInterface;
use App\Application\Contracts\VacunaRepositoryInterface;
use App\Models\Desparasitacion;
use App\Models\DetalleExpediente;
use App\Models\Expediente;
use App\Models\Receta;
use App\Models\Vacuna;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ExpedienteService implements ExpedienteServiceInterface
{
    public function __construct(
        private readonly MascotaRepositoryInterface $mascotas,
        private readonly ExpedienteRepositoryInterface $expedientes,
        private readonly RecetaRepositoryInterface $recetas,
        private readonly VacunaRepositoryInterface $vacunas,
        private readonly DesparasitacionRepositoryInterface $desparasitaciones,
    ) {}

    public function getByMascota(int $idMascota): array
    {
        $mascota = $this->mascotas->findWithRelationsOrFail($idMascota);
        $expediente = $this->expedientes->findByMascotaId($idMascota);
        $detalleRows = $expediente
            ? $this->expedientes->timelineForExpediente($expediente->id_expediente)
            : new Collection;

        $consultaIds = $detalleRows
            ->filter(fn ($row) => $row->tipo_evento === 'Consulta' && $row->referencia_id !== null)
            ->pluck('referencia_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $recetasRows = $this->recetas->forMascotaConsultaIds($idMascota, $consultaIds);
        $recetasPorConsulta = $recetasRows->mapWithKeys(function (Receta $r) {
            return [
                (string) $r->id_consulta => [
                    'id_receta' => $r->id_receta,
                    'id_consulta' => $r->id_consulta,
                    'indicaciones_generales' => $r->indicaciones_generales,
                    'detalles' => $r->detalles->map(fn ($d) => [
                        'id_detalle_receta' => $d->id_detalle_receta,
                        'id_receta' => $d->id_receta,
                        'medicamento' => $d->medicamento,
                        'dosis' => $d->dosis,
                        'frecuencia' => $d->frecuencia,
                        'duracion' => $d->duracion,
                    ])->values()->all(),
                ],
            ];
        });

        $timeline = $this->mergeTimeline($expediente, $idMascota, $detalleRows);

        return [
            'mascota' => $mascota,
            'expediente' => $expediente,
            'timeline' => $timeline,
            'recetas_por_consulta' => $recetasPorConsulta->isEmpty()
                ? (object) []
                : $recetasPorConsulta,
        ];
    }

    public function updatePerfilByMascota(int $idMascota, array $data): Expediente
    {
        $this->mascotas->findWithRelationsOrFail($idMascota);

        $expediente = $this->expedientes->firstOrCreateForMascota($idMascota, [
            'alergias' => null,
            'notas_cronicas' => null,
        ]);

        $payload = [];
        if (array_key_exists('alergias', $data)) {
            $payload['alergias'] = $data['alergias'];
        }
        if (array_key_exists('notas_cronicas', $data)) {
            $payload['notas_cronicas'] = $data['notas_cronicas'];
        }

        if ($payload !== []) {
            $expediente = $this->expedientes->update($expediente, $payload);
        }

        $this->expedientes->marcarExpedienteActualizado((int) $expediente->id_expediente);

        return $expediente;
    }

    /**
     * @param  Collection<int, DetalleExpediente>  $detalleRows
     * @return Collection<int, array<string, mixed>>
     */
    private function mergeTimeline(?Expediente $expediente, int $idMascota, Collection $detalleRows): Collection
    {
        $idExp = $expediente?->id_expediente;

        $fromDetalle = $detalleRows->map(fn (DetalleExpediente $row) => [
            'timeline_key' => 'det-'.$row->id_registro,
            'id_registro' => $row->id_registro,
            'id_expediente' => $row->id_expediente,
            'tipo_evento' => $row->tipo_evento,
            'referencia_id' => $row->referencia_id,
            'resumen_evento' => $row->resumen_evento,
            'fecha_evento' => $row->fecha_evento?->toIso8601String(),
        ]);

        $fromVacunas = $this->vacunas->forMascotaOrdered($idMascota)->map(function (Vacuna $v) use ($idExp) {
            $prox = $v->proxima_dosis?->toDateString();
            $resumen = $v->nombre_vacuna;
            if ($prox !== null) {
                $resumen .= '. Próxima dosis: '.$prox;
            }

            return [
                'timeline_key' => 'vac-'.$v->id_vacuna,
                'id_registro' => null,
                'id_expediente' => $idExp,
                'tipo_evento' => 'Vacunacion',
                'referencia_id' => $v->id_vacuna,
                'resumen_evento' => $resumen,
                'fecha_evento' => $v->fecha_aplicacion->toIso8601String(),
            ];
        });

        $fromDespar = $this->desparasitaciones->forMascotaOrdered($idMascota)->map(function (Desparasitacion $d) use ($idExp) {
            $prox = $d->proxima_aplicacion?->toDateString();
            $resumen = $d->tipo.': '.$d->producto;
            if ($prox !== null) {
                $resumen .= '. Próxima aplicación: '.$prox;
            }

            return [
                'timeline_key' => 'des-'.$d->id_desparasitacion,
                'id_registro' => null,
                'id_expediente' => $idExp,
                'tipo_evento' => 'Desparasitacion',
                'referencia_id' => $d->id_desparasitacion,
                'resumen_evento' => $resumen,
                'fecha_evento' => $d->fecha_aplicacion->toIso8601String(),
            ];
        });

        return $fromDetalle->concat($fromVacunas)->concat($fromDespar)
            ->sortByDesc(fn (array $row) => Carbon::parse((string) $row['fecha_evento'])->getTimestamp())
            ->values();
    }
}
