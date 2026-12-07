---
name: estandar-formularios-cfchm
description: >-
  Estándar obligatorio de tipado estricto de inputs, sanitización de datos (trim automático de espacios al inicio/final),
  validación de formularios (reglas solo en el backend, errores pintados en cada campo) y avisos de resultado
  (éxito y errores en el diálogo global, no en toast) en el sistema CFCHM (Vue 3, PrimeVue Aura, Laravel 11).
  Úsalo siempre al crear, refactorizar, maquetar o validar formularios y modales, campos de entrada (números, fechas,
  moneda, texto), DTOs y peticiones HTTP hacia el backend.
---

# Estándar Institucional de Formularios, Tipado y Sanitización CFCHM

Este estándar define las reglas obligatorias e inviolables para la construcción, captura, tipado y envío de datos en todos los formularios del sistema de **Gestión de Eventos CFCHM**.

---

## 1. Correspondencia Estricta de Tipos de Input (Regla Crítica)

Todo campo de formulario debe utilizar el componente o tipo de entrada HTML/PrimeVue correspondiente a la naturaleza de su dato. **Queda terminantemente prohibido usar entradas de texto plano genérico (`<InputText>` o `<input type="text">`) para datos con estructura numérica, temporal o especializada.**

| Tipo de Dato | Componente PrimeVue Obligatorio | Propiedades / Atributos Esenciales | Ejemplo de Uso |
| :--- | :--- | :--- | :--- |
| **Número Entero / Cantidad** | `<InputNumber>` | `:useGrouping="false"`, `:min="0"` | Días de plazo, aforo, cupos, cantidad de equipos |
| **Moneda / Monto Financiero** | `<InputNumber>` | `mode="currency" currency="BOB" locale="es-BO"` | Monto cotizado, costo unitario, garantía, saldo |
| **Porcentaje** | `<InputNumber>` | `suffix="%" :min="0" :max="100"` | % Anticipo (20%), % Garantía (10%), % Descuento |
| **Medida / Decimales** | `<InputNumber>` | `:minFractionDigits="2" :maxFractionDigits="2"` | Superficie en $m^2$, peso en kg, volumen |
| **Fecha (Día calendario)** | `<DatePicker>` / `<Calendar>` | `dateFormat="dd/mm/yy" :showIcon="true"` | Fecha de inicio, fecha fin, fecha montaje |
| **Rango de Fechas** | `<DatePicker>` / `<Calendar>` | `selectionMode="range" dateFormat="dd/mm/yy"` | Período completo de realización del evento |
| **Hora** | `<DatePicker>` / `<Calendar>` | `:timeOnly="true" hourFormat="24"` | Horario de ingreso, inicio de ponencia |
| **Texto / Nombres / Glosas** | `<InputText>` o `<Textarea>` | `v-model.trim="..."` (Siempre con trim) | Nombre del cliente, institución, descripción |
| **Correo Electrónico** | `<InputText type="email">` | `v-model.trim="..."` y normalizar minúsculas | Email de contacto institucional |
| **Teléfono / Celular** | `<InputMask>` o `<InputText>` | `mask="99999999"` o `type="tel"` | Número de celular comercial (8 dígitos) |
| **CITE / Códigos / Siglas** | `<InputText>` | `v-model.trim="..."` + visualización mayúsculas | CITE correlativo (`MEFP/UCPP/UCFCM/NE N°`) |
| **Booleano / Estado binario** | `<InputSwitch>` / `<ToggleSwitch>` | `v-model="form.activo"` | Estado activo/inactivo, requiere factura |

---

## 2. Sanitización y Trim Obligatorio (Eliminación de Espacios Accidentales)

Es común que el usuario introduzca accidentalmente espacios en blanco al inicio o al final del texto (ejemplo: `'  Juan Perez   '`, `' 123/2026 '`). Esto ocasiona errores en búsquedas, incongruencias en base de datos y saltos de línea indeseados en la generación de documentos oficiales y PDFs.

### Estrategia en Capas (Defensa en Profundidad):

