<?php

namespace App\Application\Contracts;

use App\Models\Hospitalizacion;
use Illuminate\Support\Collection;

interface HospitalizacionRepositoryInterface
{
    public function allWithMascotaVeterinario(): Collection;

    public function internadosConMascota(): Collection;

    public function findOrFail(int $id): Hospitalizacion;

    public function create(array $attributes): Hospitalizacion;

    public function marcarAlta(int $id): Hospitalizacion;
}
