<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Especie extends Model
{
    use SoftDeletes;
    protected $table = 'especies';

    protected $primaryKey = 'id_especie';

    public $timestamps = false;

    protected $fillable = ['nombre_especie'];

    public function razas(): HasMany
    {
        return $this->hasMany(Raza::class, 'id_especie', 'id_especie');
    }
}
