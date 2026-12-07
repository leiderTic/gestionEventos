<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de tipos de pago: porcentajes, plazos y cuenta de depósito viven aquí, no en el código.
 * El anticipo es la primera cuota del arrendamiento (porcentaje_minimo_inicial).
 */
class TipoPago extends Model
{
    protected $table = 'tipos_pago';

    // Solo los códigos que usa una regla de negocio
    public const ARRENDAMIENTO = 'ARRENDAMIENTO';
    public const GARANTIA = 'GARANTIA';

    protected $fillable = [
        'codigo', 'nombre', 'porcentaje_requerido', 'porcentaje_minimo_inicial',
        'cubre_precio', 'permite_parcial', 'dias_limite_antes_evento', 'cuenta_bancaria_id', 'orden', 'activo',
    ];

    protected $casts = [
        'porcentaje_requerido' => 'float',
        'porcentaje_minimo_inicial' => 'float',
        'cubre_precio' => 'boolean',
        'permite_parcial' => 'boolean',
        'dias_limite_antes_evento' => 'integer',
        'activo' => 'boolean',
    ];

    protected $with = ['cuentaBancaria.banco'];

    /** @var array<string, self> */
    private static array $cache = [];

    public static function porCodigo(string $codigo): self
    {
        return self::$cache[$codigo] ??= self::where('codigo', $codigo)->firstOrFail();
    }

    public function cuentaBancaria()
    {
        return $this->belongsTo(CuentaBancaria::class);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }
}
