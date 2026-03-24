<?php

namespace App\Application\Services;

use App\Application\Contracts\CitaRepositoryInterface;
use App\Application\Contracts\ConsultaArchivoRepositoryInterface;
use App\Application\Contracts\ConsultaMedicaRepositoryInterface;
use App\Application\Contracts\ConsultaVetServiceInterface;
use App\Application\Contracts\DesparasitacionRepositoryInterface;
use App\Application\Contracts\ExpedienteRepositoryInterface;
use App\Application\Contracts\HospitalizacionRepositoryInterface;
use App\Application\Contracts\VacunaRepositoryInterface;
use App\Application\DTOs\CreateConsultaVetDTO;
use App\Models\Consulta;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

class ConsultaVetService implements ConsultaVetServiceInterface
{
    public function __construct(
        private readonly ConsultaMedicaRepositoryInterface $consultas,
        private readonly CitaRepositoryInterface $citas,
        private readonly ExpedienteRepositoryInterface $expedientes,
        private readonly VacunaRepositoryInterface $vacunas,
        private readonly DesparasitacionRepositoryInterface $desparasitaciones,
        private readonly HospitalizacionRepositoryInterface $hospitalizaciones,
        private readonly ConsultaArchivoRepositoryInterface $archivos,
    ) {}

    public function listForApi(): Collection
    {
        $rows = $this->consultas->allWithMascotaVeterinarioArchivos();
        $citasPorConsulta = $this->citas->keyedByConsultaId();

        return $this->mapConsultasForApi($rows, $citasPorConsulta);
    }

    public function paginateForApi(int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        $paginator = $this->consultas->paginateWithMascotaVeterinarioArchivos($perPage, $page, $q);
        $ids = $paginator->getCollection()->map(fn (Consulta $c) => (int) $c->id_consulta)->all();
        $citasPorConsulta = $this->citas->keyedByConsultaIds($ids);
        $mapped = $this->mapConsultasForApi($paginator->getCollection(), $citasPorConsulta);
        $paginator->setCollection($mapped);

        return $paginator;
    }

    public function lookupForApi(int $limit, ?string $q): Collection
    {
        $rows = $this->consultas->lookupWithMascotaVeterinarioArchivos($limit, $q);
        $ids = $rows->map(fn (Consulta $c) => (int) $c->id_consulta)->all();
        $citasPorConsulta = $this->citas->keyedByConsultaIds($ids);

        return $this->mapConsultasForApi($rows, $citasPorConsulta);
    }

    /**
     * @param  Collection<int, Consulta>  $rows
     * @param  Collection<int|string, \App\Models\Cita>  $citasPorConsulta
     * @return Collection<int, array<string, mixed>>
     */
    private function mapConsultasForApi(Collection $rows, Collection $citasPorConsulta): Collection
    {
        return $rows->map(function (Consulta $c) use ($citasPorConsulta) {
            $arr = $c->toArray();
            $arr['fecha_consulta'] = $c->fecha_consulta?->toIso8601String();
            $arr['cita'] = $citasPorConsulta->get($c->id_consulta);

            return $arr;
        });
    }

