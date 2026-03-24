<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\HospitalizacionRepositoryInterface;
use App\Models\Hospitalizacion;
use Illuminate\Support\Collection;

class EloquentHospitalizacionRepository implements HospitalizacionRepositoryInterface
{
    public function allWithMascotaVeterinario(): Collection
    {
        return Hospitalizacion::query()
            ->with(['mascota', 'veterinario'])
            ->orderByDesc('id_hospitalizacion')
            ->get();
    }

    public function internadosConMascota(): Collection
    {
        return Hospitalizacion::query()
            ->with('mascota')
            ->where('estado', 'Internado')
            ->get();
    }

    public function findOrFail(int $id): Hospitalizacion
    {
        return Hospitalizacion::query()->findOrFail($id);
    }

    public function create(array $attributes): Hospitalizacion
    {
        return Hospitalizacion::query()->create($attributes);
    }

    public function marcarAlta(int $id): Hospitalizacion
    {
        $h = $this->findOrFail($id);
        $h->update([
            'estado' => 'Alta',
            'fecha_alta' => now(),
        ]);

        return $h->fresh(['mascota', 'veterinario']);
    }
}
