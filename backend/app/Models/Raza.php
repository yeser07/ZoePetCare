<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Raza extends Model
{
    use SoftDeletes;
    protected $table = 'razas';

    protected $primaryKey = 'id_raza';

    public $timestamps = false;

    protected $fillable = ['id_especie', 'nombre_raza'];

    public function especie(): BelongsTo
    {
        return $this->belongsTo(Especie::class, 'id_especie', 'id_especie');
    }
}
