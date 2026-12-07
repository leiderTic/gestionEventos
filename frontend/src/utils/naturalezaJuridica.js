/**
 * Naturalezas jurídicas: el catálogo vive en BD (GET cliente/naturalezas-juridicas → {id, codigo, nombre}).
 * Solo se nombran los códigos que usa la regla de selección por defecto.
 */
export const NATURALEZA = {
    PERSONA_NATURAL: 'PERSONA_NATURAL',
    COMERCIO: 'COMERCIO'
};

export const idNaturaleza = (catalogo, codigo) => catalogo.find((n) => n.codigo === codigo)?.id ?? null;
