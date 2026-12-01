/**
 * pdfPrinter.js
 * Utilidad institucional para imprimir documentos PDF y lienzos HTML en CFCHM.
 * 
 * Abre el diálogo de impresión nativo del navegador enfocado ÚNICAMENTE
 * en el documento generado (2 páginas oficiales), evitando imprimir modales,
 * formularios, barras laterales o elementos del sistema.
 */

/**
 * Imprime un Blob PDF a través de un iframe oculto.
 * 
 * @param {Blob} pdfBlob - Blob con los bytes del archivo PDF (application/pdf)
 * @param {string} tituloDocumento - Título que aparecerá en el encabezado de impresión
 * @returns {Promise<void>}
 */
export function imprimirPdfBlob(pdfBlob, tituloDocumento = 'Documento Institucional UCPP') {
    return new Promise((resolve, reject) => {
        try {
            const blobUrl = URL.createObjectURL(pdfBlob);
            const iframe = document.createElement('iframe');
            iframe.id = 'iframe-print-pdf-' + Date.now();
            
            // Posicionamiento fuera de pantalla para que no sea visible pero sí interactuable por el navegador
            iframe.style.position = 'fixed';
            iframe.style.left = '-9999px';
            iframe.style.top = '-9999px';
            iframe.style.width = '0px';
            iframe.style.height = '0px';
            iframe.style.border = 'none';
            iframe.style.opacity = '0';
            iframe.src = blobUrl;

            let terminado = false;
            const finalizar = () => {
                if (terminado) return;
                terminado = true;
                // Esperar un margen prudencial para que el diálogo de impresión del SO se procese
                setTimeout(() => {
                    try {
                        if (document.body.contains(iframe)) {
                            document.body.removeChild(iframe);
                        }
                        URL.revokeObjectURL(blobUrl);
                    } catch (_) {}
                }, 60000);
            };

            iframe.onload = () => {
                // Margen de 500ms necesario para que el plugin PDF interno de Chromium/Firefox renderice el blob
                setTimeout(() => {
                    try {
                        const tituloOriginal = document.title;
                        if (tituloDocumento) document.title = tituloDocumento;

                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();

                        setTimeout(() => {
                            if (tituloDocumento) document.title = tituloOriginal;
                            finalizar();
                            resolve();
                        }, 1000);
                    } catch (err) {
                        console.warn('iframe.contentWindow.print() en PDF falló o fue restringido, intentando fallback en ventana aislada:', err);
                        try {
                            const win = window.open(blobUrl, '_blank');
                            if (win) {
                                win.focus();
                                win.print();
                                finalizar();
                                resolve();
                            } else {
                                finalizar();
                                reject(err);
                            }
                        } catch (fallbackErr) {
                            finalizar();
                            reject(fallbackErr);
                        }
                    }
                }, 500);
            };

            document.body.appendChild(iframe);
        } catch (e) {
            reject(e);
        }
    });
}

/**
 * Fallback: Imprime el elemento DOM del lienzo en un iframe HTML aislado con formato Carta.
 * Garantiza que NUNCA se imprima la ventana del sistema (modales, botones o fondos).
 * 
 * @param {HTMLElement} element - Contenedor con las hojas físicas (#area-impresion-canvas)
 * @param {string} tituloDocumento - Título del documento
 */
export function imprimirLienzoHtmlAislado(element, tituloDocumento = 'Documento UCPP') {
    if (!element) return;

    const iframe = document.createElement('iframe');
    iframe.id = 'iframe-print-html-' + Date.now();
    iframe.style.position = 'fixed';
    iframe.style.left = '-9999px';
    iframe.style.top = '-9999px';
    iframe.style.width = '0px';
    iframe.style.height = '0px';
    iframe.style.border = 'none';

    document.body.appendChild(iframe);

    // Clonar las hojas de estilo del documento actual (Tailwind, fuentes Century Gothic, PrimeVue)
    const estilosHead = Array.from(document.querySelectorAll('link[rel="stylesheet"], style'))
        .map(el => el.outerHTML)
        .join('\n');

    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write(`
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>${tituloDocumento}</title>
            ${estilosHead}
            <style>
                @page {
                    size: letter portrait;
                    margin: 0;
                }
                html, body {
                    margin: 0 !important;
                    padding: 0 !important;
                    background: #ffffff !important;
                    font-family: 'Century Gothic', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
                .no-imprimir {
                    display: none !important;
                }
                .area-impresion-canvas {
                    transform: none !important;
                    gap: 0 !important;
                    padding: 0 !important;
                    margin: 0 !important;
                    display: block !important;
                    width: 100% !important;
                }
                .hoja-papel {
                    width: 215.9mm !important;
                    min-height: 279.4mm !important;
                    height: 279.4mm !important;
                    max-height: 279.4mm !important;
                    margin: 0 auto !important;
                    padding: 22mm 22mm 20mm 22mm !important;
                    box-shadow: none !important;
                    border: none !important;
                    page-break-after: always !important;
                    break-after: page !important;
                    overflow: hidden !important;
                    box-sizing: border-box !important;
                    position: relative !important;
                    display: flex !important;
                    flex-direction: column !important;
                    justify-content: space-between !important;
                    background: #ffffff !important;
                }
                .hoja-papel:last-child {
                    page-break-after: avoid !important;
                    break-after: avoid !important;
                }
            </style>
        </head>
        <body>
            <div class="area-impresion-canvas">
                ${element.innerHTML}
            </div>
        </body>
        </html>
    `);
    doc.close();

    const ejecutar = () => {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
        setTimeout(() => {
            try {
                if (document.body.contains(iframe)) {
                    document.body.removeChild(iframe);
                }
            } catch (_) {}
        }, 5000);
    };

    // Asegurar carga de imágenes antes de disparar print()
    if (doc.images.length === 0) {
        setTimeout(ejecutar, 300);
    } else {
        let cargadas = 0;
        const total = doc.images.length;
        const check = () => {
            cargadas++;
            if (cargadas >= total) ejecutar();
        };
        for (let i = 0; i < total; i++) {
            if (doc.images[i].complete) {
                check();
            } else {
                doc.images[i].onload = check;
                doc.images[i].onerror = check;
            }
        }
        setTimeout(ejecutar, 1200);
    }
}
