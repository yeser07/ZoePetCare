<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleReceta extends Model
{
    protected $table = 'detalle_receta';

    protected $primaryKey = 'id_detalle_receta';

    public $timestamps = false;

    protected $fillable = [
        'id_receta',
        'medicamento',
        'dosis',
        'frecuencia',
        'duracion',
        'created_at',
    ];

    public function receta(): BelongsTo
    {
        return $this->belongsTo(Receta::class, 'id_receta', 'id_receta');
    }
}
