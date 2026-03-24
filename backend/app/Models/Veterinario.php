<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Veterinario extends Model
{
    use SoftDeletes;

    protected $table = 'veterinarios';

    protected $primaryKey = 'id_veterinario';

    public $timestamps = false;

    protected $hidden = [
        'deleted_at',
    ];

    protected $fillable = [
        'nombre',
        'apellido',
        'numero_licencia',
        'activo',
    ];

    const CREATED_AT = 'created_at';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Veterinario $model) {
            if (empty($model->created_at)) {
                $model->created_at = now();
            }
            if (! isset($model->activo)) {
                $model->activo = true;
            }
        });
    }
}
