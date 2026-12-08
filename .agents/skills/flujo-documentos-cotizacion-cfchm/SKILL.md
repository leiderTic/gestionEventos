---
name: flujo-documentos-cotizacion-cfchm
description: >-
  Estándar oficial del ciclo de vida de formularios y documentos institucionales dentro del módulo de Cotizaciones en CFCHM (Paso 1, Notas de Respuesta y Verificación de Habilitación).
  Úsalo obligatoriamente al crear, modificar o depurar formularios de documentos vinculados a una cotización, sus tarjetas de estado, descarga de PDF y bloqueo por firma.
---

# Flujo Oficial de Formularios y Documentos en Cotizaciones (CFCHM)

Este estándar define las reglas de negocio, seguridad de datos e interacción UI para cualquier documento institucional generado a partir de una cotización (por ejemplo, `RESPUESTA_ARRENDAMIENTO`, `RESPUESTA_SERVICIOS_ADICIONALES`, `VERIFICACION_HABILITACION`, `EMISION_FACTURA`, `ACTA_REUNION_OPERATIVA` e `INFORME_INICIO`).

* **Cada documento pertenece a una etapa:** solo se registra, edita y firma en ella (`DocumentoCotizacionController::TIPOS_DOCUMENTO[...]['editable_en']`, por defecto Cotización; `bloqueoEdicion()`), y solo por el propietario del expediente. El Acta se gestiona en el estado Acta (`SeccionActaReunion.vue`), las notas en Cotización (`SeccionDocumentosPaso1.vue`).
* **Un tipo en varias etapas:** `editable_en` admite una lista (la Emisión de Factura: Cotización y En espera). `cotizacion_documentos.estado_id` guarda la etapa del documento (único por cotización + tipo + etapa) y el que se edita o firma es siempre el de la etapa actual (`Cotizacion::emisionFacturaDe()`, frontend `documentoDeEtapa()`); nunca buscar un documento solo por `codigo_tipo`.
* **Firma que cierra la etapa:** `TIPOS_DOCUMENTO[...]['al_firmar']` mueve el expediente al subir el PDF firmado (el Acta → En espera, con `cambiarEstado()`).
* **Documento en Word (`INFORME_INICIO`, estado Informe de inicio, `SeccionInformeInicio.vue`):** mismo ciclo de 3 estados, pero el original se descarga en `.docx` (`GET cotizaciones/{id}/documentos/{documentoId}/docx`) y la tarjeta pendiente de firma no tiene miniatura PDF. `snapshot_datos` guarda además `datos_sistema` (lo que sale del expediente, recalculado hasta la firma) y `hoja` (encabezado, pie y márgenes de la plantilla al guardar). Con el informe firmado, el propietario lo envía al Área Legal (`POST cotizaciones/{id}/enviar-legal`).
* **Documento solo cargado (sin formulario):** el Contrato Administrativo de Arrendamiento (`CONTRATO_ARRENDAMIENTO`, `RevisionLegalController`) lo sube Legal en Revisión legal con N° (`cite`), fecha y PDF (`pdf_firmado_path`). Se reemplaza hasta devolver el expediente (`legal-devolver-comercial`, que lo bloquea); solo quien lo subió lo reemplaza, lo devuelve o lo ve mientras la revisión está en curso (`CotizacionController::show`). No pasa por `TIPOS_DOCUMENTO` ni por `subirFirmadoPorTipo`.
* **Documento con tabla de dominio:** la fila de `cotizacion_documentos` lleva fecha, autor, `snapshot_datos.html_canvas`, PDF firmado y bloqueo; la tabla de dominio (`verificaciones_habilitacion`, `actas`) guarda solo su contenido y se enlaza por `cotizacion_documento_id`. Un documento sin CITE (el Acta) guarda `cite = ''` y su archivo firmado se nombra con el código de la cotización.

---

