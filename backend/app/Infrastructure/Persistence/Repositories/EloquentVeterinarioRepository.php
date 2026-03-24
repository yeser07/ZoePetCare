<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\VeterinarioRepositoryInterface;
use App\Models\Veterinario;
use Illuminate\Support\Collection;

class EloquentVeterinarioRepository implements VeterinarioRepositoryInterface
{
    public function allOrderedByApellido(bool $soloActivos = false): Collection
    {
        $q = Veterinario::query()->orderBy('apellido');
        if ($soloActivos) {
            $q->where('activo', true);
        }

        return $q->get();
    }

    public function create(array $attributes): Veterinario
    {
        return Veterinario::query()->create(array_merge($attributes, [
            'created_at' => now(),
            'activo' => $attributes['activo'] ?? true,
        ]));
    }

    public function findOrFail(int $idVeterinario): Veterinario
    {
        return Veterinario::query()->findOrFail($idVeterinario);
    }

    public function update(int $idVeterinario, array $attributes): Veterinario
    {
        $v = $this->findOrFail($idVeterinario);
        $v->update($attributes);

        return $v->fresh();
    }

    public function softDelete(int $idVeterinario): void
    {
        $this->findOrFail($idVeterinario)->delete();
    }
}
