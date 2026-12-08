<template>
    <div class="space-y-3 text-xs">
        <p class="text-xs text-muted-color m-0">
            <b>**texto**</b> va en negrita, <b>{dato}</b> se llena con el expediente o el formulario y <b>[tramo]</b> se omite si le falta un dato.
        </p>

        <!-- CABECERA E INTRODUCCIÓN -->
        <template v-if="seccion === 'cabecera'">
            <p class="text-xs text-muted-color m-0">A y De se resuelven desde los usuarios con cargo (Jefe de la Unidad, Encargado de Comercialización) y quien emite el informe.</p>
            <div v-for="campo in CAMPOS.cabecera" :key="campo.clave">
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">{{ campo.etiqueta }}</label>
                <Textarea v-if="campo.largo" :model-value="modelValue[campo.clave]" rows="2" autoResize fluid class="text-xs" @update:model-value="(v) => actualizar(campo.clave, v)" />
                <InputText v-else :model-value="modelValue[campo.clave]" fluid class="text-xs" @update:model-value="(v) => actualizar(campo.clave, v)" />
            </div>
        </template>

        <!-- ANTECEDENTES: párrafos fijos -->
        <template v-else-if="seccion === 'antecedentes'">
            <div>
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Título de la sección</label>
                <InputText :model-value="modelValue.titulo_antecedentes" fluid class="text-xs" @update:model-value="(v) => actualizar('titulo_antecedentes', v)" />
            </div>
            <div
                v-for="(texto, idx) in lista('antecedentes')"
                :key="idx"
                class="p-2.5 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-primary">Párrafo {{ idx + 1 }}</span>
                    <div class="flex items-center gap-1">
                        <Button icon="pi pi-arrow-up" text rounded size="small" :disabled="idx === 0" @click="mover('antecedentes', idx, -1)" />
                        <Button icon="pi pi-arrow-down" text rounded size="small" :disabled="idx === lista('antecedentes').length - 1" @click="mover('antecedentes', idx, 1)" />
                        <Button icon="pi pi-trash" text rounded size="small" severity="danger" @click="quitar('antecedentes', idx)" />
                    </div>
                </div>
                <Textarea :model-value="texto" rows="4" autoResize fluid class="text-xs" @update:model-value="(v) => editarItem('antecedentes', idx, v)" />
            </div>
            <Button label="Agregar párrafo" icon="pi pi-plus" size="small" text @click="agregar('antecedentes', '')" />
        </template>

        <!-- DESARROLLO Y TABLA DE DEPÓSITOS -->
        <template v-else-if="seccion === 'desarrollo'">
            <div v-for="campo in CAMPOS.desarrollo" :key="campo.clave">
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">{{ campo.etiqueta }}</label>
                <Textarea v-if="campo.largo" :model-value="modelValue[campo.clave]" rows="3" autoResize fluid class="text-xs" @update:model-value="(v) => actualizar(campo.clave, v)" />
                <InputText v-else :model-value="modelValue[campo.clave]" fluid class="text-xs" @update:model-value="(v) => actualizar(campo.clave, v)" />
            </div>
            <div class="pt-3 border-t border-surface-200 dark:border-surface-700 space-y-2">
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase">Columnas de la tabla de depósitos</label>
                <p class="text-xs text-muted-color m-0">Las filas son los depósitos validados del expediente; la misma tabla se repite en las conclusiones.</p>
                <div class="grid grid-cols-2 gap-2">
                    <InputText
                        v-for="(columna, idx) in lista('columnas_depositos')"
                        :key="idx"
                        :model-value="columna"
                        fluid
                        class="text-xs"
                        @update:model-value="(v) => editarItem('columnas_depositos', idx, v)"
                    />
                </div>
            </div>
        </template>

        <!-- CUADRO DEL EVENTO: rótulo y párrafos de cada fila -->
        <template v-else-if="seccion === 'cuadro'">
            <p class="text-xs text-muted-color m-0">Cada fila es un rótulo y uno o más párrafos. Las filas con dato del expediente se identifican por su código (no se edita).</p>
            <div
                v-for="(fila, idx) in lista('filas_resumen')"
                :key="fila.codigo || `nueva-${idx}`"
                class="p-2.5 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-primary">Fila {{ idx + 1 }}</span>
                    <div class="flex items-center gap-1">
                        <Button icon="pi pi-arrow-up" text rounded size="small" :disabled="idx === 0" @click="mover('filas_resumen', idx, -1)" />
                        <Button icon="pi pi-arrow-down" text rounded size="small" :disabled="idx === lista('filas_resumen').length - 1" @click="mover('filas_resumen', idx, 1)" />
                        <Button icon="pi pi-trash" text rounded size="small" severity="danger" @click="quitar('filas_resumen', idx)" />
                    </div>
                </div>
                <InputText :model-value="fila.etiqueta" fluid class="text-xs font-bold" placeholder="Rótulo" @update:model-value="(v) => editarFila(idx, { etiqueta: v })" />
                <div v-for="(parrafo, pIdx) in fila.parrafos || []" :key="pIdx" class="flex items-start gap-1">
                    <Textarea :model-value="parrafo" rows="1" autoResize fluid class="text-xs" @update:model-value="(v) => editarParrafoFila(idx, pIdx, v)" />
                    <Button icon="pi pi-times" text rounded size="small" severity="danger" @click="quitarParrafoFila(idx, pIdx)" />
                </div>
                <Button label="Agregar párrafo" icon="pi pi-plus" size="small" text @click="editarFila(idx, { parrafos: [...(fila.parrafos || []), ''] })" />
            </div>
            <Button label="Agregar fila" icon="pi pi-plus" size="small" text @click="agregar('filas_resumen', { codigo: null, etiqueta: '', parrafos: [''] })" />
        </template>

        <!-- CONCLUSIONES, RECOMENDACIONES Y PIE -->
        <template v-else-if="seccion === 'cierre'">
            <div v-for="campo in CAMPOS.cierre" :key="campo.clave">
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">{{ campo.etiqueta }}</label>
                <Textarea v-if="campo.largo" :model-value="modelValue[campo.clave]" rows="3" autoResize fluid class="text-xs" @update:model-value="(v) => actualizar(campo.clave, v)" />
                <InputText v-else :model-value="modelValue[campo.clave]" fluid class="text-xs" @update:model-value="(v) => actualizar(campo.clave, v)" />
            </div>
            <div class="pt-3 border-t border-surface-200 dark:border-surface-700 space-y-2">
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase">Líneas de contacto</label>
                <div v-for="(linea, idx) in lista('contacto')" :key="idx" class="flex items-center gap-1">
                    <InputText :model-value="linea" fluid class="text-xs" @update:model-value="(v) => editarItem('contacto', idx, v)" />
                    <Button icon="pi pi-times" text rounded size="small" severity="danger" @click="quitar('contacto', idx)" />
                </div>
                <Button label="Agregar línea" icon="pi pi-plus" size="small" text @click="agregar('contacto', '')" />
            </div>
        </template>

        <!-- Datos que pueden citar los textos de esta sección -->
        <div v-if="VARIABLES[seccion]" class="pt-3 border-t border-surface-200 dark:border-surface-700">
            <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1.5">Datos disponibles</label>
            <div class="flex flex-wrap gap-1.5">
                <span
                    v-for="variable in VARIABLES[seccion]"
                    :key="variable.clave"
                    v-tooltip.top="variable.descripcion"
                    class="px-2 py-0.5 rounded-md bg-surface-100 dark:bg-surface-800 border border-surface-200 dark:border-surface-700 font-semibold text-surface-700 dark:text-surface-300"
                >{{ marca(variable.clave) }}</span>
            </div>
        </div>
    </div>
