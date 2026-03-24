<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receta extends Model
{
    protected $table = 'recetas';

    protected $primaryKey = 'id_receta';

    public $timestamps = false;

    protected $fillable = [
        'id_consulta',
        'indicaciones_generales',
        'created_at',
    ];

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class, 'id_consulta', 'id_consulta');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleReceta::class, 'id_receta', 'id_receta');
    }
}
