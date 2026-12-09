<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo de estados del expediente comercial (14 etapas del reglamento CFCHM).
 * El código identifica el estado en la lógica de negocio; el orden define el avance.
 */
class Estado extends Model
{
    /**
     * Solo los códigos que la lógica de negocio referencia. Los datos de cada estado
     * (nombre, descripción, orden, área) viven en la tabla `estados`.
     */
    public const COTIZACION = 'COTIZACION';
    public const VERIFICACION_UAF = 'VERIFICACION_UAF';
    public const REUNION_OPERATIVA = 'REUNION_OPERATIVA';
    public const EN_ESPERA = 'EN_ESPERA';
    public const LIQUIDACION = 'LIQUIDACION';
    public const INFORME_INICIO = 'INFORME_INICIO';
    public const REVISION_LEGAL = 'REVISION_LEGAL';
    public const MONTAJE_DESMONTAJE = 'MONTAJE_DESMONTAJE';
    public const CONCLUIDO = 'CONCLUIDO';

    /** Etapas de Comercial en las que se registran depósitos y la Nota de Emisión de Factura que los remite. */
    public const ETAPAS_COBRO = [self::COTIZACION, self::EN_ESPERA];

    /**
     * Revisiones de UAF: qué etapa de cobro revisa cada una (sus depósitos y su nota de factura)
     * y a qué etapa de Comercial devuelve el expediente.
     */
    public const REVISIONES_UAF = [
        self::VERIFICACION_UAF => ['revisa' => self::COTIZACION, 'devuelve_a' => self::REUNION_OPERATIVA],
        self::LIQUIDACION => ['revisa' => self::EN_ESPERA, 'devuelve_a' => self::INFORME_INICIO],
    ];

    protected $table = 'estados';

    protected $fillable = ['orden', 'codigo', 'nombre', 'descripcion', 'activo'];

    protected $casts = [
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    /** Catálogo en memoria durante la petición: [codigo => Estado]. */
    private static ?array $cache = null;

    public function cotizaciones()
    {
        return $this->hasMany(Cotizacion::class);
    }

    public static function porCodigo(string $codigo): self
    {
        self::$cache ??= self::query()->get()->keyBy('codigo')->all();

        return self::$cache[$codigo]
            ?? throw new \DomainException("Estado de cotización no registrado: {$codigo}");
    }

    /** Código del estado con este id (el catálogo se carga una vez por petición). */
    public static function codigoDe(int $id): ?string
    {
        self::$cache ??= self::query()->get()->keyBy('codigo')->all();

        return collect(self::$cache)->firstWhere('id', $id)?->codigo;
    }

    public static function idDe(string $codigo): int
    {
        return self::porCodigo($codigo)->id;
    }

    public static function ordenDe(string $codigo): int
    {
        return self::porCodigo($codigo)->orden;
    }

    /** Ids de los estados cuyo orden es igual o posterior al del código dado. */
    public static function idsDesde(string $codigo): array
    {
        $orden = self::ordenDe($codigo);

        return collect(self::$cache)->filter(fn($e) => $e->orden >= $orden)->pluck('id')->values()->all();
    }

    /** Ids de los estados anteriores al código dado. */
    public static function idsAntesDe(string $codigo): array
    {
        $orden = self::ordenDe($codigo);

        return collect(self::$cache)->filter(fn($e) => $e->orden < $orden)->pluck('id')->values()->all();
    }

    public static function limpiarCache(): void
    {
        self::$cache = null;
    }
}
