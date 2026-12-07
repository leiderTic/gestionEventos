<template>
    <div class="space-y-3 text-xs">
        <details class="p-2.5 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700">
            <summary class="font-bold text-surface-700 dark:text-surface-300 cursor-pointer">
                <i class="pi pi-info-circle text-primary mr-1"></i> Cómo escribir los textos
            </summary>
            <div class="pt-2 space-y-2 text-sm text-surface-600 dark:text-surface-400">
                <p class="m-0">
                    <b>{clave}</b> inserta un dato del documento · <b>**texto**</b> va en negrita ·
                    <b>[ ... ]</b> se omite si algún dato que contiene está vacío · Enter hace un salto de línea.
                </p>
                <div class="grid grid-cols-1 gap-1">
                    <div v-for="v in VARIABLES_NOTA_RESPUESTA" :key="v.clave" class="flex items-baseline gap-2">
                        <span class="text-xs font-bold text-primary shrink-0">{{ '{' + v.clave + '}' }}</span>
                        <span>{{ v.descripcion }}</span>
                    </div>
                </div>
            </div>
        </details>

        <div v-for="campo in campos" :key="campo.clave">
            <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">{{ campo.etiqueta }}</label>
            <InputText
                v-if="campo.linea"
                :model-value="modelValue?.[campo.clave] ?? ''"
                fluid
                class="text-xs"
                @update:model-value="(valor) => actualizar(campo.clave, valor)"
            />
            <Textarea
                v-else
                :model-value="modelValue?.[campo.clave] ?? ''"
                :rows="campo.filas || 3"
                fluid
                autoResize
                class="text-xs"
                @update:model-value="(valor) => actualizar(campo.clave, valor)"
            />
        </div>
    </div>
</template>

<script setup>
// Textos estáticos de las notas de respuesta a cotización (contenido_estatico de la plantilla).
// Normativa, despedida y fórmula de cierre se editan en la pestaña Firmas.
import { computed } from 'vue';
import { VARIABLES_NOTA_RESPUESTA } from '@/utils/textoPlantilla';

const props = defineProps({
    modelValue: { type: Object, default: () => ({}) },
    // tipo_estructura de la plantilla: cada formato oficial tiene sus propios textos
    tipoEstructura: { type: String, default: 'arrendamiento' }
});
const emit = defineEmits(['update:modelValue']);

const ENCABEZADO = [
    { clave: 'referencia', etiqueta: 'Referencia (REF.:)', linea: true },
    { clave: 'saludo', etiqueta: 'Saludo', linea: true }
];
const CIERRE = [
    { clave: 'canales_intro', etiqueta: 'Introducción a los canales oficiales' },
    { clave: 'pie_adjuntos', etiqueta: 'Adjuntos y copias (al pie de la firma)', filas: 2 }
];

// Orden en que aparecen en cada nota
const CAMPOS_POR_TIPO = {
    arrendamiento: [
        { clave: 'parrafo_agradecimiento', etiqueta: 'Párrafo de agradecimiento' },
        { clave: 'parrafo_disponibilidad', etiqueta: 'Párrafo de disponibilidad', filas: 5 },
        { clave: 'parrafo_formalizacion', etiqueta: 'Párrafo de formalización' },
        { clave: 'inciso_anticipo', etiqueta: 'Inciso A: anticipo', filas: 4 },
        { clave: 'inciso_documentacion', etiqueta: 'Inciso B: documentación legal (antes de los requisitos)' },
        { clave: 'inciso_facturacion', etiqueta: 'Inciso C: datos para la facturación' },
        { clave: 'parrafo_saldo', etiqueta: 'Párrafo del saldo' },
        { clave: 'inciso_saldo', etiqueta: 'Inciso A: saldo', filas: 4 },
        { clave: 'inciso_garantia', etiqueta: 'Inciso B: garantía', filas: 4 }
    ],
    servicios: [
        { clave: 'parrafo_solicitud', etiqueta: 'Párrafo de la solicitud', filas: 4 },
        { clave: 'parrafo_formalizacion', etiqueta: 'Párrafo de formalización' },
        { clave: 'vineta_pago', etiqueta: 'Viñeta: pago total', filas: 4 },
        { clave: 'vineta_garantia', etiqueta: 'Viñeta: garantía', filas: 4 },
        { clave: 'parrafo_documentacion', etiqueta: 'Párrafo de documentación (antes de los requisitos)' }
    ]
};

const campos = computed(() => [...ENCABEZADO, ...(CAMPOS_POR_TIPO[props.tipoEstructura] || []), ...CIERRE]);

const actualizar = (clave, valor) => {
    emit('update:modelValue', { ...props.modelValue, [clave]: valor });
};
</script>
