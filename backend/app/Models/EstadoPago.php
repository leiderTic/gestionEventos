<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de estados del pago. Nombre y orden viven en BD; las reglas usan el código.
 */
class EstadoPago extends Model
{
    protected $table = 'estados_pago';

    public const PENDIENTE = 'PENDIENTE';
    public const VERIFICADO = 'VERIFICADO';
    public const RECHAZADO = 'RECHAZADO';

    protected $fillable = ['codigo', 'nombre', 'orden', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    /** @var array<string, int> */
    private static array $ids = [];

    public static function id(string $codigo): int
    {
        return self::$ids[$codigo] ??= (int) self::where('codigo', $codigo)->value('id')
            ?: throw new \RuntimeException("Estado de pago no registrado: {$codigo}");
    }
}
