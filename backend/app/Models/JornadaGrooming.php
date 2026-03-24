<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['fecha_operativa', 'estado', 'fecha_apertura', 'fecha_cierre', 'id_usuario_apertura', 'id_usuario_cierre'])]
class JornadaGrooming extends Model
{
    protected $table = 'jornada_grooming';

    protected $primaryKey = 'id_jornada';

    public $timestamps = false;

    const CREATED_AT = 'created_at';

    protected function casts(): array
    {
        return [
            'fecha_operativa' => 'date',
            'fecha_apertura' => 'datetime',
            'fecha_cierre' => 'datetime',
        ];
    }

    public function aperturador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_apertura', 'id');
    }

    public function cerrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario_cierre', 'id');
    }

    public function groomings(): HasMany
    {
        return $this->hasMany(Grooming::class, 'id_jornada', 'id_jornada');
    }
}
