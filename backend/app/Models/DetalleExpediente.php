<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleExpediente extends Model
{
    protected $table = 'detalle_expediente';

    protected $primaryKey = 'id_registro';

    public $timestamps = false;

    protected $fillable = [
        'id_expediente',
        'tipo_evento',
        'referencia_id',
        'resumen_evento',
        'fecha_evento',
    ];

    protected function casts(): array
    {
        return [
            'fecha_evento' => 'datetime',
        ];
    }

    public function expediente(): BelongsTo
    {
        return $this->belongsTo(Expediente::class, 'id_expediente', 'id_expediente');
    }
}
