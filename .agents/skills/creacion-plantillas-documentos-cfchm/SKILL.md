---
name: creacion-plantillas-documentos-cfchm
description: >-
  Estándar oficial y flujo de creación de plantillas de documentos institucionales, cartas, cotizaciones y respuestas en CFCHM (diseño en el canvas Vue 3, DomPDF solo imprime el HTML).
  Úsalo obligatoriamente al crear, registrar, modificar o calibrar plantillas de documentos, el diseñador (Studio), el canvas de documentos y la impresión PDF.
---

# Estándar Oficial de Creación de Plantillas de Documentos CFCHM

Este estándar define la arquitectura, geometría física y datos de las plantillas. Principio rector: **todo el diseño del documento se hace en el frontend (canvas); el backend recibe el HTML y DomPDF solo lo imprime.** Vista previa, descarga e impresión son el mismo HTML.

---

## 1. Arquitectura de 4 Capas de una Plantilla

```
┌────────────────────────────────────────────────────────┐
│ 1. Base de Datos: plantillas_documentos                │
│    (tipo_estructura, textos estáticos, parámetros)     │
├────────────────────────────────────────────────────────┤
│ 2. Canvas: DocumentoHojaCanvas.vue + BloqueItem.vue    │
│    (bloques, paginación, hoja carta: ÚNICO diseño)     │
├────────────────────────────────────────────────────────┤
│ 3. Impresión: POST plantillas-documentos/html-a-pdf    │
│    (DomPDF imprime el HTML recibido, sin Blade)        │
│    o html-a-docx si formato_salida = docx (PhpWord)    │
├────────────────────────────────────────────────────────┤
│ 4. Diseñador: PlantillaDocumentoStudio.vue             │
│    (edita lo estático; vista previa en el cliente)     │
└────────────────────────────────────────────────────────┘
```

### 1.1 Plantilla base vs. lo propio de cada tipo de documento

**La plantilla base es solo la hoja:** lo único común a todos los documentos, que vive en el código del canvas (`DocumentoHojaCanvas.vue`). Sus márgenes son el valor por defecto; una plantilla solo los reemplaza si su formato oficial trae otros (`EditorMargenesHoja.vue` en la pestaña Membrete):

| Base (canvas, igual para todos) | Propio de cada plantilla (`contenido_estatico`, editable en el diseñador) |
| :--- | :--- |
| Hoja carta 21,59 × 27,94 cm y sus márgenes por defecto (3,76 / 3,35 / 2,55 / 2,55 cm, `utils/hojaCarta.js`) | Logo del encabezado (`logo_url`), logos a la derecha del principal (`logos_adicionales`, lista ordenada; todos a 0,9 cm de alto, p. ej. el Acta: Ministerio + UCPP + Campo Ferial) |
| Paginación en el cliente (umbral 695 px) y numerador `Página X de Y` | Márgenes propios (`margenes`: `superior`, `inferior`, `izquierdo`, `derecho`, `encabezado` en cm), solo si su formato oficial los trae |
| Tamaño de los logos del encabezado | Marca de agua: mostrarla o no, imagen y opacidad (`mostrar_fondo_agua`, `fondo_agua_url`, `fondo_agua_opacidad`) |
| Posición de encabezado, cuerpo y pie dentro de la hoja | Pie de página: mostrarlo o no y sus imágenes (`mostrar_pie_pagina`, `pie_logo_izquierdo_url`, `pie_logo_derecho_url`) |
| Tipografía Century Gothic 11 pt | Textos, párrafos, fórmulas de cierre, adjuntos y la estructura según `tipo_estructura` |