### Capa 1: Auto-Trim Global al Presionar TAB / Salir del Campo (focusout)
Para que el usuario **no tenga que preocuparse** y vea cómo los espacios accidentales desaparecen instantáneamente en el momento exacto en que presiona la tecla **`TAB`** o hace clic fuera de cualquier campo, el sistema cuenta con un interceptor global activo en `src/main.js`:
* **`initGlobalTrimOnBlur()` ([`trimInterceptor.js`](file:///home/r16by/Proyectos/gestionEventos/frontend/src/utils/trimInterceptor.js)):** Escucha globalmente el evento `focusout` en fase de captura. Si cualquier `<input>` o `<textarea>` contiene espacios al inicio o al final (ej: `'  hola   '`), los elimina inmediatamente (`trim()`) y dispara los eventos `input` y `change` para que Vue sincronice la variable en ese mismo instante.
* **Excepción controlada:** Ignora automáticamente contraseñas (`type="password"`) y archivos (`type="file"`). Si algún campo intencionalmente requiere espacios, basta con agregarle la clase `class="no-trim"` o el atributo `data-no-trim`.

### Capa 2: Directiva Personalizada `v-trim` (Uso Granular)
Si se desea aplicar de forma declarativa o explícita en componentes específicos:
```vue
<InputText v-model="form.nombre" v-trim fluid />
<Textarea v-model="form.descripcion" v-trim fluid />
```
*(Implementada en [`src/directives/trim.js`](file:///home/r16by/Proyectos/gestionEventos/frontend/src/directives/trim.js) y registrada globalmente en Vue).*

### Capa 3: Modificador Reactivo Nativo `v-model.trim`
Todo `v-model` sobre campos de texto debe llevar idealmente el modificador nativo `.trim`:
```vue
<!-- CORRECTO -->
<InputText v-model.trim="form.destinatario_nombre" fluid placeholder="Nombre del contacto" />
<Textarea v-model.trim="form.evento_glosa" rows="3" fluid />

<!-- INCORRECTO: Permite espacios residuales ' Juan ' -->
<InputText v-model="form.destinatario_nombre" />
```

### Capa 4: Pre-envío con `sanitizarPayload` (Tiempo de Despacho)
Antes de enviar el formulario a la API o al servicio Axios, el payload debe pasar por la utilidad institucional [`formSanitizer.js`](file:///home/r16by/Proyectos/gestionEventos/frontend/src/utils/formSanitizer.js):
```javascript
import { sanitizarPayload, normalizarCodigoCite } from '@/utils/formSanitizer';

const guardar = async () => {
    // 1. Sanitizar el payload completo automáticamente
    const payloadLimpio = sanitizarPayload({
        ...form,
        cite: normalizarCodigoCite(form.cite)
    });

    // 2. Enviar a la API
    await cotizacionServices.guardar(payloadLimpio);
};
```

### Capa 5: Backend Laravel (Validación y Middleware Global)
En Laravel 11, el middleware `Illuminate\Foundation\Http\Middleware\TrimStrings` limpia automáticamente los espacios de las peticiones HTTP entrantes. Las reglas del `$request->validate(...)` del controlador son la **única fuente** de qué es obligatorio (ver 2.1), con tipos estrictos y mensajes en español que no repiten el nombre del campo, porque se muestran debajo de él:
```php
$request->validate([
    'destinatario_nombre' => 'required|string|max:255',
    'porcentaje_anticipo' => 'required|numeric|min:0|max:100',
    'fecha_montaje'       => 'nullable|date_format:Y-m-d',
    'cite'                => 'required|string|max:50',
    'facturas_detalle.*.nit' => 'required|string|max:50',
    // Regla condicional decidida por un catálogo (nada escrito a mano)
    'justificacion' => [Rule::requiredIf(fn () => (bool) ResultadoHabilitacion::where('codigo', $request->input('resultado'))->value('requiere_justificacion')), 'nullable', 'string'],
], [
    'required' => 'Este campo es obligatorio.',
    'date' => 'Ingrese una fecha válida.',
    'max' => 'No puede superar :max caracteres.',
    // Errores sin campo en pantalla: un mensaje que el usuario entienda (va al diálogo)
    'html_canvas.required' => 'No se pudo capturar el documento del lienzo. Cierre y vuelva a abrir el formulario.',
]);
```
Si un controlador valida varios formularios, comparte los mensajes en una constante (`DocumentoCotizacionController::MENSAJES_VALIDACION`). Una regla que no cabe en `validate()` se devuelve con el mismo formato: `422` con `errors: { campo: ['mensaje'] }`.

---

## 2.1 Validación: reglas solo en el backend, errores en el campo

* **Una sola fuente de reglas:** qué es obligatorio (incluidas las reglas condicionales, p. ej. `Rule::requiredIf` según un catálogo) se define únicamente en el `validate()` de Laravel, con mensajes en español que no repiten el nombre del campo ("Este campo es obligatorio."). Prohibido duplicar la lista de obligatorios en el frontend: con el tiempo se desalinean.
* **Frontend:** `useErroresValidacion(() => payload)` (`src/composables/useErroresValidacion.js`) recibe el 422 en `manejarError(e, mensajePorDefecto)`, marca cada campo con `:invalid="!!errores.clave"` y `<small v-if="errores.clave" data-error-campo="clave" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.clave }}</small>` (la clave es la de Laravel: `facturas_detalle.0.nit` → `` :data-error-campo="`facturas_detalle.${i}.nit`" ``). El error se quita solo cuando el usuario cambia ese valor; lo que no tiene campo en pantalla y los demás errores van al diálogo global. El asterisco `*` de la etiqueta es solo visual.
* **Éxito:** cerrar el modal y avisar con `useAvisar()` (`AvisoGlobal.vue`: un solo botón "Aceptar", el de éxito se cierra solo a los 4 s; nunca el ConfirmDialog, que es solo para preguntas). Nada de toasts para confirmar registros o errores: no son visibles.

---

## 3. Ejemplo Práctico de Implementación (Modal con Guardado)

Patrón real de los modales de documentos (`ModalEmisionFactura.vue`, `ModalVerificacionHabilitacion.vue`, `ModalActaReunionOperativa.vue`, `ModalRespuestaArrendamiento.vue`):

```vue
<template>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Campo Texto: el * es solo visual; la regla vive en el backend -->
        <div>
            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                CITE <span class="text-red-500">*</span>
            </label>
            <InputText v-model.trim="form.cite" fluid :invalid="!!errores.cite" />
            <small v-if="errores.cite" data-error-campo="cite" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.cite }}</small>
        </div>

        <!-- Campo de Fecha -->
        <div>
            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                Fecha de Montaje <span class="text-red-500">*</span>
            </label>
            <DatePicker v-model="form.fecha_montaje" dateFormat="dd/mm/yy" showIcon fluid :invalid="!!errores.fecha_montaje" />
            <small v-if="errores.fecha_montaje" data-error-campo="fecha_montaje" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha_montaje }}</small>
        </div>

        <!-- Filas de un arreglo: la clave es la de Laravel con índice -->
        <div v-for="(fac, i) in form.facturas_detalle" :key="i">
            <InputText v-model.trim="fac.nit" fluid :invalid="!!errores[`facturas_detalle.${i}.nit`]" />
            <small v-if="errores[`facturas_detalle.${i}.nit`]" :data-error-campo="`facturas_detalle.${i}.nit`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`facturas_detalle.${i}.nit`] }}</small>
        </div>

        <!-- Campo Numérico / Moneda -->
        <InputNumber v-model="form.monto_garantia" mode="currency" currency="BOB" locale="es-BO" fluid />
    </div>
</template>

<script setup>
import { reactive } from 'vue';
import { sanitizarPayload } from '@/utils/formSanitizer';
import { useAvisar } from '@/composables/useAvisar';
import { useErroresValidacion } from '@/composables/useErroresValidacion';

const emit = defineEmits(['update:visible', 'saved']);
const form = reactive({ cite: '', fecha_montaje: null, facturas_detalle: [], monto_garantia: 0 });

// Lo que se envía: mismas claves que valida el backend (los errores se ubican por esas claves)
const payload = () => sanitizarPayload({ ...form, fecha_montaje: formatearFechaISO(form.fecha_montaje) });

const { errores, reiniciar, manejarError } = useErroresValidacion(payload);
const avisar = useAvisar();

// Al abrir/cargar el formulario: reiniciar() para no arrastrar errores anteriores

const guardar = async () => {
    try {
        const res = await servicioDominio.guardar(payload()); // sin validar en el cliente
        emit('saved', res.data);
        emit('update:visible', false); // el modal se cierra
        avisar({ titulo: 'Documento registrado', mensaje: res.data?.message || 'Se guardó con éxito.' });
    } catch (e) {
        // 422: pinta los campos; lo que no tiene campo y cualquier otro error va al diálogo
        await manejarError(e, 'No se pudo guardar el documento.');
    }
};
</script>
```

* El error de un campo desaparece apenas el usuario cambia ese valor; la vista baja sola al primer campo con error.
* Si un campo con error está en una sección plegable, ábrela con un `watch` sobre `errores.value.<clave>`.
* Errores de carga o descarga del modal: `avisar({ titulo, mensaje, severity: 'danger', icono: 'pi pi-times-circle' })`. El toast queda solo para avisos menores que el usuario ya ve por otro medio (p. ej. "Descarga completada").
* Diálogo y toast son globales y únicos (`<ConfirmDialog />` y `<Toast />` en `AppLayout.vue`): nunca agregarlos en una vista o modal.

---

## 4. Checklist Obligatorio de Verificación

Al construir o revisar cualquier formulario, asegúrate de cumplir con la siguiente lista:

- [ ] **Tipado correcto:** ¿Los números usan `<InputNumber>`, las fechas usan `<DatePicker>`/`<Calendar>` y los montos usan `mode="currency"`?
- [ ] **Modificador `.trim`:** ¿Todos los `<InputText>` y `<Textarea>` enlazados con `v-model` incluyen el modificador `.trim`?
- [ ] **Sanitización de Payload:** ¿Se utiliza `sanitizarPayload()` antes de invocar los endpoints de la API?
- [ ] **Normalización de CITEs y Códigos:** ¿Los correlativos institucionales se formatean en mayúsculas y sin espacios duplicados?
- [ ] **Reglas en una sola fuente:** ¿Lo obligatorio (y lo condicional) está solo en el `validate()` del backend, con tipos `numeric`, `date`, `string`, `email`, y el frontend no repite la lista?
- [ ] **Mensajes para el campo:** ¿Los mensajes están en español y sin el nombre del campo ("Este campo es obligatorio."), y los errores sin campo en pantalla tienen un mensaje comprensible?
- [ ] **Errores en el campo:** ¿Cada campo validado tiene `:invalid` y su `<small data-error-campo="clave">` con la misma clave que Laravel (incluidos los índices de arreglos), usando `useErroresValidacion`?
- [ ] **Resultado visible:** ¿Al guardar bien se cierra el modal y se avisa con `useAvisar()`, y los errores van al diálogo en lugar de un toast?
- [ ] **Sin duplicados:** ¿No se agregó otro `<ConfirmDialog />` ni `<Toast />` fuera de `AppLayout.vue`?
