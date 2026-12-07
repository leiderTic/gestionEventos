<template><template v-for="(tramo, i) in tramos" :key="i"><br v-if="tramo.salto" /><b v-else-if="tramo.negrita"><template v-for="(parte, j) in tramo.partes" :key="j"><span v-if="parte.variable && claseVariable" :class="claseVariable">{{ parte.texto }}</span><template v-else>{{ parte.texto }}</template></template></b><template v-else><template v-for="(parte, j) in tramo.partes" :key="j"><span v-if="parte.variable && claseVariable" :class="claseVariable">{{ parte.texto }}</span><template v-else>{{ parte.texto }}</template></template></template></template></template>

<script setup>
// Texto estático de la plantilla con sus datos: {clave}, **negrita** y [tramo opcional] (utils/textoPlantilla.js).
// Sin resaltado los datos van como texto plano: un <span> extra le da a DomPDF un punto de corte de línea que el texto no tiene.
import { computed } from 'vue';
import { segmentarTextoPlantilla } from '@/utils/textoPlantilla';

const props = defineProps({
    texto: { type: String, default: '' },
    datos: { type: Object, default: () => ({}) },
    claseVariable: { type: String, default: '' }
});

const tramos = computed(() => segmentarTextoPlantilla(props.texto, props.datos));
</script>