</template>

<script setup>
// Contenido fijo del Informe de Inicio (contenido_estatico de su plantilla, se entrega en Word). Los `codigo` de las
// filas del cuadro son llaves de las reglas de llenado del formulario: aquí se edita el texto, nunca el código.
const props = defineProps({
    modelValue: { type: Object, default: () => ({}) },
    seccion: { type: String, required: true }
});
const emit = defineEmits(['update:modelValue']);

const CAMPOS = {
    cabecera: [
        { clave: 'titulo_superior', etiqueta: 'Título superior' },
        { clave: 'subtitulo_documento', etiqueta: 'Nombre del documento' },
        { clave: 'referencia', etiqueta: 'Ref.' },
        { clave: 'saludo', etiqueta: 'Saludo' },
        { clave: 'parrafo_intro', etiqueta: 'Párrafo de introducción', largo: true }
    ],
    desarrollo: [
        { clave: 'titulo_desarrollo', etiqueta: 'Título de la sección' },
        { clave: 'desarrollo_solicitud', etiqueta: 'Solicitud de cotización', largo: true },
        { clave: 'desarrollo_respuesta', etiqueta: 'Respuesta y cotización', largo: true },
        { clave: 'desarrollo_deposito', etiqueta: 'Depósito recibido', largo: true },
        { clave: 'titulo_tabla_depositos', etiqueta: 'Título de la tabla de depósitos' },
        { clave: 'desarrollo_reunion', etiqueta: 'Reunión operativa', largo: true }
    ],
    cierre: [
        { clave: 'titulo_conclusiones', etiqueta: 'Título de conclusiones' },
        { clave: 'conclusion', etiqueta: 'Conclusión', largo: true },
        { clave: 'conclusion_depositos', etiqueta: 'Antes de la tabla de depósitos' },
        { clave: 'titulo_recomendaciones', etiqueta: 'Título de recomendaciones' },
        { clave: 'recomendacion', etiqueta: 'Recomendación', largo: true },
        { clave: 'recomendacion_contrato', etiqueta: 'A nombre de quién va el contrato', largo: true },
        { clave: 'formula_cierre', etiqueta: 'Fórmula de cierre' },
        { clave: 'hoja_ruta_texto', etiqueta: 'Hoja de ruta' },
        { clave: 'adjuntos', etiqueta: 'Adjuntos' },
        { clave: 'copia', etiqueta: 'Copia' }
    ]
};

