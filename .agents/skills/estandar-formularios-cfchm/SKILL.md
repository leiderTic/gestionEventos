---
name: estandar-formularios-cfchm
description: >-
  Estándar obligatorio de tipado estricto de inputs, sanitización de datos (trim automático de espacios al inicio/final)
  y validación de formularios en el sistema CFCHM (Vue 3, PrimeVue Aura, Laravel 11).
  Úsalo siempre al crear, refactorizar, maquetar o validar formularios, campos de entrada (números, fechas, moneda, texto),
  DTOs y peticiones HTTP hacia el backend.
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
En Laravel 11, el middleware `Illuminate\Foundation\Http\Middleware\TrimStrings` limpia automáticamente los espacios de las peticiones HTTP entrantes. Adicionalmente, las reglas de validación en `FormRequest` deben declarar tipos estrictos:
```php
public function rules(): array
{
    return [
        'destinatario_nombre' => 'required|string|max:255',
        'porcentaje_anticipo' => 'required|numeric|min:0|max:100',
        'fecha_montaje'       => 'nullable|date_format:Y-m-d',
        'cite'                => 'required|string|max:50',
    ];
}
```

---

## 3. Ejemplo Práctico de Implementación

A continuación se muestra el patrón estándar para un formulario institucional:

```vue
<template>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Campo Texto Sanitizado -->
        <div>
            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                Nombre del Evento <span class="text-red-500">*</span>
            </label>
            <InputText v-model.trim="form.nombre" fluid placeholder="Ej: Feria Internacional de La Paz" />
        </div>

        <!-- Campo Numérico con Validación de Rango -->
        <div>
            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                Plazo de Formalización (Días) <span class="text-red-500">*</span>
            </label>
            <InputNumber v-model="form.plazo_dias" :min="1" :max="365" fluid placeholder="Ej: 10" />
        </div>

        <!-- Campo de Moneda -->
        <div>
            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                Monto de Garantía (Bs)
            </label>
            <InputNumber v-model="form.monto_garantia" mode="currency" currency="BOB" locale="es-BO" fluid />
        </div>

        <!-- Campo de Fecha -->
        <div>
            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                Fecha de Montaje
            </label>
            <DatePicker v-model="form.fecha_montaje" dateFormat="dd/mm/yy" :showIcon="true" fluid />
        </div>
    </div>
</template>

<script setup>
import { reactive } from 'vue';
import { sanitizarPayload } from '@/utils/formSanitizer';

const form = reactive({
    nombre: '',
    plazo_dias: 10,
    monto_garantia: 0,
    fecha_montaje: null
});

const enviarFormulario = async () => {
    const payload = sanitizarPayload(form);
    // Todos los strings quedan automáticamente sin espacios al inicio y al final
    await apiServices.guardar(payload);
};
</script>
```

---

## 4. Checklist Obligatorio de Verificación

Al construir o revisar cualquier formulario, asegúrate de cumplir con la siguiente lista:

- [ ] **Tipado correcto:** ¿Los números usan `<InputNumber>`, las fechas usan `<DatePicker>`/`<Calendar>` y los montos usan `mode="currency"`?
- [ ] **Modificador `.trim`:** ¿Todos los `<InputText>` y `<Textarea>` enlazados con `v-model` incluyen el modificador `.trim`?
- [ ] **Sanitización de Payload:** ¿Se utiliza `sanitizarPayload()` antes de invocar los endpoints de la API?
- [ ] **Normalización de CITEs y Códigos:** ¿Los correlativos institucionales se formatean en mayúsculas y sin espacios duplicados?
- [ ] **Backend alineado:** ¿Las reglas del `FormRequest` en Laravel validan `numeric`, `date`, `string` y `email` en concordancia con el frontend?
