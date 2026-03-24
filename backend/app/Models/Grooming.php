<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_mascota', 'id_jornada', 'fecha_servicio', 'tipo_servicio', 'notas_estetica', 'estado', 'numero_turno'])]
class Grooming extends Model
{
    protected $table = 'grooming';

    protected $primaryKey = 'id_grooming';

    public $timestamps = false;

    const CREATED_AT = 'created_at';

    public function jornada(): BelongsTo
    {
        return $this->belongsTo(JornadaGrooming::class, 'id_jornada', 'id_jornada');
    }

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class, 'id_mascota', 'id_mascota');
    }
}
