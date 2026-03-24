<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultaArchivo extends Model
{
    protected $table = 'consultas_archivos';

    protected $primaryKey = 'id_archivo';

    public $timestamps = false;

    protected $fillable = [
        'id_consulta',
        'ruta_archivo',
        'created_at',
    ];

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class, 'id_consulta', 'id_consulta');
    }
}
