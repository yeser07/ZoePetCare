<?php

namespace App\Application\Services\Grooming;

use App\Application\Contracts\GroomingRepositoryInterface;
use App\Application\Contracts\GroomingServiceInterface;
use App\Application\Contracts\JornadaGroomingRepositoryInterface;
use App\Application\Contracts\ReservaGroomingRepositoryInterface;
use App\Application\DTOs\CreateGroomingDTO;
use App\Application\DTOs\OpenJornadaDTO;
use App\Models\Grooming;
use App\Models\JornadaGrooming;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GroomingService implements GroomingServiceInterface
{
    public function __construct(
        private readonly JornadaGroomingRepositoryInterface $jornadas,
        private readonly GroomingRepositoryInterface $groomings,
        private readonly ReservaGroomingRepositoryInterface $reservasGrooming,
    ) {}

    public function openJornada(OpenJornadaDTO $dto): JornadaGrooming
    {
        return DB::transaction(function () use ($dto) {
            if ($this->jornadas->hasOpenJornada($dto->fechaOperativa)) {
                throw new ConflictHttpException('La jornada ya está abierta para esa fecha.');
            }

            return $this->jornadas->create([
                'fecha_operativa' => $dto->fechaOperativa,
                'estado' => 'Abierta',
                'fecha_apertura' => now(),
                'id_usuario_apertura' => $dto->userId,
            ]);
        });
    }

    public function closeJornada(string $fechaOperativa, int $userId): void
    {
        DB::transaction(function () use ($fechaOperativa, $userId) {
            $jornada = $this->jornadas->findByDate($fechaOperativa);

            if (! $jornada || $jornada->estado !== 'Abierta') {
                throw new ConflictHttpException('No hay una jornada abierta para cerrar.');
            }

            if ($this->groomings->hasInProgressByJornada((int) $jornada->id_jornada)) {
                throw new ConflictHttpException('No se puede cerrar con turnos en proceso.');
            }

            $this->jornadas->closeJornada((int) $jornada->id_jornada, $userId);
        });
    }

    public function createGrooming(CreateGroomingDTO $dto): Grooming
    {
        return DB::transaction(function () use ($dto) {
            $jornada = $this->jornadas->findByDate($dto->fechaServicio);

            if (! $jornada || $jornada->estado !== 'Abierta') {
                throw new ConflictHttpException('No existe jornada abierta para esa fecha.');
            }

            $turn = $this->groomings->nextTurnNumber((int) $jornada->id_jornada);

            $grooming = $this->groomings->create([
                'id_mascota' => $dto->idMascota,
                'id_jornada' => $jornada->id_jornada,
                'fecha_servicio' => $dto->fechaServicio,
                'tipo_servicio' => $dto->tipoServicio,
                'notas_estetica' => $dto->observaciones,
                'estado' => 'En Proceso',
                'numero_turno' => $turn,
            ]);

            if ($dto->idReserva !== null) {
                $this->reservasGrooming->marcarCompletada(
                    $dto->idReserva,
                    (int) $grooming->id_grooming,
                    $dto->idMascota
                );
            }

            return $grooming;
        });
    }

    public function marcarGroomingCompletado(int $idGrooming): Grooming
    {
        return $this->groomings->marcarServicioCompletado($idGrooming);
    }

    public function listByFecha(string $fechaYmd): Collection
    {
        return $this->groomings->listForDateWithMascota($fechaYmd);
    }

    public function paginateByFecha(string $fechaYmd, int $perPage, int $page, ?string $q): LengthAwarePaginator
    {
        return $this->groomings->paginateForDateWithMascota($fechaYmd, $perPage, $page, $q);
    }

    public function listJornadasRecientes(int $limit = 120): Collection
    {
        return $this->jornadas->recentWithUsers($limit);
    }

    public function paginateJornadas(int $perPage, int $page): LengthAwarePaginator
    {
        /** @var LengthAwarePaginator $paginator */
        $paginator = $this->jornadas->paginatedWithUsers($perPage, $page);

        return $paginator;
    }
}
