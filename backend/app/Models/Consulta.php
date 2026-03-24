<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Consulta extends Model
{
    protected $table = 'consultas';

    protected $primaryKey = 'id_consulta';

    protected $fillable = [
        'id_mascota',
        'id_veterinario',
        'fecha_consulta',
        'peso_kg',
        'temperatura_c',
        'motivo',
        'diagnostico',
        'tratamiento_aplicado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_consulta' => 'datetime',
            'peso_kg' => 'decimal:2',
            'temperatura_c' => 'decimal:1',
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

    public function archivos(): HasMany
    {
        return $this->hasMany(ConsultaArchivo::class, 'id_consulta', 'id_consulta');
    }

    public function citaRelacionada(): HasOne
    {
        return $this->hasOne(Cita::class, 'id_consulta', 'id_consulta');
    }
}
