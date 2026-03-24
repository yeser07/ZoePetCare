<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hospitalizacion extends Model
{
    protected $table = 'hospitalizaciones';

    protected $primaryKey = 'id_hospitalizacion';

    const CREATED_AT = null;

    protected $fillable = [
        'id_mascota',
        'id_veterinario',
        'fecha_ingreso',
        'fecha_alta',
        'motivo_ingreso',
        'estado',
        'cuidados_especiales',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'datetime',
            'fecha_alta' => 'datetime',
        ];
    }

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class, 'id_mascota', 'id_mascota');
    }

    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(Veterinario::class, 'id_veterinario', 'id_veterinario');
    }
}
