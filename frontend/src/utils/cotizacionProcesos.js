/**
 * Helpers del expediente comercial CFCHM: estado vigente (catálogo `estados` vía API),
 * presentación visual por estado y formateadores.
 */

import { useEstadosStore } from '@/stores/estados';

/**
 * Solo los códigos de la tabla `estados` que la lógica de la interfaz referencia.
 * Nombre, descripción, orden y área responsable provienen siempre de la API.
 */
export const ESTADO = {
    COTIZACION: 'COTIZACION',
    VERIFICACION_UAF: 'VERIFICACION_UAF',
    REUNION_OPERATIVA: 'REUNION_OPERATIVA',
    EN_ESPERA: 'EN_ESPERA',
    LIQUIDACION: 'LIQUIDACION',
    INFORME_INICIO: 'INFORME_INICIO',
    REVISION_LEGAL: 'REVISION_LEGAL',
    MONTAJE_DESMONTAJE: 'MONTAJE_DESMONTAJE',
    CONCLUIDO: 'CONCLUIDO'
};

/**
 * Revisiones de UAF (misma regla que `Estado::REVISIONES_UAF`): la etapa de cobro de Comercial cuyos
 * depósitos y nota de factura revisa cada una, y la etapa a la que devuelve el expediente.
 */
export const REVISIONES_UAF = {
    [ESTADO.VERIFICACION_UAF]: { revisa: ESTADO.COTIZACION, devuelveA: ESTADO.REUNION_OPERATIVA },
    [ESTADO.LIQUIDACION]: { revisa: ESTADO.EN_ESPERA, devuelveA: ESTADO.INFORME_INICIO }
};

/**
 * Presentación visual por estado (solo frontend).
 * warn = trámite a cargo de Comercial · info = revisión de área de control (UAF / Legal)
 * primary = evento en ejecución · success = concluido.
 */
const PRESENTACION_ESTADOS = {
    COTIZACION: { severity: 'warn', icon: 'pi pi-file-edit' },
    VERIFICACION_UAF: { severity: 'info', icon: 'pi pi-receipt' },
    REUNION_OPERATIVA: { severity: 'warn', icon: 'pi pi-calendar' },
    EN_ESPERA: { severity: 'warn', icon: 'pi pi-hourglass' },
    LIQUIDACION: { severity: 'info', icon: 'pi pi-wallet' },
    INFORME_INICIO: { severity: 'warn', icon: 'pi pi-file' },
    REVISION_LEGAL: { severity: 'info', icon: 'pi pi-shield' },
    MONTAJE_DESMONTAJE: { severity: 'warn', icon: 'pi pi-wrench' },
    CONCLUIDO: { severity: 'success', icon: 'pi pi-check-circle' }
};

const PRESENTACION_DEFECTO = { severity: 'secondary', icon: 'pi pi-circle' };

/** Estado vigente de la cotización listo para mostrar (datos de la API + presentación). */
export function obtenerEstado(cotizacion) {
    const estado = cotizacion?.estado;
    return {
        codigo: estado?.codigo ?? null,
        orden: estado?.orden ?? null,
        label: estado?.nombre ?? 'Sin estado',
        descripcion: estado?.descripcion ?? '',
        ...(PRESENTACION_ESTADOS[estado?.codigo] || PRESENTACION_DEFECTO)
    };
}

/** Presentación de un estado del catálogo por su código. */
export function presentacionEstado(codigo) {
    return PRESENTACION_ESTADOS[codigo] || PRESENTACION_DEFECTO;
}

/** Id del estado del catálogo con este código (para cruzar con `estado_id` / `etapa_id` de documentos y pagos). */
export function idEstado(codigo) {
    return useEstadosStore().porCodigo[codigo]?.id ?? null;
}

/** Documento de un tipo registrado en una etapa (un tipo puede repetirse en otra etapa, p. ej. la Emisión de Factura). */
export function documentoDeEtapa(cotizacion, codigoTipo, etapa) {
    const id = idEstado(etapa);
    return (cotizacion?.documentos || []).find((d) => d.codigo_tipo === codigoTipo && Number(d.estado_id) === Number(id)) || null;
}

/** Depósitos registrados en una etapa de cobro. */
export function pagosDeEtapa(cotizacion, etapa) {
    const id = idEstado(etapa);
    return (cotizacion?.pagos || []).filter((p) => Number(p.etapa_id) === Number(id));
}

/** ¿La cotización está exactamente en este estado? */
export function enEstado(cotizacion, codigo) {
    return cotizacion?.estado?.codigo === codigo;
}

/** ¿La cotización ya llegó a este estado o lo superó? (según el orden del catálogo) */
export function alcanzoEstado(cotizacion, codigo) {
    const ordenObjetivo = useEstadosStore().porCodigo[codigo]?.orden;
    const ordenActual = cotizacion?.estado?.orden;
    return ordenObjetivo != null && ordenActual != null && ordenActual >= ordenObjetivo;
}

