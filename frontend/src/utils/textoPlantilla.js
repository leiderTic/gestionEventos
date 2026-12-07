/**
 * Textos estáticos de plantilla (contenido_estatico) con marcas mínimas, editables en el diseñador:
 *   {clave}     dato del documento (se resalta en el diseñador)
 *   **texto**   negrita
 *   [ ... ]     tramo opcional: se omite si algún dato que contiene está vacío
 *   salto de línea (Enter) se respeta
 *
 * Devuelve tramos [{ salto }] o [{ negrita, partes: [{ texto, variable }] }] para DocumentoTextoPlantilla.vue.
 */
const valorDe = (datos, clave) => {
    const v = datos?.[clave];
    return v === null || v === undefined ? '' : String(v);
};

export function segmentarTextoPlantilla(texto, datos) {
    if (!texto) return [];

    const resuelto = String(texto)
        .replace(/\r\n/g, '\n')
        .replace(/\[([^[\]]*)\]/g, (_, interior) => {
            const claves = [...interior.matchAll(/\{([a-z0-9_]+)\}/g)].map((m) => m[1]);
            return claves.every((c) => valorDe(datos, c) !== '') ? interior : '';
        });

    const tramos = [];
    let negrita = false;
    const agregar = (parte) => {
        const ultimo = tramos[tramos.length - 1];
        if (ultimo && !ultimo.salto && ultimo.negrita === negrita) ultimo.partes.push(parte);
        else tramos.push({ negrita, partes: [parte] });
    };

    for (const token of resuelto.split(/(\*\*|\{[a-z0-9_]+\}|\n)/)) {
        if (!token) continue;
        if (token === '**') negrita = !negrita;
        else if (token === '\n') tramos.push({ salto: true });
        else if (/^\{[a-z0-9_]+\}$/.test(token)) agregar({ texto: valorDe(datos, token.slice(1, -1)), variable: true });
        else agregar({ texto: token, variable: false });
    }
    return tramos;
}

/** Datos derivados que ofrecen los textos de las notas de respuesta, además de los del documento. */
export const datosDerivadosNota = (datos) => ({
    // "del" antes de la fecha solo cuando el texto de fechas no lo trae ("del 15 al 18…" vs "27 de diciembre…")
    prefijo_del: String(datos?.fechas_evento_texto || '').toLowerCase().startsWith('del ') ? '' : 'del ',
    // Glosas de depósito ("SERVICIOS ADICIONALES – NOMBRE DEL EVENTO")
    evento_nombre_mayusculas: String(datos?.evento_nombre || '').toLocaleUpperCase('es')
});

function numeroALetras(num) {
    const unidades = ['', 'un', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez',
        'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve'];
    const decenas = ['', '', 'veinte', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];

    const n = Math.floor(num);
    if (n <= 0) return 'cero';
    if (n < 20) return unidades[n];
    if (n === 20) return 'veinte';
    if (n === 21) return 'veintiún';
    if (n < 30) return 'veinti' + ({ 2: 'dós', 3: 'trés', 6: 'séis' }[n - 20] || unidades[n - 20]);
    if (n < 100) {
        const dec = Math.floor(n / 10);
        const uni = n % 10;
        if (uni === 0) return decenas[dec];
        if (uni === 1) return `${decenas[dec]} y un`;
        return `${decenas[dec]} y ${unidades[uni]}`;
    }
    return String(n);
}

/** Plazo en días hábiles con su literal institucional: 3 → "tres (3) días hábiles". */
export function plazoDiasHabiles(dias) {
    const n = Number(dias);
    if (!n || n <= 0) return '';
    return `${numeroALetras(n)} (${n}) ${n === 1 ? 'día hábil' : 'días hábiles'}`;
}

/** Datos que pueden citar los textos de las notas de respuesta (ayuda del diseñador). */
export const VARIABLES_NOTA_RESPUESTA = [
    { clave: 'evento_nombre', descripcion: 'Nombre del evento' },
    { clave: 'evento_nombre_mayusculas', descripcion: 'Nombre del evento en mayúsculas (glosas)' },
    { clave: 'del_texto', descripcion: 'Fecha de la solicitud' },
    { clave: 'prefijo_del', descripcion: '"del " si la fecha del evento no lo trae' },
    { clave: 'fechas_evento_texto', descripcion: 'Fecha(s) del evento' },
    { clave: 'fecha_montaje_texto', descripcion: 'Fecha de montaje' },
    { clave: 'fecha_desmontaje_texto', descripcion: 'Fecha de desmontaje' },
    { clave: 'espacios_texto', descripcion: 'Espacios o servicios cotizados' },
    { clave: 'plazo', descripcion: 'Plazo para formalizar (en letras)' },
    { clave: 'plazo_saldo', descripcion: 'Plazo del saldo (pestaña Cuentas)' },
    { clave: 'porcentaje_anticipo', descripcion: '% de anticipo' },
    { clave: 'porcentaje_saldo', descripcion: '% de saldo' },
    { clave: 'porcentaje_garantia', descripcion: '% de garantía' },
    { clave: 'cuenta_anticipo_banco', descripcion: 'Banco de la cuenta de anticipo y saldo' },
    { clave: 'cuenta_anticipo_numero', descripcion: 'N° de la cuenta de anticipo y saldo' },
    { clave: 'cuenta_anticipo_titular', descripcion: 'Titular de la cuenta de anticipo y saldo' },
    { clave: 'porcentaje_pago_total', descripcion: '% de pago total (Servicios)' },
    { clave: 'cuenta_pago_banco', descripcion: 'Banco de la cuenta de pago total (Servicios)' },
    { clave: 'cuenta_pago_numero', descripcion: 'N° de la cuenta de pago total (Servicios)' },
    { clave: 'cuenta_pago_titular', descripcion: 'Titular de la cuenta de pago total (Servicios)' },
    { clave: 'cuenta_garantia_banco', descripcion: 'Banco de la cuenta de garantía' },
    { clave: 'cuenta_garantia_numero', descripcion: 'N° de la cuenta de garantía' },
    { clave: 'cuenta_garantia_titular', descripcion: 'Titular de la cuenta de garantía' }
];
