<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Model
{
    use SoftDeletes;

    protected $table = 'clientes';

    protected $primaryKey = 'id_cliente';

    public $timestamps = false;

    protected $hidden = [
        'deleted_at',
    ];

    protected $fillable = [
        'nombre',
        'apellido',
        'telefono',
        'correo',
        'direccion',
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
        static::creating(function (Cliente $model) {
            if (empty($model->created_at)) {
                $model->created_at = now();
            }
            if (! isset($model->activo)) {
                $model->activo = true;
            }
        });
    }

    public function mascotas(): HasMany
    {
        return $this->hasMany(Mascota::class, 'id_cliente', 'id_cliente');
    }
}