* **La marca de agua es la base por defecto, no una imposición:** una plantilla nueva nace con el escudo al 25 %, y cada tipo puede apagarlo o cambiarlo (el Acta no lo usa).
* **Cero imágenes por defecto en el canvas ni en los modales:** si la plantilla no trae una imagen, no se dibuja (`v-if`). Los valores iniciales de una plantilla nueva viven solo en el diseñador (`LOGO_OFICIAL_DEFAULT`, `FONDO_AGUA_DEFAULT`, `PIE_IZQUIERDO_DEFAULT`, `PIE_DERECHO_DEFAULT`, en la creación) y en el seeder. Los modales tampoco fuerzan banderas de la hoja (`doble_logo`, `mostrar_pie_pagina`…): las toman de la plantilla.
* **Diseñador:** pestaña de membrete con logo, marca de agua y pie de página; cada imagen del pie se edita con `components/plantillas/EditorImagenPlantilla.vue` (subir a `plantillas-documentos/upload-imagen` con `tipo` `logo|fondo_agua|pie`, o quitar).
* **Algo nuevo y común a todas las hojas** (p. ej. otra imagen fija): se agrega como clave de `contenido_estatico` con migración de datos que copia el valor vigente a todas las plantillas, no como imagen escrita en el canvas.

### 1.2 Acta de Reunión Operativa (formato oficial 6)

* **Su plantilla guarda todo lo fijo de toda acta** y solo se edita en el diseñador (pestañas Membrete y Hoja, Información General, Agenda, Condiciones y Firmas; `components/plantillas/EditorActaReunion.vue`): `margenes` del Word (1,75 / 1,27 / 1,27 / 1,27 cm, logos a 0,45 cm), `titulo_superior`, `subtitulo_documento`, `lugar_default`, `titulo_info_general` + `filas_info_general` (`codigo`, `etiqueta`), `titulo_agenda` + `temas_agenda` (`texto` con marcas; definiciones fijas del acta, el formulario no las anota), `titulo_condiciones` + `actividades_condiciones` (`codigo`, `nombre`), `nota_horarios`, `titulo_firmas_organizador`, `titulo_firmas_cfcm`.
* **Los `codigo` (rótulos y actividades) son llaves de las reglas de precarga** del formulario (p. ej. `MONTAJE` toma la fecha de montaje); el diseñador edita el texto, nunca el código. Una actividad nueva nace con `codigo` nulo (no se precarga). Los temas no llevan código.
* **Encabezados de columna** de sus tablas (N°, DETALLE, ACTIVIDAD, FECHA, NOMBRE, FIRMA…) son estructura del canvas, igual que sus columnas.
* **Impresión:** 10 pt, celdas sin relleno vertical como el Word; cada bloque lleva `class="acta-bloque"` y el CSS del PDF ajusta su interlineado (1.1 → 0.98). Con márgenes propios el alto útil se escala desde la calibración base menos un margen de seguridad (`MARGEN_SEGURIDAD_CM`). En tablas con `table-layout: fixed` el título de sección va en tabla aparte: la primera fila define el ancho de las columnas.
* **Firmas:** cada tabla dibuja una fila por asistente, por su cuenta (mínimo una para firmar a mano). La primera la precarga el backend (contacto del cliente / autor del acta); las demás se eligen de un combo (contactos de la institución / personal activo). Ninguna se escribe a mano.
* **Cabecera de logos** (`logos_adicionales`, hoy solo el Acta): 0,9 cm de alto para no tocar el cuerpo con el margen superior de 1,75 cm.
* **Filas de tabla partidas entre hojas:** las filas del acta solo dibujan bordes izquierdo, derecho e inferior; el canvas pasa `primero-de-hoja` a `DocumentoBloqueItem` y el primer bloque de cada hoja cierra su borde superior (`BLOQUES_ACTA_SIN_BORDE_SUPERIOR`).
* **Calibrado contra el PDF del Word (formato 6):** información general N° 6 % / rótulo 26 % / dato 68 %; agenda N° 6 % centrado verticalmente; condiciones ACTIVIDAD 51 %, FECHA 15 %, horarios 17 % c/u; firmas NOMBRE 27 %, CARGO-ENTIDAD 23 %, TELÉFONO 18 %, FIRMA 32 % con filas de 1,3 cm (espacio para firmar); "(*) HORARIOS APROXIMADOS" a 7 pt sin negrita. Las filas del Word que están vacías para escribir a mano no se copian: aquí el dato viene del formulario. El número de hojas depende de lo que se llene; lo que se verifica es que el navegador y DomPDF cuenten las mismas hojas y que ningún título quede solo al pie.

