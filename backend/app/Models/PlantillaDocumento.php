<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlantillaDocumento extends Model
{
    use HasFactory;

    protected $table = 'plantillas_documentos';

    protected $fillable = [
        'codigo',
        'titulo',
        'prefijo_cite',
        'formato_salida',
        'parametros_default',
        'contenido_estatico',
        'activo',
    ];

    protected $casts = [
        'parametros_default' => 'array',
        'contenido_estatico' => 'array',
        'activo' => 'boolean',
    ];

    /**
     * Condiciones de pago que cita la nota, tal como están en parametros_default de la plantilla
     * (se editan en el diseñador, independientes del catálogo tipos_pago). Servicios adicionales
     * guarda su cuenta de pago como cuenta_pago_*; la nota la usa como cuenta_anticipo_*.
     */
    public static function condicionesPago(array $params): array
    {
        return [
            'porcentaje_anticipo' => $params['porcentaje_anticipo'] ?? null,
            'porcentaje_saldo' => $params['porcentaje_saldo'] ?? null,
            'porcentaje_garantia' => $params['porcentaje_garantia'] ?? null,
            'plazo_saldo' => $params['plazo_saldo'] ?? null,
            'cuenta_anticipo_banco' => $params['cuenta_anticipo_banco'] ?? null,
            'cuenta_anticipo_numero' => $params['cuenta_anticipo_numero'] ?? null,
            'cuenta_anticipo_titular' => $params['cuenta_anticipo_titular'] ?? null,
            // Pago total (Servicios Adicionales): cada plantilla cita sus propias claves
            'porcentaje_pago_total' => $params['porcentaje_pago_total'] ?? null,
            'cuenta_pago_banco' => $params['cuenta_pago_banco'] ?? null,
            'cuenta_pago_numero' => $params['cuenta_pago_numero'] ?? null,
            'cuenta_pago_titular' => $params['cuenta_pago_titular'] ?? null,
            'cuenta_garantia_banco' => $params['cuenta_garantia_banco'] ?? null,
            'cuenta_garantia_numero' => $params['cuenta_garantia_numero'] ?? null,
            'cuenta_garantia_titular' => $params['cuenta_garantia_titular'] ?? null,
        ];
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(CotizacionDocumento::class, 'plantilla_id');
    }
}
