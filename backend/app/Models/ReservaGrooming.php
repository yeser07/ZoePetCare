<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservaGrooming extends Model
{
    protected $table = 'reserva_grooming';

    protected $primaryKey = 'id_reserva';

    public $timestamps = false;

    protected $fillable = [
        'id_mascota',
        'id_grooming',
        'fecha_hora',
        'motivo',
        'estado',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
        ];
    }

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class, 'id_mascota', 'id_mascota');
    }

    public function grooming(): BelongsTo
    {
        return $this->belongsTo(Grooming::class, 'id_grooming', 'id_grooming');
    }
}