## 1. Regla de Datos Preliminares vs. Campos Editables

* **Datos Preliminares (Solo Lectura — nunca editables en el modal):**
  * Los datos que provienen del expediente de la cotización y del registro del cliente (**Denominación del evento**, **Fecha(s) solicitada(s)**, **Tipo de evento**, **Ambiente(s) solicitado(s)**, **Representante / Responsable**, **NIT / C.I.** y **Teléfono / contacto**) deben mostrarse **únicamente como información preliminar de solo lectura** en el modal del formulario.
  * El backend (`DocumentoCotizacionController`) debe resolver y fijar estos valores directamente desde la base de datos al guardar, sin confiar en valores editados desde el cliente.
* **Campos Editables:**
  * Únicamente deben habilitarse los campos propios del acto administrativo (ej. `Fecha de solicitud`, criterios `Sí/No`, `Resultado`, `Justificación / Observaciones`, `CITE`, `Plazo`, etc.).

---

## 2. Ciclo de Vida en 3 Estados (Tarjeta en `SeccionDocumentosPaso1.vue`)

Toda tarjeta de documento con formulario propio debe respetar exactamente estos 3 estados:

### Estado 1: Pendiente de llenado (`!formulario` y `!pdf_firmado`)
* Muestra zona vacía indicando que el formulario está pendiente.
* Acciones disponibles: **Llenar Formulario** (abre el modal con vista previa en vivo) y **Subir PDF** (si aplica carga externa).

### Estado 2: Formulario registrado, Pendiente de Firma (`formulario` existe y `!bloqueado` / `!pdf_firmado`)
* **Miniatura automática:** Apenas se llena el formulario por primera vez, la tarjeta genera en memoria y muestra la miniatura del PDF sin firmar (clic para ampliar) junto con la etiqueta **`Pendiente Firma`**.
* **Acciones obligatorias fuera del modal (en la tarjeta):**
  1. **Ver / Ampliar:** Abre el visor de PDF con el documento sin firmar.
  2. **Descargar:** Permite descargar el PDF generado directamente desde la tarjeta sin necesidad de reabrir el modal (usando `html_canvas` o el stream del documento guardado).
  3. **Subir Firmado:** Abre `ModalSubirDocumentoFirmado.vue` (con advertencia de bloqueo definitivo) para adjuntar el PDF escaneado con firmas y sellos.
  4. **Editar (`pi-pencil`):** Permite seguir editando el formulario mientras **no** se haya subido el documento firmado.

### Estado 3: Firmado y Bloqueado (`pdf_firmado_path` presente o `bloqueado === true`)
* **Bloqueo Irreversible:**
  * Al subir el archivo firmado (vía `subirFirmadoPorTipo` o `subirDocumentosBase`), el backend marca `bloqueado = true` tanto en `cotizacion_documentos` como en la tabla de dominio correspondiente (`verificaciones_habilitacion`).
* **Ocultamiento del Formulario (Regla Estricta):**
  * La tarjeta muestra **únicamente** la previsualización del PDF firmado (`<iframe>`), la etiqueta **`Firmado`** (`pi-lock`) y los botones **Ver Firmado** / **Descargar**.
  * **Se ocultan por completo** los botones de **Editar**, **Llenar Form.** y cualquier acceso al formulario.
  * El modal del formulario **no debe volver a abrirse** ni automáticamente tras subir el PDF ni manualmente desde la tarjeta.

---

## 3. Reglas de Bloqueo de Flujo (Paso 1 → Paso 2 Reserva)

* Para confirmar la reserva (`ReservaController::confirmarReserva` y `CotizacionDetalle.vue`):
  1. Deben existir los documentos base y notas firmadas requeridas.
  2. Si la `VerificacionHabilitacion` registrada tiene resultado `INHABILITADO` u `OBSERVADO`, el avance a Reserva permanece bloqueado hasta regularizar y obtener `HABILITADO`.
