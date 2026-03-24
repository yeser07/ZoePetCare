<?php

namespace App\Application\Services;

use App\Application\Contracts\ConsultaMedicaRepositoryInterface;
use App\Application\Contracts\DashboardServiceInterface;
use App\Application\Contracts\DesparasitacionRepositoryInterface;
use App\Application\Contracts\GroomingRepositoryInterface;
use App\Application\Contracts\HospitalizacionRepositoryInterface;
use App\Application\Contracts\VacunaRepositoryInterface;
use Carbon\Carbon;

class DashboardService implements DashboardServiceInterface
{
    public function __construct(
        private readonly HospitalizacionRepositoryInterface $hospitalizaciones,
        private readonly GroomingRepositoryInterface $grooming,
        private readonly VacunaRepositoryInterface $vacunas,
        private readonly DesparasitacionRepositoryInterface $desparasitaciones,
        private readonly ConsultaMedicaRepositoryInterface $consultas,
    ) {}

    public function summary(?string $fechaReferenciaYmd = null): array
    {
        $today = $fechaReferenciaYmd !== null
            ? Carbon::parse($fechaReferenciaYmd)->startOfDay()
            : Carbon::today();
        $weekEnd = $today->copy()->addDays(7);
        $hoy = $today->toDateString();
        $fin = $weekEnd->toDateString();

        return [
            'internados' => $this->hospitalizaciones->internadosConMascota(),
            'grooming_hoy' => $this->grooming->listBetweenDatesWithMascota($hoy, $fin, true),
            'alertas_vacunas' => $this->vacunas->proximasEnRango($hoy, $fin),
            'alertas_desparasitaciones' => $this->desparasitaciones->proximasEnRango($hoy, $fin),
            'consultas_recientes' => $this->consultas->recentWithMascotaVeterinario(10),
        ];
    }
}
