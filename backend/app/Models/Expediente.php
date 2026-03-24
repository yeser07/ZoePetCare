<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expediente extends Model
{
    protected $table = 'expedientes';

    protected $primaryKey = 'id_expediente';

    const CREATED_AT = null;

    protected $fillable = [
        'id_mascota',
        'alergias',
        'notas_cronicas',
    ];

    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class, 'id_mascota', 'id_mascota');
    }

    public function timeline(): HasMany
    {
        return $this->hasMany(DetalleExpediente::class, 'id_expediente', 'id_expediente');
    }
}
