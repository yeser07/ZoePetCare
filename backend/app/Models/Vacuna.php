<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacuna extends Model
{
    protected $table = 'vacunas';

    protected $primaryKey = 'id_vacuna';

    public $timestamps = false;

    protected $fillable = [
        'id_mascota',
        'id_consulta',
        'nombre_vacuna',
        'fecha_aplicacion',
        'proxima_dosis',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_aplicacion' => 'date',
            'proxima_dosis' => 'date',
        ];
    }

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class, 'id_mascota', 'id_mascota');
    }
}
