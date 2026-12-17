// Fases de ocupación de la cotización (premontaje, montaje, desmontaje, postmontaje). El catálogo y las
// reglas de orden viven en el backend (FaseOcupacion::validar); aquí solo se arman y se envían.

/** Fecha local como YYYY-MM-DD (sin pasar por UTC, que cambiaría el día). */
const aYmd = (fecha) => {
    if (!fecha) return null;
    if (typeof fecha === 'string') return fecha.substring(0, 10);
    const d = fecha instanceof Date ? fecha : new Date(fecha);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

/** YYYY-MM-DD → Date local (para el DatePicker). */
const aFecha = (ymd) => {
    if (!ymd) return null;
    const [a, m, d] = String(ymd).substring(0, 10).split('-').map(Number);
    return new Date(a, m - 1, d);
};

/** Una fila por fase del catálogo, con las fechas guardadas si las hay. */
export function filasFases(catalogo, guardadas = []) {
    return catalogo.map((fase) => {
        const g = guardadas.find((x) => Number(x.fase_ocupacion_id) === Number(fase.id));
        return { fase_ocupacion_id: fase.id, fecha_inicio: aFecha(g?.fecha_inicio), fecha_fin: aFecha(g?.fecha_fin) };
    });
}

/** Lo que se envía al backend (mismo orden de filas: los errores llegan como fases.N.campo). */
export function fasesPayload(filas) {
    return (filas || []).map((f) => ({ fase_ocupacion_id: f.fase_ocupacion_id, fecha_inicio: aYmd(f.fecha_inicio), fecha_fin: aYmd(f.fecha_fin) }));
}

/** ¿Ninguna fase está a medias? Cada una con sus dos fechas o vacía (para pedir la disponibilidad; las reglas las aplica el backend). */
export function fasesSinMedias(filas) {
    return (filas || []).every((f) => !f.fecha_inicio === !f.fecha_fin);
}

// Cómo se ve cada fase sobre la barra del calendario: la barra sigue verde o roja (reserva) y los días de la fase
// llevan rayado, un tono más claro y una franja inferior de color propio. Presentación solo aquí, por código.
const PRESENTACION_FASE = {
    PREMONTAJE: { tono: 'bg-white/45', banda: 'bg-sky-400' },
    MONTAJE: { tono: 'bg-white/25', banda: 'bg-amber-400' },
    DESMONTAJE: { tono: 'bg-white/25', banda: 'bg-violet-400' },
    POSTMONTAJE: { tono: 'bg-white/45', banda: 'bg-slate-300' }
};
// Días fuera del evento sin fase (día de margen "Sin fecha definida" o días entre dos fases)
const PRESENTACION_SIN_FASE = { tono: 'bg-white/35', banda: 'bg-surface-700' };
export const presentacionFase = (codigo) => PRESENTACION_FASE[codigo] || PRESENTACION_SIN_FASE;

/** Fase en que cae un día (YYYY-MM-DD) según los tramos del calendario, o null. */
export const tramoDelDia = (tramos, fechaIso) => (tramos || []).find((t) => fechaIso >= t.fecha_inicio && fechaIso <= t.fecha_fin) || null;

/** Solo los errores de fases de un 422 de Laravel ({ 'fases.0.fecha_inicio': [...] } → { clave: mensaje }). */
export function erroresDeFases(errors) {
    return Object.fromEntries(
        Object.entries(errors || {})
            .filter(([clave]) => clave === 'fases' || clave.startsWith('fases.'))
            .map(([clave, mensajes]) => [clave, Array.isArray(mensajes) ? mensajes[0] : mensajes])
    );
}
