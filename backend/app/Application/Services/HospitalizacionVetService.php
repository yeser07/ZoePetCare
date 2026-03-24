<?php

namespace App\Application\Services;

use App\Application\Contracts\HospitalizacionRepositoryInterface;
use App\Application\Contracts\HospitalizacionVetServiceInterface;
use Illuminate\Support\Collection;

class HospitalizacionVetService implements HospitalizacionVetServiceInterface
{
    public function __construct(private readonly HospitalizacionRepositoryInterface $hospitalizaciones) {}

    public function all(): Collection
    {
        return $this->hospitalizaciones->allWithMascotaVeterinario();
    }

    public function darAlta(int $id): array
    {
        $h = $this->hospitalizaciones->findOrFail($id);
        if ($h->estado === 'Alta') {
            return [
                'already' => true,
                'message' => 'Ya estaba dado de alta.',
                'hospitalizacion' => $h->load(['mascota', 'veterinario']),
            ];
        }

        return [
            'already' => false,
            'hospitalizacion' => $this->hospitalizaciones->marcarAlta($id),
        ];
    }
}