* **Dinámico vs. estático:** lo que cambia en cada documento (destinatario, fechas, evento, CITE, H.R.) se captura en el formulario de emisión (`ModalRespuestaArrendamiento.vue`, `ModalEmisionFactura.vue`, `ModalVerificacionHabilitacion.vue`, `ModalActaReunionOperativa.vue`). Lo estático se guarda en la plantilla y se edita en el diseñador. **Sin datos de ejemplo ni valores de respaldo en el código.**
* **Documento guardado:** el modal envía `html_canvas` al guardar y se congela en `snapshot_datos.html_canvas`; `verPdf` imprime ese HTML. Las vistas Blade (`plantilla_base.blade.php`, `respuesta_*`, `documento_generico`) solo existen para documentos antiguos sin `html_canvas`: **no crear vistas Blade nuevas**.

---

## 2. Datos de la Plantilla (`PlantillaDocumento`, tabla `plantillas_documentos`)

* `codigo`: llave estable en MAYÚSCULAS (`RESPUESTA_ARRENDAMIENTO`, `EMISION_FACTURA`…). Los documentos del flujo la ubican con `DocumentoCotizacionController::TIPOS_DOCUMENTO` (slug de URL → código).
* `titulo`, `prefijo_cite`, `activo`.
* `contenido_estatico` (JSON):
  * `tipo_estructura` (**obligatorio**, única fuente del tipo): `arrendamiento`, `servicios`, `nota_externa`, `nota_interna`, `informe_tecnico`, `memorandum`, `en_blanco`, `formulario_verificacion`, `emision_factura`, `acta_reunion_operativa`, `informe_inicio`. Decide las pestañas del diseñador y la estructura del canvas. Prohibido deducirlo con `includes()`/`str_contains()` sobre el código.
  * Textos estáticos, logo, marca de agua y su opacidad. **El canvas no tiene textos de respaldo**: si una clave falta, el bloque no se imprime. Una clave nueva se agrega al seeder y a una migración de datos que solo añade la clave (sin pisar lo editado).
  * **Marcas en los textos** (`utils/textoPlantilla.js` + `DocumentoTextoPlantilla.vue`): `{clave}` inserta un dato del documento, `**texto**` negrita, `[ ... ]` tramo que se omite si algún dato interno está vacío, Enter = salto de línea. Los datos citables están en `VARIABLES_NOTA_RESPUESTA` (ayuda del diseñador); `datosDerivadosNota()` aporta `prefijo_del`.
  * Nota de respuesta de Arrendamiento (`arrendamiento`, `PlantillaDocumentoSeeder::TEXTOS_NOTA_RESPUESTA`, formato oficial 4A): `referencia` (con `[ - {evento_nombre_mayusculas}]`), `saludo`, `parrafo_agradecimiento`, `parrafo_disponibilidad`, `parrafo_formalizacion`, `inciso_anticipo`, `inciso_documentacion`, `inciso_facturacion`, `parrafo_saldo`, `inciso_saldo`, `inciso_garantia`, `normativa_reglamento`, `canales_intro`, `despedida`, `formula_cierre`, `pie_adjuntos`.
  * Nota de respuesta de Servicios Adicionales (`servicios`, `TEXTOS_NOTA_SERVICIOS`, formato 4B): `referencia`, `saludo`, `parrafo_solicitud`, `parrafo_formalizacion`, `vineta_pago`, `vineta_garantia` (viñetas con sangría colgante), `parrafo_documentacion`, `canales_intro`, `despedida`, `formula_cierre`, `pie_adjuntos`. Cita `{cuenta_pago_*}` y su plazo sale de `parametros_default.plazo_formalizacion_dias`.
  * El canvas (`DocumentoHojaCanvas.vue`, caso B) recorre la unión de ambas secuencias: cada bloque existe solo si la plantilla trae su texto. Un formato nuevo agrega sus claves a esa secuencia y sus campos en `EditorTextosRespuesta.vue` (`CAMPOS_POR_TIPO`), nunca ramas por `codigo`. Los títulos (`req_filtro_titulo`, `titulo_seccion_bloque`) no quedan solos al pie: el paginador los pasa a la hoja siguiente con su primer ítem. Factura: además `columna_banco`, `adjuntos`, `copia`. Acta: ver §1.2. Genéricas: `referencia`, `saludo`, `formula_cierre`, `cargo_firma`, `institucion_firma`, `ministerio_firma`.
  * **Llegada a la nota real:** `formularioPorTipo` y el formulario de factura envían `...$estatico` en `valores_defecto`/`plantilla`; el modal lo pasa al canvas y el HTML resultante se congela al guardar.
