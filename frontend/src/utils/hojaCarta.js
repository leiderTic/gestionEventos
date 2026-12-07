/**
 * Hoja base de todos los documentos (carta), en cm. Es lo único común a todas las plantillas: sus márgenes son
 * los de las notas. Una plantilla puede definir los suyos en contenido_estatico.margenes (p. ej. el Acta).
 */
export const HOJA_CARTA = { ancho: 21.59, alto: 27.9 };

// "encabezado": distancia del borde superior de la hoja a los logos
export const MARGENES_BASE = { superior: 3.76, inferior: 3.35, izquierdo: 2.55, derecho: 2.55, encabezado: 0.91 };

// Alto útil (px del navegador) calibrado para que el salto de página coincida con DomPDF en la hoja base
export const ALTURA_UTIL_BASE_PX = 695;
