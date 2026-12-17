<template>
    <!-- Hora 'HH:MM': se elige con el selector o se escribe con el teclado -->
    <DatePicker
        :model-value="fecha"
        timeOnly
        hourFormat="24"
        fluid
        :pt="{ pcInputText: { root: { inputmode: 'numeric', maxlength: 5 } } }"
        @update:model-value="alElegir"
        @input="alEscribir"
        @keydown="(e) => e.code.endsWith('Enter') && aplicar()"
        @blur="aplicar"
    />
</template>

<script setup>
import { computed } from 'vue';

// PrimeVue 4.5.5 no interpreta lo que se escribe en formato de 24 horas (solo con a. m./p. m.) y lo borra al
// salir del campo; por eso el texto se lee aquí. Lo demás (placeholder, showClear, invalid...) pasa al DatePicker.
const props = defineProps({ modelValue: { type: String, default: '' } });
const emit = defineEmits(['update:modelValue']);

const aTexto = (h, m) => `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;

const fecha = computed(() => {
    if (!props.modelValue) return null;
    const [h, m] = props.modelValue.split(':').map(Number);
    const d = new Date();
    d.setHours(h, m, 0, 0);
    return d;
});

/** '8', '830', '0830', '8:30' → 'HH:MM'; null si no es una hora (el campo vuelve al valor anterior). */
const leerHora = (texto) => {
    const partes = String(texto || '').trim().match(/^(\d{1,2})(?:[:.]?(\d{2}))?$/);
    if (!partes) return null;
    const [h, m] = [Number(partes[1]), Number(partes[2] || 0)];
    return h < 24 && m < 60 ? aTexto(h, m) : null;
};

// Lo tecleado y aún no aplicado: al salir, el DatePicker ya restauró su texto y no se puede leer del campo
let escrito = '';

const aplicar = () => {
    const hora = leerHora(escrito);
    escrito = '';
    if (hora && hora !== props.modelValue) emit('update:modelValue', hora);
};

// Elegida en el selector o borrada: reemplaza lo que se estaba escribiendo
const alElegir = (d) => {
    escrito = '';
    emit('update:modelValue', d ? aTexto(d.getHours(), d.getMinutes()) : '');
};

// Con las cuatro cifras escritas se aplica al momento; una hora corta ('8', '830') al salir o con Enter
const alEscribir = (evento) => {
    escrito = evento.target.value;
    if (/^\d{2}:?\d{2}$/.test(escrito)) aplicar();
};
</script>