* `parametros_default` (JSON): porcentajes, plazos y cuentas que cita la nota, separados a propósito de `tipos_pago` (`PlantillaDocumento::condicionesPago()`).
* **Requisitos legales:** no se guardan en la plantilla. Vienen de `requisitos_legales_naturaleza` (la tabla que también exige los documentos legales) con `NaturalezaJuridica::requisitosNota()` → `requisitos_filtrados` `{inciso, titulo, requisitos[]}`. En el diseñador son de solo lectura (`GET cliente/naturalezas-juridicas/requisitos`).
* **Firmantes:** nunca nombres en la plantilla; se resuelven con `Cargo::titular()` y `User::moscas()` (en el diseñador, `GET firmantes`).
* **Canales oficiales** (teléfono y correo del bloque de canales): siempre `User::canalesOficiales()`, el usuario marcado como contacto oficial; nunca los del usuario que emite la nota ni un texto en la plantilla. En el modal se muestran de solo lectura y en el diseñador salen de `firmantes.canales_oficiales`.

---

## 3. Geometría Física y Calibración Oficial (Backend y Frontend)

Para garantizar paridad visual 1:1 absoluta entre el visor interactivo en tiempo real y el archivo PDF oficial descargable/impreso, se deben respetar de forma inmutable las siguientes medidas exactas:

### Geometría de Hoja Carta (8.5" × 11" / 21.59 cm × 27.94 cm):
* **Tamaño de Papel:** Tamaño Carta Oficial (`21.59 cm` de ancho $\times$ `27.94 cm` de alto).
* **Margen Superior:** `3.76 cm` (`margin-top: 3.76cm;` / `padding-top: 3.76cm;`).
* **Margen Inferior:** `4.01 cm` (`margin-bottom: 4.01cm;` / `padding-bottom: 4.01cm;`).
* **Margen Izquierdo:** `2.55 cm` (`margin-left: 2.55cm;` / `padding-left: 2.55cm;`).
* **Margen Derecho:** `2.55 cm` (`margin-right: 2.55cm;` / `padding-right: 2.55cm;`).
* **Área Útil de Contenido:** `16.49 cm` de ancho $\times$ `20.17 cm` de alto (`21.59 - 2.55 - 2.55 = 16.49 cm` / `27.94 - 3.76 - 4.01 = 20.17 cm`).

### Tipografía Oficial y Proporciones:
* **Fuente:** `Century Gothic` (`font-family: 'Century Gothic', CenturyGothic, AppleGothic, sans-serif`), cargada vía `@font-face` con archivos `.ttf` locales (regular, negrita, cursiva).
* **Tamaño base de texto:** `11pt` (14.66px) estricto en párrafos, introducciones, fórmulas de cortesía, incisos y requisitos legales.
* **Interlineado base:** `line-height: 1.15` (fiel al espaciado estándar del documento Word institucional).
* **Interlineado y espaciado de bloques superiores:** `line-height: 1.25` con `margin-bottom: 12px a 14px` (CITE, destinatario, referencia y saludo) para una respiración visual adecuada.
* **Incisos y Requisitos:** Sangría institucional `pl-11`, viñetas en negrita e interlineado compacto `line-height: 1.15`.
* **Metadatos y Notas de Pie:** `8pt` (código de hoja de ruta `H.R.` y moscas, en rojo `#c00000` solo cuando el diseñador resalta variables; `Adj:` y `cc:`).

