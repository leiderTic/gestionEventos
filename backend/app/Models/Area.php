<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de unidades institucionales a las que pertenece cada usuario.
 */
class Area extends Model
{
    protected $table = 'areas';

    protected $fillable = ['codigo', 'nombre', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function usuarios()
    {
        return $this->hasMany(User::class);
    }
}
