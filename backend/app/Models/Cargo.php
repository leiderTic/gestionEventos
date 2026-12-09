<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de cargos institucionales. Las personas que firman (jefaturas, vía, remitente) son usuarios
 * con su cargo: ningún nombre ni cargo se escribe en el código ni en las plantillas.
 */
class Cargo extends Model
{
    protected $table = 'cargos';

    // Solo los cargos que una regla de firma referencia
    public const JEFE_UNIDAD = 'JEFE_UCFCHM';
    public const ENCARGADO_COMERCIALIZACION = 'ENCARGADO_COMERCIALIZACION';
    public const JEFE_UAF = 'JEFE_UAF';
    public const JEFE_SEGURIDAD = 'JEFE_SEGURIDAD';
    public const DIRECTOR_GENERAL = 'DIRECTOR_GENERAL';

    protected $fillable = ['codigo', 'nombre', 'orden', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Persona que ocupa hoy el cargo (el titular es el usuario que tiene asignado ese cargo).
     */
    public static function titular(string $codigo): ?User
    {
        return User::with('cargo')
            ->whereHas('cargo', fn($q) => $q->where('codigo', $codigo))
            ->orderBy('id')
            ->first();
    }
}