### Encabezado y Pie de Página Protegidos:
* **Encabezado Institucional:**
  * Alineado estrictamente al margen izquierdo de `2.55 cm` y ubicado a `0.91 cm` del borde superior (`height: 2.4cm`, archivo `/image/plantilla/logo-ucpp-oficial.png` sin bordes vacíos).
* **Pie de Página Institucional Fijo:**
  * Ubicado dentro de la franja del margen inferior de `4.01 cm` (`bottom: 0.6cm`, altura de `2.3 cm`).
  * Logo MEFP ampliado y nítido a `2.1 cm` de altura.
  * Ficha de información y dirección institucional a `1.95 cm` de altura.
  * Numeración `Página X de Y` ubicada inmediatamente encima de la información de oficina.
  * **Margen de Seguridad Libre:** Al estar el membrete inferior contenido hasta los `2.9 cm` desde la base y el contenido cortando en `4.01 cm`, queda una separación física de más de `1.1 cm` que impide cualquier superposición o colisión de texto.

---

## 4. Visor Canvas en Frontend (`DocumentoHojaCanvas.vue` + `DocumentoBloqueItem.vue`)

Para asegurar **cero latencia**, tiempo real reactivo al escribir y paridad 1:1:

* **DomPDF y saltos de línea:** sin resaltado (`resaltar_variables: false`, la nota real) los datos de un texto van como texto plano; un `<span>` extra le da a DomPDF un punto de corte que cambia el renglón.
* **Paginación Dinámica en Cliente (100% Reactiva en Vue 3):**
  * El cálculo de hojas (de 1 a $N$ páginas) se realiza en el navegador mediante el componente modular `DocumentoBloqueItem.vue` y el medidor offscreen `.medidor-invisible` (`width: 16.49cm; font-size: 11pt; line-height: 1.15;`).
  * **Cero llamadas HTTP al teclear:** No se envía ninguna petición al backend durante la edición de texto; la vista previa se actualiza instantáneamente en memoria.
* **Umbral de Paginación (`ALTURA_MAXIMA_PAGINA_PX = 695` en `DocumentoHojaCanvas.vue`):**
  * Calibrado con pruebas en vivo (navegador + DomPDF directo) usando `display: flow-root` en `.bloque-medible` y bloques granulares por línea (`linea_texto`). Cambiarlo exige comparar el PDF como imagen antes y después.
* **Contenedor Protegido:**
  * Cada hoja carta contiene su bloque de texto con `max-h-[20.17cm] overflow-hidden`, garantizando que ningún párrafo invada el margen inferior de 4.01 cm.
* **Impresión Directa y Exportación PDF Navegador (`@media print`):**
  * `@page { size: letter portrait; margin: 0; }`
  * Se activa la clase `body.imprimiendo-lienzo-oficial` al pulsar "Imprimir", la cual neutraliza cualquier `overflow: hidden`, `overflow-y: auto` o `max-height` en todos los ancestros (`html, body, #app, main, div`), permitiendo que el motor de Chromium/Brave pagine cada `.hoja-carta-fisica` (21.59 cm $\times$ 27.94 cm) sin recortar en 1 página.
* **Descarga PDF Fiel (Endpoint `html-a-pdf` directo sin plantilla base Blade):**
  * Al pulsar "Descargar PDF", el frontend extrae el HTML completo (`outerHTML`) de todas las hojas `.hoja-carta-fisica` del lienzo (incluyendo encabezado, marca de agua, contenido y pie de página con numeración) y lo envía vía `POST /api/plantillas-documentos/html-a-pdf`.
  * El controlador `PlantillaDocumentoController::htmlAPdf` → `construirPdfDesdeHtml` (pendiente: según `arquitectura-modular-cfchm` debe salir del controlador de catálogo a una clase de soporte) **no utiliza ninguna vista Blade**: embebe las fuentes Century Gothic y las imágenes en base64, aplica `@page { size: letter portrait; margin: 0; }` y llama a `Pdf::loadHTML(...)`.
  * **Seguridad:** solo se embeben imágenes de `public/image` y `storage/app/public` (verificadas con `realpath` y tipo `image/`); cualquier otra ruta queda en `src=""`. Opciones obligatorias: `isRemoteEnabled => false`, `isPhpEnabled => false`, `chroot => [public_path(), storage_path()]`, más `font_dir`/`font_cache` en `storage/fonts`. La numeración `Página X de Y` la escribe el canvas.

