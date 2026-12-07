---
name: maquetado-vistas-cfchm
description: >-
  Estándar de diseño UI, maquetación y tipografía institucional para el frontend de Gestión de Eventos CFCHM (Vue 3, PrimeVue Aura, Tailwind CSS).
  Úsalo cuando el usuario pida maquetar, rediseñar, mejorar o crear vistas, modales o componentes en el frontend,
  o cuando solicite que la interfaz se vea profesional, ejecutiva y fiel al tema institucional.
---

# Guía de Maquetado y Diseño Institucional CFCHM

Este documento define el estándar oficial de maquetación, arquitectura de componentes y tipografía para el sistema de Gestión de Eventos CFCHM.

---

## 0. Template Base Oficial: Sakai Vue (`/home/r16by/Proyectos/sakai-vue-master/`)

El frontend de este proyecto está construido sobre el template maestro **Sakai Vue** (PrimeVue + Aura Theme + Tailwind CSS).

### Regla de Consulta Previa Obligatoria:
**Antes de crear, refactorizar o maquetar cualquier nueva vista, CRUD, formulario o modal**, es **OBLIGATORIO** consultar los ejemplos y patrones de `/home/r16by/Proyectos/sakai-vue-master/src/views/uikit/`:
* `InputDoc.vue`: `SelectButton` (píldoras de opciones), `InputGroup` + `InputGroupAddon`, `IconField` + `InputIcon`, `FloatLabel`, `ToggleSwitch`, `Textarea :autoResize="true"`, `Slider`, `AutoComplete`, `DatePicker`.
* `FormLayout.vue`: Estructuras ejecutivas verticales, en cuadrícula y en línea (`Fluid`, `grid grid-cols-12`, `card`).
* `ButtonDoc.vue`: Jerarquía de botones, estados (`severity`, `outlined`, `text`, `size="small"`).
* `PanelsDoc.vue`: `Toolbar`, `Card`, `Accordion`, `Tabs`.
* `TableDoc.vue`: Tablas ejecutivas, paginadores, filtros y badges de estado.

> [!IMPORTANT]
> **Disponibilidad Total:** Gracias a `@primevue/auto-import-resolver` configurado en `vite.config.js`, **todos** los componentes de Sakai Vue están automáticamente disponibles sin necesidad de imports manuales. Nunca caigas en formularios planos o genéricos teniendo a disposición este catálogo interactivo.

---

## 1. Calibración Tipográfica (Regla Crítica)

En `frontend/src/assets/layout/_core.scss`, la raíz tiene:
```scss
html { font-size: 14px; }
```
Esto significa que las clases de Tailwind basadas en `rem` se calculan sobre 14px y no sobre 16px:
* `text-xs` (0.75rem) = **10.5px** (se vuelve diminuto).
* `text-sm` (0.875rem) = **12.25px**.
* `text-base` (1rem) = **14px** (tamaño de lectura estándar corporativo).

### Directrices de Tipografía:
1. **Lectura principal:** Usar `text-sm` o `text-base` para textos de lectura, nombres de ítems, tablas y descripciones.
2. **Labels y metadatos:** Usar `text-xs` pero **siempre** con peso `font-semibold` o `font-bold` y contraste visible (`text-surface-600` en claro / `text-surface-400` en oscuro).
3. **Prohibición estricta de micro-fuentes:** Prohibido usar `text-[9px]`, `text-[10px]` o `text-[11px]` en textos de interfaz. Causan fatiga visual inmediata.
4. **Cero `font-mono` en identificadores institucionales:** Los códigos como `COT-LT-005/2026` o CITEs deben usar la misma fuente sans-serif corporativa (`text-xs font-bold tracking-wide`), no `font-mono`. `font-mono` se reserva únicamente para bloques de código técnico real.

---

## 2. Paleta de Colores y Tokens de Tema (Cero Hex Fijos)

El proyecto utiliza PrimeVue con preset `@primeuix/themes/aura` y `@plugin 'tailwindcss-primeui'`.

### Reglas de Color:
* **Prohibido:** NUNCA usar valores hexadecimales inline (`#06352c`, `#581c87`, `#4a148c`, `#0b3d33`, etc.) ni gradientes arbitrarios.
* **Tokens obligatorios:**
  * Fondos de tarjeta y modales: `bg-surface-0` (modo claro) / `dark:bg-surface-900`.
  * Fondos sutiles: `bg-surface-50` / `dark:bg-surface-800/50`.
  * Textos principales: `text-surface-900` / `dark:text-surface-0`.
  * Textos secundarios: `text-surface-600` / `dark:text-surface-400`.
  * Bordes: `border-surface-200` / `dark:border-surface-700` o `border-surface-800`.
  * Énfasis institucional / Acciones primarias: `text-primary`, `bg-primary`, `border-primary`, `severity="primary"`.

---

## 3. Arquitectura Modular (Alta Cohesión, Bajo Acoplamiento)

Las vistas principales no deben ser monolitos de miles de líneas con formularios o timelines incrustados directamente.
* **Componentes por dominio:** Extraer secciones funcionales a `frontend/src/components/<modulo>/`.
* **Ejemplos:**
  * `DetalleFlujoAprobacion.vue`: Timeline de aprobación de 14 pasos.
  * `DetalleHistorialCrm.vue`: Bitácora colapsable de seguimiento comercial.
  * `SeccionDocumentosPaso1.vue`: Gestión de documentos base y respuestas CITE.
* **Props y Emits limpios:** El componente padre gestiona el estado y persistencia; los subcomponentes presentan y emiten eventos.

---

## 4. Patrones de Layout Institucionales

### A. Pantallas de Formulario / Configuración / Perfil (Contenedor Unificado)
1. **Tarjeta Principal Sakai (`class="card p-0 overflow-hidden shadow-sm border border-surface-200 dark:border-surface-700 rounded-xl bg-white dark:bg-surface-900"`):**
   * NO usar contenedores angostos flotantes (`max-w-* mx-auto`) que dejen vacíos desproporcionados en pantallas anchas.
   * La vista debe ocupar el ancho estándar del sistema armonizando con `UsuarioList.vue` y `EspacioList.vue`.
2. **Estructura en Paneles Cohesivos (Sidebar de Identidad + Formulario):**
   * Panel izquierdo (o lateral): Resumen claro del elemento/usuario (Avatar grande, nombre, rol, estado).
   * Panel principal derecho: Formularios de edición limpios con etiquetas en mayúsculas sobrias y botones de acción directos.
3. **Prohibiciones Estrictas (Cero Anti-patrones de IA):**
   * **Cero datos duplicados:** No mostrar los mismos datos en un banner y luego repetirlos en 4 cajitas abajo.
   * **Cero cajas dentro de cajas:** Evitar anidar tarjetas con bordes innecesarios dentro de tarjetas principales.
   * **Cero volcados de depuración:** No mostrar arrays crudos de la base de datos (ej. lista de 14 permisos Spatie) en pantallas de usuario.

### B. Pantallas de Detalle y Gestión de Expedientes (Ej: Cotización)
1. **Encabezado Institucional:** Código en badge, cliente en gran formato, datos de contacto legibles y Tag de estado con área responsable.
2. **Barra de Acciones Superior (Executive Toolbar):** Botones en tamaño estándar (`size="small"` sin `!text-xs`).
3. **Cuadrícula Bento de Metadatos:** Máximo 4 métricas clave de contexto para el expediente.
4. **Cero Emojis o Mockups Informales:** Utilizar exclusivamente iconos PrimeIcons vectoriales (`pi pi-*`).