    /**
     * @param  list<UploadedFile>  $archivosSubidos
     */
    public function create(CreateConsultaVetDTO $dto, array $archivosSubidos = []): Consulta
    {
        $disk = Storage::disk('public');
        $rutasGuardadas = [];

        try {
            return DB::transaction(function () use ($dto, $archivosSubidos, $disk, &$rutasGuardadas) {
                $consulta = $this->consultas->create([
                    'id_mascota' => $dto->idMascota,
                    'id_veterinario' => $dto->idVeterinario,
                    'fecha_consulta' => now(),
                    'peso_kg' => $dto->pesoKg,
                    'temperatura_c' => $dto->temperaturaC,
                    'motivo' => $dto->motivo,
                    'diagnostico' => $dto->diagnostico,
                    'tratamiento_aplicado' => $dto->tratamientoAplicado,
                ]);

                $expediente = $this->expedientes->firstOrCreateForMascota($consulta->id_mascota, [
                    'alergias' => null,
                    'notas_cronicas' => null,
                ]);

                $this->expedientes->createDetalle([
                    'id_expediente' => $expediente->id_expediente,
                    'tipo_evento' => 'Consulta',
                    'referencia_id' => $consulta->id_consulta,
                    'resumen_evento' => Str::limit((string) $consulta->motivo, 240),
                    'fecha_evento' => $consulta->fecha_consulta,
                ]);

                $this->expedientes->marcarExpedienteActualizado((int) $expediente->id_expediente);

                if ($dto->idCita) {
                    if (! $this->citas->markCompletadaVinculada(
                        $dto->idCita,
                        $dto->idMascota,
                        (int) $consulta->id_consulta
                    )) {
                        throw new ConflictHttpException(
                            'La cita indicada no está en estado Programada o no corresponde a la mascota de la consulta.'
                        );
                    }
                }

                $fechaDia = $consulta->fecha_consulta->toDateString();

                if ($dto->requiereVacuna && $dto->vacunaNombre) {
                    $this->vacunas->create([
                        'id_mascota' => $consulta->id_mascota,
                        'id_consulta' => $consulta->id_consulta,
                        'nombre_vacuna' => $dto->vacunaNombre,
                        'fecha_aplicacion' => $fechaDia,
                        'proxima_dosis' => $dto->vacunaProximaDosis,
                        'created_at' => now(),
                    ]);
                }

                if ($dto->requiereDesparasitacion && $dto->desparasitacionProducto) {
                    $this->desparasitaciones->create([
                        'id_mascota' => $consulta->id_mascota,
                        'id_consulta' => $consulta->id_consulta,
                        'tipo' => $dto->desparasitacionTipo ?? 'Interna',
                        'producto' => $dto->desparasitacionProducto,
                        'fecha_aplicacion' => $fechaDia,
                        'proxima_aplicacion' => $dto->desparasitacionProximaAplicacion,
                        'created_at' => now(),
                    ]);
                }

                if ($dto->requiereHospitalizacion) {
                    $hosp = $this->hospitalizaciones->create([
                        'id_mascota' => $consulta->id_mascota,
                        'id_veterinario' => $consulta->id_veterinario,
                        'fecha_ingreso' => $consulta->fecha_consulta,
                        'fecha_alta' => null,
                        'motivo_ingreso' => 'Derivado de consulta: '.Str::limit($consulta->motivo, 120),
                        'estado' => 'Internado',
                        'cuidados_especiales' => $dto->hospitalizacionCuidadosEspeciales ?: 'Sin indicaciones especiales',
                    ]);

                    $this->expedientes->createDetalle([
                        'id_expediente' => $expediente->id_expediente,
                        'tipo_evento' => 'Hospitalizacion',
                        'referencia_id' => $hosp->id_hospitalizacion,
                        'resumen_evento' => 'Ingreso a hospitalización.',
                        'fecha_evento' => $consulta->fecha_consulta,
                    ]);
                }

                $filasArchivo = [];
                foreach ($archivosSubidos as $file) {
                    if (! $file instanceof UploadedFile || ! $file->isValid()) {
                        throw new InvalidArgumentException('Uno de los archivos adjuntos no es válido.');
                    }
                    $ext = $file->getClientOriginalExtension();
                    $ext = $ext !== '' ? strtolower($ext) : 'bin';
                    $nombreSeguro = Str::uuid()->toString().'.'.$ext;
                    $dir = 'consultas/'.$consulta->id_consulta;
                    $rutaRelativa = $file->storeAs($dir, $nombreSeguro, 'public');
                    if ($rutaRelativa === false) {
                        throw new InvalidArgumentException('No se pudo almacenar un archivo adjunto.');
                    }
                    $rutasGuardadas[] = $rutaRelativa;
                    // Ruta servible vía /storage/... (php artisan storage:link)
                    $filasArchivo[] = ['ruta_archivo' => '/storage/'.$rutaRelativa];
                }

                if ($filasArchivo !== []) {
                    $this->archivos->createManyForConsulta($consulta->id_consulta, $filasArchivo);
                }

                return $consulta->load(['mascota', 'veterinario', 'archivos']);
            });
        } catch (Throwable $e) {
            foreach ($rutasGuardadas as $ruta) {
                $disk->delete($ruta);
            }
            throw $e;
        }
    }
}
