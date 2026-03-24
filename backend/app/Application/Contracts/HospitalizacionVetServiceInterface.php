<?php

namespace App\Application\Contracts;

use Illuminate\Support\Collection;

interface HospitalizacionVetServiceInterface
{
    public function all(): Collection;

    /**
     * @return array{already: bool, message?: string, hospitalizacion: \App\Models\Hospitalizacion}
     */
    public function darAlta(int $id): array;
}