* **Plantillas que se entregan en Word (`plantillas_documentos.formato_salida = 'docx'`, por defecto `'pdf'`; hoy `INFORME_INICIO`):**
  * Mismo principio: el canvas es el único diseño y `App\Services\DocumentoWord::construir($html, $hoja)` (PhpWord, `phpoffice/phpword`) solo convierte. Endpoints: `POST plantillas-documentos/html-a-docx` (diseñador, desde el canvas) y `GET cotizaciones/{id}/documentos/{documentoId}/docx` (documento guardado, desde `snapshot_datos.html_canvas` y `snapshot_datos.hoja`).
  * **Cuerpo sin paginar:** `capturarHtmlWord()` (expuesto por `DocumentoHojaCanvas.vue`) toma los `.bloque-medible` del medidor, no las hojas; Word pagina solo. Las filas de una tabla que el canvas pinta como bloques sueltos (para paginar) llevan el mismo `data-grupo` y se unen en una sola tabla.
  * **Hoja como partes de Word:** logo del encabezado, pie (imágenes y "Página {PAGE} de {NUMPAGES}") y márgenes salen de `hoja` (`margenes`, `logo_url`, `pie_logo_izquierdo_url`, `pie_logo_derecho_url`, `mostrar_pie_pagina`); nunca del HTML. Sin marca de agua ni logos adicionales (el diseñador los oculta).
  * **CSS que Word entiende (solo estilos en línea en los bloques, ver `BloqueInformeInicio.vue`):** bordes `1px #000000 solid` con color de 6 dígitos, ancho (`width` %) y letra en cada celda, `margin-top`/`margin-bottom` por separado. PhpWord **no** aplica fondo de celda. `normalizarHtml()` corrige lo que reescribe el navegador al serializar (rgb → hex, orden de bordes, comillas de la familia) y deja solo imágenes de la lista blanca (`PlantillaDocumentoController::rutaImagenPermitida()`, la misma de DomPDF).
  * En el canvas, `esWord` (`datos.formato_salida === 'docx'`) muestra **Descargar Word** en lugar de Descargar PDF e Imprimir.
  * **Verificación:** convertir el `.docx` con `soffice --headless --convert-to pdf` y compararlo como imagen con la vista previa.

---

## 5. Procedimiento para Agregar o Modificar Plantillas

1. **Datos:** registrar la plantilla en `PlantillaDocumentoSeeder` (idempotente, `updateOrCreate` por `codigo`) con su `tipo_estructura` y, para una plantilla nueva en una base existente, sembrar solo esa fila desde su migración con un método estático del seeder (como `sembrarInformeInicio()`). **Nunca correr `PlantillaDocumentoSeeder` completo ni `db:seed` sobre una base con datos:** sobrescribe lo editado en el diseñador. Si cambian datos ya guardados, migración de datos que toque solo las claves necesarias (respaldo de la BD antes).
2. **Canvas:** representar cada sección como bloque medible en `DocumentoBloqueItem.vue`; el texto estático sale de `datos` (plantilla), nunca escrito en el bloque. Sin datos de ejemplo.
3. **Diseñador:** pestañas por `tipo_estructura` en `tabsEditor`; cada campo estático editable ahí. La vista previa usa firmantes reales y el catálogo de naturalezas.
4. **Formulario de emisión:** enviar al canvas los datos dinámicos más el contenido estático de la plantilla; al guardar, `html_canvas` obligatorio.
5. **Verificación:**
   ```bash
   docker exec gestion_frontend_vue npm run build
   docker exec gestion_backend_laravel php -l <archivo.php>
   ```
   Comparar el PDF como imagen (`pdftoppm`) antes y después de cualquier cambio en bloques o estilos del canvas.
   **No ejecutar `php artisan test`:** `phpunit.xml` no define base de pruebas y varios tests usan `RefreshDatabase`, lo que vaciaría la base de desarrollo.
