/**
 * formSanitizer.js
 * Utilidad oficial institucional para la sanitización, tipado y limpieza de formularios en CFCHM.
 * 
 * Garantiza que:
 * 1. Todas las cadenas se limpien de espacios accidentales al inicio y al final (trim).
 * 2. Se colapsen espacios múltiples accidentales internos si es necesario.
 * 3. Se asegure el tipo de dato correcto (number, date, boolean, string) antes de enviar a la API.
 */

/**
 * Limpia una cadena eliminando espacios al inicio y al final.
 * Si se especifica colapsarInternos, reduce múltiples espacios continuos a uno solo.
 * 
 * @param {any} val - Valor a limpiar
 * @param {boolean} colapsarInternos - Si es true, reemplaza '  ' por ' '
 * @returns {any}
 */
export function trimCadena(val, colapsarInternos = false) {
    if (typeof val !== 'string') return val;
    let limpio = val.trim();
    if (colapsarInternos) {
        limpio = limpio.replace(/\s+/g, ' ');
    }
    return limpio;
}

/**
 * Sanitiza recursivamente un objeto payload completo antes de enviarlo a la API.
 * - Limpia cadenas con trim().
 * - Preserva instancias de Date, File, FormData, Blob o null.
 * - Procesa arrays y objetos anidados.
 * 
 * @param {any} data - Objeto o array con los datos del formulario
 * @returns {any}
 */
export function sanitizarPayload(data) {
    if (data === null || data === undefined) return data;

    if (typeof data === 'string') {
        return data.trim();
    }

    if (typeof data === 'number' || typeof data === 'boolean') {
        return data;
    }

    if (data instanceof Date || data instanceof File || data instanceof Blob || data instanceof FormData) {
        return data;
    }

    if (Array.isArray(data)) {
        return data.map(item => sanitizarPayload(item));
    }

    if (typeof data === 'object') {
        const resultado = {};
        for (const [key, value] of Object.entries(data)) {
            resultado[key] = sanitizarPayload(value);
        }
        return resultado;
    }

    return data;
}

/**
 * Formatea un CITE o código institucional eliminando espacios y convirtiéndolo a mayúsculas.
 * Ej: '  ucpfcm / 123  ' -> 'UCPFCM / 123'
 * 
 * @param {string} cite 
 * @returns {string}
 */
export function normalizarCodigoCite(cite) {
    if (!cite) return '';
    return String(cite).trim().toUpperCase().replace(/\s+/g, ' ');
}

/**
 * Convierte un valor a número seguro o null si es inválido/vacío.
 * 
 * @param {any} val 
 * @returns {number|null}
 */
export function parseNumeroSeguro(val) {
    if (val === null || val === undefined || val === '') return null;
    const num = Number(val);
    return isNaN(num) ? null : num;
}

export default {
    trimCadena,
    sanitizarPayload,
    normalizarCodigoCite,
    parseNumeroSeguro
};
