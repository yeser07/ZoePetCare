<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Desparasitacion extends Model
{
    protected $table = 'desparasitaciones';

    protected $primaryKey = 'id_desparasitacion';

    public $timestamps = false;

    protected $fillable = [
        'id_mascota',
        'id_consulta',
        'tipo',
        'producto',
        'fecha_aplicacion',
        'proxima_aplicacion',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_aplicacion' => 'date',
            'proxima_aplicacion' => 'date',
        ];
    }

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class, 'id_mascota', 'id_mascota');
    }
}
