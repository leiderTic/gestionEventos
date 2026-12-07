---
name: previsualizacion-documentos-cfchm
description: >-
  Estándar oficial y componentes para la previsualización interactiva, ligera y de alto rendimiento de documentos PDF
  e imágenes (comprobantes, vouchers, respaldos, solicitudes) en el sistema CFCHM (Vue 3, PrimeVue Aura, Tailwind CSS).
  Úsalo siempre al implementar, diseñar o refactorizar cargas de archivos con vista previa en tarjetas ejecutivas con los 3 botones obligatorios.
---

# Guía de Previsualización de Documentos e Imágenes CFCHM (Zero-Latency)

Este estándar define la arquitectura, diseño y reglas de usabilidad obligatorias para la **previsualización interactiva de documentos (PDFs e imágenes)** en la plataforma de Gestión de Eventos CFCHM.

---

## 1. Principio Fundamental de Rendimiento (Anti-patrón Prohibido)

> [!CAUTION]
> **PROHIBICIÓN ESTRICTA DE MOTORES JS PESADOS EN EL CLIENTE (`pdfjs-dist`)**:
> - **Nunca** instalar ni utilizar librerías de parsing/renderizado de PDF en JavaScript en el frontend (`pdfjs-dist`, `pdf-lib`, etc.) para generar miniaturas.
> - **Motivos técnicos comprobados:**
>   1. Infla el paquete JavaScript de la aplicación en más de **+1.6 MB**.
>   2. Congela la pestaña del navegador por 1 a 3 segundos procesando fuentes y vectores en la CPU/RAM del cliente.
>   3. Los Web Workers externos (`.worker.js`) fallan frecuentemente por bloqueos de seguridad cruzada (CORS / Sandboxing de scripts en redes locales e intranet).

---

## 2. La Solución Oficial CFCHM: Previsualización Nativa Acelerada

### A. Para Archivos PDF Locales (Formularios de Carga / Wizard Paso 1)
Se utiliza la API nativa de Blobs del navegador combinada con un micro-marco `<iframe>`:
1. **Creación del Blob en memoria:**
   ```javascript
   const urlBlob = ref(null);
   const onFileSelected = (event) => {
       const file = event.target.files?.[0];
       if (file) {
           if (urlBlob.value) URL.revokeObjectURL(urlBlob.value);
           urlBlob.value = URL.createObjectURL(file);
       }
   };
   ```
2. **Liberación de memoria obligatoria (`URL.revokeObjectURL`):**
   Al remover o reemplazar el archivo, siempre revocar el blob para evitar fugas de memoria (*memory leaks*):
   ```javascript
   const removeFile = () => {
       if (urlBlob.value) URL.revokeObjectURL(urlBlob.value);
       urlBlob.value = null;
       archivo.value = null;
   };
   ```
3. **Incrustación nativa con parámetros de visualización:**
   ```html
   <iframe
       :src="urlBlob + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
       class="w-full h-[140px] border-0 pointer-events-none select-none bg-white"
       loading="lazy"
   />
   ```
   *El navegador utiliza su propio motor PDF en C++ (Chromium PDFium / Firefox pdf.js nativo) acelerado por hardware con **0 ms** de retraso y **0 KB** de peso extra.*

---

## 3. Regla de Usabilidad Obligatoria: La Botonera de 3 Acciones

Cada tarjeta de documento adjunto **DEBE** incluir siempre las siguientes 3 acciones en su pie:

1. **`[👁️ Ver]`**: Abre el visor modal en pantalla completa ([`ModalVisorPdf.vue`](file:///home/r16by/Proyectos/gestionEventos/frontend/src/components/cotizacion/ModalVisorPdf.vue)) para inspeccionar el documento con zoom, paginación e impresión. *(Hacer clic sobre la tarjeta también debe disparar esta acción)*.
2. **`[⬆️ Cambiar PDF]`** (o *Adjuntar PDF* si está vacío): Input file estilizado con label que activa la selección de archivos de inmediato.
3. **`[🗑️]` (Eliminar)**: Botón de peligro (`severity="danger"`, `text`, `rounded`) que limpia la selección y destruye el blob.

> [!IMPORTANT]
> **PROHIBICIÓN DE ABRIR PDFs EN NUEVA PESTAÑA (`target="_blank"`):**
> Todo botón o enlace de **"Ver"**, **"Ver PDF"**, **"Ver Acta"** o ícono de ojo (`pi-eye`) en cualquier módulo **DEBE** abrir el documento dentro de **`ModalVisorPdf.vue`** (`abrirVisorPdf(titulo, subtitulo, path)`). Nunca debe usarse `<a target="_blank">` para previsualizar PDFs; `target="_blank"` con `download` queda reservado únicamente para botones explícitos de **Descarga directa**.

---

## 4. Diseño y Maquetado Visual de la Tarjeta

La tarjeta debe cumplir con las siguientes proporciones institucionales:

- **Contenedor exterior:** Altura fija de previsualización `h-[140px]`, esquinas redondeadas `rounded-xl`, borde de confirmación esmeralda `border-2 border-emerald-500/30`.
- **Capa interactiva sobrepuesta:** Un `div` con `absolute inset-0 cursor-pointer` que captura el clic del usuario para abrir el visor modal completo.
- **Barra inferior oscura translúcida (Fiel a los comprobantes de depósito):**
  ```html
  <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
      <span class="text-xs text-white font-bold truncate max-w-[50%]">
          {{ archivo.name }}
      </span>
      <span class="text-xs text-emerald-300 font-bold flex items-center gap-1 shrink-0">
          <i class="pi pi-search-plus text-xs" /> Click en la imagen para ampliar
      </span>
  </div>
  ```
- **Zona vacía (Dropzone):** Si no hay archivo adjunto, mostrar un contenedor con borde discontinuo `border-2 border-dashed border-surface-300 dark:border-surface-600` de altura fija `h-[140px]` con icono de carga `pi pi-upload`.

---

## 5. Plantilla Oficial Reutilizable (Copy & Paste)

```vue
<template>
    <div class="p-3.5 rounded-xl bg-white dark:bg-surface-900 border border-surface-200 dark:border-surface-700 shadow-xs flex flex-col justify-between gap-3">
        <!-- 1. Encabezado de la Tarjeta -->
        <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                    <i class="pi pi-file-pdf text-base" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                        {{ tituloDocumento }} <span v-if="obligatorio" class="text-red-500">*</span>
                    </p>
                    <p v-if="archivo" class="text-xs text-emerald-700 dark:text-emerald-400 font-semibold truncate m-0">
                        {{ archivo.name }} ({{ formatFileSize(archivo.size) }})
                    </p>
                    <p v-else class="text-xs text-surface-500 truncate m-0">
                        {{ descripcionVacia }}
                    </p>
                </div>
            </div>
            <Tag
                :value="archivo ? 'Adjunto' : 'Pendiente'"
                :severity="archivo ? 'success' : 'warn'"
                class="text-xs px-2 py-0.5 shrink-0"
            />
        </div>

        <!-- 2. Previsualización Nativa (Iframe o Imagen) -->
        <div v-if="archivo" class="relative group rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[140px]">
            <iframe
                v-if="urlBlob"
                :src="urlBlob + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                class="w-full h-[140px] border-0 pointer-events-none select-none bg-white"
                loading="lazy"
            />
            <div
                class="absolute inset-0 cursor-pointer"
                title="Click para ampliar documento en pantalla completa"
                @click="abrirVisor"
            />
            <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                <span class="text-xs text-white font-bold truncate max-w-[50%]">
                    {{ archivo.name }}
                </span>
                <span class="text-xs text-emerald-300 font-bold flex items-center gap-1 shrink-0">
                    <i class="pi pi-search-plus text-xs" /> Click en la imagen para ampliar
                </span>
            </div>
        </div>

        <!-- Dropzone cuando no hay archivo -->
        <label
            v-else
            class="flex flex-col items-center justify-center w-full h-[140px] rounded-xl border-2 border-dashed border-surface-300 dark:border-surface-600 hover:border-primary dark:hover:border-primary hover:bg-primary/5 transition-all cursor-pointer p-3 text-center group"
        >
            <div class="w-10 h-10 rounded-full bg-surface-100 dark:bg-surface-800 text-surface-500 group-hover:text-primary group-hover:bg-primary/10 flex items-center justify-center transition-colors mb-2">
                <i class="pi pi-upload text-base" />
            </div>
            <span class="text-xs font-bold text-surface-700 dark:text-surface-200">Adjuntar PDF</span>
            <span class="text-xs text-surface-500 mt-0.5">Click o arrastra el archivo (máx. 10 MB)</span>
            <input type="file" accept="application/pdf,.pdf" class="hidden" @change="onFileSelected" />
        </label>

        <!-- 3. Botonera Obligatoria de 3 Acciones -->
        <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-800">
            <!-- Botón 1: Ver -->
            <Button
                v-if="archivo"
                label="Ver"
                icon="pi pi-eye"
                severity="secondary"
                outlined
                class="!py-1.5 !px-3 text-xs font-semibold flex-1"
                title="Visualizar documento en modal"
                @click="abrirVisor"
            />

            <!-- Botón 2: Cambiar / Adjuntar -->
            <label class="cursor-pointer inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg border border-surface-300 dark:border-surface-600 hover:bg-surface-100 dark:hover:bg-surface-800 text-xs font-semibold text-surface-700 dark:text-surface-200 transition-colors flex-1 text-center">
                <i class="pi pi-upload text-xs" />
                <span>{{ archivo ? 'Cambiar PDF' : 'Adjuntar PDF' }}</span>
                <input type="file" accept="application/pdf,.pdf" class="hidden" @change="onFileSelected" />
            </label>

            <!-- Botón 3: Eliminar -->
            <Button
                v-if="archivo"
                icon="pi pi-trash"
                text
                rounded
                severity="danger"
                size="small"
                class="shrink-0 w-8 h-8 !p-0"
                title="Quitar archivo adjunto"
                @click="removeFile"
            />
        </div>
    </div>
</template>
```