/** Códigos del catálogo `estados_pago` que usan las reglas; el nombre viene de la API (`pago.estado.nombre`). */
export const ESTADO_PAGO = {
    PENDIENTE: 'PENDIENTE',
    VERIFICADO: 'VERIFICADO',
    RECHAZADO: 'RECHAZADO'
};

const PRESENTACION_ESTADOS_PAGO = {
    PENDIENTE: { severity: 'warn', icon: 'pi pi-clock' },
    VERIFICADO: { severity: 'success', icon: 'pi pi-check-circle' },
    RECHAZADO: { severity: 'danger', icon: 'pi pi-times-circle' }
};

export const pagoEn = (pago, codigo) => pago?.estado?.codigo === codigo;

/** Etiqueta (desde BD), severity e ícono del estado de un pago. */
export const presentacionEstadoPago = (pago) => ({
    label: pago?.estado?.nombre ?? '',
    ...(PRESENTACION_ESTADOS_PAGO[pago?.estado?.codigo] || PRESENTACION_DEFECTO)
});

/**
 * Presentación de los resultados de la Verificación de Habilitación (catálogo `resultados_habilitacion`).
 * Nombre, texto y reglas (permite_avanzar, requiere_justificacion) vienen de la API.
 */
const PRESENTACION_RESULTADOS_HABILITACION = {
    HABILITADO: { severity: 'success', icon: 'pi pi-check-circle' },
    INHABILITADO: { severity: 'danger', icon: 'pi pi-ban' },
    OBSERVADO: { severity: 'warn', icon: 'pi pi-exclamation-circle' }
};

export const presentacionResultadoHabilitacion = (codigo) => PRESENTACION_RESULTADOS_HABILITACION[codigo] || PRESENTACION_DEFECTO;

/** Filtra por código de estado; sin código devuelve todas. */
export function filtrarPorEstado(cotizaciones = [], codigo = null) {
    if (!codigo) return cotizaciones;
    return cotizaciones.filter((c) => enEstado(c, codigo));
}

/**
 * Pagos de la cotización según el catálogo `tipos_pago` (sin códigos escritos):
 * el anticipo es el primer pago no rechazado del tipo que cubre el precio; la garantía, del que no lo cubre
 * (ambos de la reserva, registrados en Cotización).
 */
function primerPagoVigente(cotizacion, cubrePrecio) {
    // Los de la reserva (Cotización); los de En espera tienen su propia sección
    return pagosDeEtapa(cotizacion, ESTADO.COTIZACION)
        .filter((p) => Boolean(p.tipo_pago?.cubre_precio) === cubrePrecio && !pagoEn(p, ESTADO_PAGO.RECHAZADO))
        .sort((a, b) => a.nro_cuota - b.nro_cuota)[0] || null;
}

export const pagoAnticipo = (cotizacion) => primerPagoVigente(cotizacion, true);
export const pagoGarantia = (cotizacion) => primerPagoVigente(cotizacion, false);

export function sumarMonto(cotizaciones = []) {
    return cotizaciones.reduce((acc, c) => acc + Number(c.monto_total || 0), 0);
}

export function formatMoneda(valor, decimales = 2) {
    return Number(valor || 0).toLocaleString('es-BO', {
        minimumFractionDigits: decimales,
        maximumFractionDigits: decimales
    });
}

export function formatMonedaCompacta(valor) {
    const num = Number(valor || 0);
    return num.toLocaleString('es-BO', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2
    });
}

export function formatFechaCorta(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    date.setMinutes(date.getMinutes() + date.getTimezoneOffset());
    return date
        .toLocaleDateString('es-ES', { day: '2-digit', month: 'short', year: 'numeric' })
        .replace('.', '');
}

export function calcularDiasEvento(ini, fin) {
    if (!ini || !fin) return 0;
    const start = new Date(ini);
    const end = new Date(fin);
    const diffTime = Math.abs(end - start);
    return Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
}

export function obtenerNombreClientePrincipal(cotizacion) {
    if (!cotizacion?.clientes || cotizacion.clientes.length === 0) {
        return cotizacion?.descripcion || 'Sin cliente asignado';
    }
    const inst = cotizacion.clientes.find((c) => c.tipo_cliente_id === 1);
    const perso = cotizacion.clientes.find((c) => c.tipo_cliente_id === 2);
    return inst ? inst.nombre : perso ? perso.nombre : 'S/N';
}

export function obtenerNombreContactoSecundario(cotizacion) {
    if (!cotizacion?.clientes || cotizacion.clientes.length === 0) return null;
    const inst = cotizacion.clientes.find((c) => c.tipo_cliente_id === 1);
    const perso = cotizacion.clientes.find((c) => c.tipo_cliente_id === 2);
    if (inst && perso) return perso.nombre;
    if (!inst && perso && perso.ci_nit) return `CI/NIT ${perso.ci_nit}`;
    return null;
}

export function obtenerNombresEspacios(cotizacion) {
    if (!cotizacion?.tarifas || cotizacion.tarifas.length === 0) return [];
    return [...new Set(cotizacion.tarifas.map((t) => t.espacio?.nombre).filter(Boolean))];
}