const EVENTO = [
    { clave: 'evento_nombre_mayusculas', descripcion: 'Nombre del evento en mayúsculas' },
    { clave: 'evento_nombre', descripcion: 'Nombre del evento' },
    { clave: 'fechas_evento_texto', descripcion: 'Fecha(s) del evento' },
    { clave: 'espacios_texto', descripcion: 'Espacio(s) arrendados' }
];
const ARRENDATARIO = [
    { clave: 'arrendatario_nombre', descripcion: 'Nombre del arrendatario' },
    { clave: 'arrendatario_ci', descripcion: 'CI del arrendatario' }
];
const VARIABLES = {
    cabecera: EVENTO,
    desarrollo: [
        ...EVENTO,
        { clave: 'fecha_solicitud_texto', descripcion: 'Fecha de la nota de solicitud' },
        { clave: 'solicitante', descripcion: 'Quien firma la solicitud' },
        { clave: 'cite_respuesta', descripcion: 'CITE de la nota de respuesta' },
        { clave: 'codigo_cotizacion', descripcion: 'Código de la cotización' },
        { clave: 'fecha_respuesta_texto', descripcion: 'Fecha de la nota de respuesta' },
        { clave: 'monto_total', descripcion: 'Monto total cotizado' },
        { clave: 'monto_total_literal', descripcion: 'Monto total en letras' },
        { clave: 'monto_pagado', descripcion: 'Monto pagado del arrendamiento' },
        { clave: 'monto_pagado_literal', descripcion: 'Monto pagado en letras' },
        { clave: 'porcentaje_pagado', descripcion: '% pagado del monto cotizado' },
        { clave: 'fecha_deposito_texto', descripcion: 'Fecha del último depósito' },
        { clave: 'fecha_acta_texto', descripcion: 'Fecha de la reunión operativa' }
    ],
    cuadro: [
        ...EVENTO,
        ...ARRENDATARIO,
        { clave: 'hora_evento_inicio', descripcion: 'Hora de inicio del evento (acta)' },
        { clave: 'hora_evento_fin', descripcion: 'Hora de fin del evento (acta)' },
        { clave: 'monto_total', descripcion: 'Monto de arrendamiento' },
        { clave: 'monto_total_literal', descripcion: 'Monto de arrendamiento en letras' },
        { clave: 'monto_garantia', descripcion: 'Monto de la garantía' },
        { clave: 'monto_garantia_literal', descripcion: 'Monto de la garantía en letras' },
        { clave: 'porcentaje_garantia', descripcion: '% de garantía' },
        { clave: 'cuenta_garantia_numero', descripcion: 'N° de la cuenta de garantía' },
        { clave: 'cuenta_garantia_titular', descripcion: 'Titular de la cuenta de garantía' },
        { clave: 'monto_pagado', descripcion: 'Monto pagado del arrendamiento' },
        { clave: 'monto_pagado_literal', descripcion: 'Monto pagado en letras' },
        { clave: 'cuenta_arrendamiento_numero', descripcion: 'N° de la cuenta de arrendamiento' },
        { clave: 'cuenta_arrendamiento_titular', descripcion: 'Titular de la cuenta de arrendamiento' },
        { clave: 'entrega_texto', descripcion: 'Entrega (fecha y hora de inicio del montaje)' },
        { clave: 'montaje_texto', descripcion: 'Montaje (acta)' },
        { clave: 'desmontaje_texto', descripcion: 'Desmontaje (acta)' },
        { clave: 'devolucion_texto', descripcion: 'Devolución (acta)' }
    ],
    cierre: [
        ...EVENTO,
        ...ARRENDATARIO,
        { clave: 'contacto_nombre', descripcion: 'Nombre del contacto' },
        { clave: 'contacto_celular', descripcion: 'Celular del contacto' },
        { clave: 'hoja_ruta', descripcion: 'N° de hoja de ruta' }
    ]
};

const marca = (clave) => '{' + clave + '}';

const actualizar = (clave, valor) => emit('update:modelValue', { ...props.modelValue, [clave]: valor });
const lista = (clave) => (Array.isArray(props.modelValue?.[clave]) ? props.modelValue[clave] : []);

const editarItem = (clave, idx, valor) => actualizar(clave, lista(clave).map((item, i) => (i === idx ? valor : item)));
const agregar = (clave, item) => actualizar(clave, [...lista(clave), item]);
const quitar = (clave, idx) => actualizar(clave, lista(clave).filter((_, i) => i !== idx));
const mover = (clave, idx, paso) => {
    const nueva = [...lista(clave)];
    [nueva[idx], nueva[idx + paso]] = [nueva[idx + paso], nueva[idx]];
    actualizar(clave, nueva);
};

const editarFila = (idx, cambios) => editarItem('filas_resumen', idx, { ...lista('filas_resumen')[idx], ...cambios });
const editarParrafoFila = (idx, pIdx, valor) => editarFila(idx, { parrafos: (lista('filas_resumen')[idx].parrafos || []).map((p, i) => (i === pIdx ? valor : p)) });
const quitarParrafoFila = (idx, pIdx) => editarFila(idx, { parrafos: (lista('filas_resumen')[idx].parrafos || []).filter((_, i) => i !== pIdx) });
</script>
