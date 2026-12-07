<template>
    <div class="space-y-3 text-xs">
        <!-- ENCABEZADO E INFORMACIÓN GENERAL -->
        <template v-if="seccion === 'encabezado'">
            <div class="grid grid-cols-1 gap-2.5">
                <div>
                    <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Título superior</label>
                    <InputText :model-value="modelValue.titulo_superior" fluid class="text-xs" @update:model-value="(v) => actualizar('titulo_superior', v)" />
                </div>
                <div>
                    <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Nombre del documento</label>
                    <InputText :model-value="modelValue.subtitulo_documento" fluid class="text-xs" @update:model-value="(v) => actualizar('subtitulo_documento', v)" />
                </div>
                <div>
                    <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Lugar por defecto</label>
                    <InputText :model-value="modelValue.lugar_default" fluid class="text-xs" @update:model-value="(v) => actualizar('lugar_default', v)" />
                    <p class="text-xs text-muted-color mt-1 mb-0">Se precarga en el acta; quien la llena puede cambiarlo.</p>
                </div>
            </div>
            <div class="pt-3 border-t border-surface-200 dark:border-surface-700 space-y-2">
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase">Título de la sección</label>
                <InputText :model-value="modelValue.titulo_info_general" fluid class="text-xs" @update:model-value="(v) => actualizar('titulo_info_general', v)" />
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase pt-1">Rótulos (el dato llega de la cotización)</label>
                <div v-for="(fila, idx) in lista('filas_info_general')" :key="fila.codigo || idx" class="flex items-center gap-2">
                    <span class="w-5 text-center font-bold text-primary shrink-0">{{ idx + 1 }}</span>
                    <InputText :model-value="fila.etiqueta" fluid class="text-xs" @update:model-value="(v) => editarItem('filas_info_general', idx, { etiqueta: v })" />
                </div>
            </div>
        </template>

        <!-- AGENDA: TEMAS FIJOS -->
        <template v-else-if="seccion === 'agenda'">
            <div>
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Título de la sección</label>
                <InputText :model-value="modelValue.titulo_agenda" fluid class="text-xs" @update:model-value="(v) => actualizar('titulo_agenda', v)" />
            </div>
            <p class="text-xs text-muted-color m-0">
                Temas que van en toda acta, tal como se imprimen (el formulario no los modifica). <b>**texto**</b> va en negrita.
            </p>
            <div
                v-for="(tema, idx) in lista('temas_agenda')"
                :key="idx"
                class="p-2.5 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-primary">Tema {{ idx + 1 }}</span>
                    <div class="flex items-center gap-1">
                        <Button icon="pi pi-arrow-up" text rounded size="small" :disabled="idx === 0" @click="mover('temas_agenda', idx, -1)" />
                        <Button icon="pi pi-arrow-down" text rounded size="small" :disabled="idx === lista('temas_agenda').length - 1" @click="mover('temas_agenda', idx, 1)" />
                        <Button icon="pi pi-trash" text rounded size="small" severity="danger" @click="quitar('temas_agenda', idx)" />
                    </div>
                </div>
                <Textarea :model-value="tema.texto" rows="2" autoResize fluid class="text-xs" @update:model-value="(v) => editarItem('temas_agenda', idx, { texto: v })" />
            </div>
            <Button label="Agregar tema" icon="pi pi-plus" size="small" text @click="agregar('temas_agenda', { texto: '' })" />
        </template>

        <!-- CUMPLIMIENTO DE CONDICIONES: ACTIVIDADES FIJAS -->
        <template v-else-if="seccion === 'condiciones'">
            <div>
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Título de la sección</label>
                <InputText :model-value="modelValue.titulo_condiciones" fluid class="text-xs" @update:model-value="(v) => actualizar('titulo_condiciones', v)" />
            </div>
            <p class="text-xs text-muted-color m-0">Actividades que van en toda acta; la fecha y los horarios se registran en el formulario.</p>
            <div v-for="(act, idx) in lista('actividades_condiciones')" :key="act.codigo || `nueva-${idx}`" class="flex items-center gap-1.5">
                <span class="w-5 text-center font-bold text-primary shrink-0">{{ idx + 1 }}</span>
                <InputText :model-value="act.nombre" fluid class="text-xs" @update:model-value="(v) => editarItem('actividades_condiciones', idx, { nombre: v })" />
                <Button icon="pi pi-arrow-up" text rounded size="small" :disabled="idx === 0" @click="mover('actividades_condiciones', idx, -1)" />
                <Button icon="pi pi-arrow-down" text rounded size="small" :disabled="idx === lista('actividades_condiciones').length - 1" @click="mover('actividades_condiciones', idx, 1)" />
                <Button icon="pi pi-trash" text rounded size="small" severity="danger" @click="quitar('actividades_condiciones', idx)" />
            </div>
            <Button label="Agregar actividad" icon="pi pi-plus" size="small" text @click="agregar('actividades_condiciones', { codigo: null, nombre: '' })" />
            <div class="pt-3 border-t border-surface-200 dark:border-surface-700">
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Nota bajo la tabla</label>
                <InputText :model-value="modelValue.nota_horarios" fluid class="text-xs" @update:model-value="(v) => actualizar('nota_horarios', v)" />
            </div>
        </template>

        <!-- FIRMAS DE ASISTENTES -->
        <template v-else-if="seccion === 'firmas'">
            <div>
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Título del grupo del organizador</label>
                <InputText :model-value="modelValue.titulo_firmas_organizador" fluid class="text-xs" @update:model-value="(v) => actualizar('titulo_firmas_organizador', v)" />
            </div>
            <div>
                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Título del grupo del personal</label>
                <InputText :model-value="modelValue.titulo_firmas_cfcm" fluid class="text-xs" @update:model-value="(v) => actualizar('titulo_firmas_cfcm', v)" />
            </div>
            <p class="text-xs text-muted-color m-0">Cada grupo dibuja una fila por asistente registrado en el acta (mínimo una).</p>
        </template>
    </div>
</template>

<script setup>
// Contenido fijo del Acta de Reunión Operativa (contenido_estatico de su plantilla). Los `codigo` de rótulos y
// actividades son llaves de las reglas de precarga del formulario: aquí se edita el texto, nunca el código.
const props = defineProps({
    modelValue: { type: Object, default: () => ({}) },
    seccion: { type: String, required: true }
});
const emit = defineEmits(['update:modelValue']);

const actualizar = (clave, valor) => emit('update:modelValue', { ...props.modelValue, [clave]: valor });
const lista = (clave) => (Array.isArray(props.modelValue?.[clave]) ? props.modelValue[clave] : []);

const editarItem = (clave, idx, cambios) => {
    const nueva = lista(clave).map((item, i) => (i === idx ? { ...item, ...cambios } : item));
    actualizar(clave, nueva);
};
const agregar = (clave, item) => actualizar(clave, [...lista(clave), item]);
const quitar = (clave, idx) => actualizar(clave, lista(clave).filter((_, i) => i !== idx));
const mover = (clave, idx, paso) => {
    const nueva = [...lista(clave)];
    [nueva[idx], nueva[idx + paso]] = [nueva[idx + paso], nueva[idx]];
    actualizar(clave, nueva);
};
</script>
