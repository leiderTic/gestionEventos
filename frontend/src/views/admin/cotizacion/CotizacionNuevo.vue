<template>
    <div class="card p-0 overflow-hidden">
        <Toast />
        <!-- Componente Stepper de PrimeVue para manejar los 4 pasos definidos -->
        <Stepper v-model:value="activeStep" class="w-full">

            <!-- Lista de Pestañas (Header del Wizard con navegación protegida) -->
            <StepList class="bg-surface-0 dark:bg-surface-900 border-b border-surface">
                <Step :value="1">1. Datos del Evento</Step>
                <Step :value="2" :disabled="!isStep1Valid">2. Espacios</Step>
                <Step :value="3" :disabled="!isStep1Valid || !isStep2Valid">3. Servicios (Opcional)</Step>
                <Step :value="4" :disabled="!isStep1Valid || !isStep2Valid">4. Resumen</Step>
            </StepList>

            <!-- Contenedor general de todos los Paneles (Vistas de cada paso) -->
            <StepPanels class="p-6 md:px-10">

                <!-- ============================================== -->
                <!-- PASO 1: DATOS DEL EVENTO                       -->
                <!-- ============================================== -->
                                <!-- ============================================== -->
                <!-- PASO 1: DATOS DEL EVENTO                       -->
                <!-- ============================================== -->
                <StepPanel :value="1" v-slot="{ activateCallback }">
                    <div class="flex flex-col gap-6">

                        <!-- CABECERA INSTITUCIONAL DEL PASO 1 -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-surface-200 dark:border-surface-800">
                            <div>
                                <h2 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0">
                                    Apertura de Trámite y Datos del Evento
                                </h2>
                                <p class="text-xs text-surface-500 m-0 mt-0.5">
                                    Complete los datos de la entidad solicitante, cronograma y documentos base para iniciar la cotización.
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="text-xs font-semibold px-2.5 py-1 rounded-full border transition-colors inline-flex items-center gap-1.5"
                                    :class="isStep1Valid 
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-400 dark:border-emerald-800' 
                                        : 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/30 dark:text-amber-400 dark:border-amber-800'"
                                >
                                    <i :class="isStep1Valid ? 'pi pi-check-circle' : 'pi pi-clock'" />
                                    <span>{{ isStep1Valid ? 'Paso 1 completado' : 'Faltan datos obligatorios' }}</span>
                                </span>
                            </div>
                        </div>

                        <!-- DISTRIBUCIÓN EN 2 COLUMNAS (50% / 50%) CON PANELES ESTRUCTURADOS -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8 items-stretch">

                            <!-- COLUMNA IZQUIERDA: CLIENTE / INSTITUCIÓN Y DOCUMENTOS BASE -->
                            <div class="flex flex-col rounded-2xl border border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-800/20 p-5 sm:p-6 gap-5 justify-between">
                                <div class="flex flex-col gap-5">
                                    <!-- Cabecera de la columna izquierda -->
                                    <div class="flex items-center justify-between pb-3 border-b border-surface-200 dark:border-surface-700">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                                                <i class="pi pi-building text-sm" />
                                            </div>
                                            <div>
                                                <h3 class="text-sm font-bold text-surface-900 dark:text-surface-0 m-0">
                                                    Entidad Solicitante y Documentación
                                                </h3>
                                                <p class="text-xs text-surface-500 m-0">
                                                    Persona natural o jurídica requirente del servicio
                                                </p>
                                            </div>
                                        </div>
                                        <span class="text-xs text-red-500 font-semibold">* Requerido</span>
                                    </div>

                                    <!-- BLOQUE 1: Cliente / Institución -->
                                    <div class="flex flex-col gap-2">
                                        <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                                            Cliente o Institución Solicitante <span class="text-red-500">*</span>
                                        </label>

                                        <div class="flex gap-2 items-center w-full">
                                            <Select
                                                v-model="cotizacion.entidad_id"
                                                :options="entidades"
                                                optionValue="id"
                                                filter
                                                placeholder="Buscar por nombre, razón social o NIT/CI..."
                                                class="flex-1 text-xs"
                                                @change="onEntidadChange"
                                            >
                                                <template #value="slotProps">
                                                    <div v-if="slotProps.value" class="flex items-center gap-2 font-medium">
                                                        <i
                                                            :class="selectedEntidad?.tipo === 'institucion' ? 'pi pi-building' : 'pi pi-user'"
                                                            class="text-surface-500 text-xs"
                                                        />
                                                        <span class="truncate">{{ selectedEntidad?.nombre }}</span>
                                                    </div>
                                                    <span v-else>{{ slotProps.placeholder }}</span>
                                                </template>
                                                <template #option="slotProps">
                                                    <div class="flex items-center justify-between gap-3 w-full">
                                                        <span class="font-medium text-surface-900 dark:text-surface-0 text-xs">
                                                            {{ slotProps.option.nombre }}
                                                        </span>
                                                        <span class="text-xs text-surface-500 font-mono">
                                                            {{ slotProps.option.nit || 'S/N' }} · {{ slotProps.option.tipo === 'institucion' ? 'Institución' : 'Persona' }}
                                                        </span>
                                                    </div>
                                                </template>
                                            </Select>
                                            <Button
                                                label="+ Cliente"
                                                icon="pi pi-user-plus"
                                                severity="secondary"
                                                outlined
                                                class="shrink-0 text-xs font-semibold"
                                                v-tooltip.top="'Registrar cliente (persona natural)'"
                                                @click="openModalNuevoCliente"
                                            />
                                            <Button
                                                label="+ Institución"
                                                icon="pi pi-building"
                                                severity="secondary"
                                                outlined
                                                class="shrink-0 text-xs font-semibold"
                                                v-tooltip.top="'Registrar institución o empresa'"
                                                @click="openModalNuevaInstitucion"
                                            />
                                        </div>

                                        <!-- Tarjeta Visual del Cliente / Institución Seleccionada -->
                                        <div
                                            v-if="selectedEntidad"
                                            class="border border-surface-200 dark:border-surface-700 shadow-sm rounded-xl p-4 bg-white dark:bg-surface-900 relative mt-1 transition-all"
                                        >
                                            <!-- Botón de acción Cerrar en top-right -->
                                            <div class="absolute top-3 right-3 flex items-center">
                                                <Button
                                                    icon="pi pi-times"
                                                    text
                                                    rounded
                                                    class="w-7 h-7 !p-0 text-surface-400 hover:text-surface-800 dark:hover:text-surface-200"
                                                    title="Cambiar cliente"
                                                    aria-label="Cambiar cliente"
                                                    @click="deseleccionarEntidad"
                                                />
                                            </div>

                                            <!-- Información Principal con Avatar -->
                                            <div class="flex items-center gap-3.5 mb-3.5 pr-8">
                                                <Avatar
                                                    :icon="selectedEntidad.tipo === 'institucion' ? 'pi pi-building' : 'pi pi-user'"
                                                    size="large"
                                                    shape="circle"
                                                    class="bg-primary/10 text-primary border border-primary/20 shrink-0"
                                                />
                                                <div class="flex flex-col min-w-0">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="font-bold text-sm text-surface-900 dark:text-surface-0 leading-tight truncate">
                                                            {{ selectedEntidad.nombre }}
                                                        </span>
                                                        <Tag
                                                            :value="selectedEntidad.tipo === 'institucion' ? 'Institución' : 'Persona Natural'"
                                                            :severity="selectedEntidad.tipo === 'institucion' ? 'info' : 'secondary'"
                                                            class="text-xs px-2 py-0"
                                                        />
                                                        <Tag
                                                            v-if="selectedEntidad.isNew"
                                                            value="En borrador"
                                                            severity="warn"
                                                            class="text-xs px-2 py-0"
                                                        />
                                                    </div>
                                                    <span class="text-xs text-primary font-medium flex items-center gap-1 mt-1">
                                                        <i class="pi pi-id-card text-xs" />
                                                        CI/NIT: {{ selectedEntidad.nit || 'Sin registro' }}
                                                    </span>
                                                </div>
                                            </div>

                                            <!-- Pills de Teléfono y Email -->
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-surface-600 dark:text-surface-300 border-t border-surface-100 dark:border-surface-800 pt-3">
                                                <div class="flex items-center gap-2 font-medium bg-surface-100 dark:bg-surface-800/80 p-2.5 rounded-lg min-w-0">
                                                    <i class="pi pi-phone text-primary text-xs shrink-0" />
                                                    <span class="truncate">{{ selectedEntidad.telefono || 'Sin teléfono registrado' }}</span>
                                                </div>
                                                <div class="flex items-center gap-2 font-medium bg-surface-100 dark:bg-surface-800/80 p-2.5 rounded-lg min-w-0">
                                                    <i class="pi pi-envelope text-primary text-xs shrink-0" />
                                                    <span class="truncate">{{ selectedEntidad.email || 'Sin correo registrado' }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Placeholder si no hay cliente seleccionado -->
                                        <div
                                            v-else
                                            class="p-4 border border-dashed border-surface-300 dark:border-surface-700 rounded-xl bg-white/70 dark:bg-surface-900/60 text-center flex flex-col items-center justify-center gap-1.5"
                                        >
                                            <i class="pi pi-id-card text-2xl text-surface-400" />
                                            <span class="text-xs text-surface-500 font-medium">
                                                Seleccione un cliente registrado o cree uno nuevo para continuar.
                                            </span>
                                        </div>
                                    </div>

                                    <!-- BLOQUE 2: Persona de Contacto (si es Institución) -->
                                    <div
                                        v-if="selectedEntidad?.tipo === 'institucion'"
                                        class="flex flex-col gap-2 pt-3 border-t border-surface-200 dark:border-surface-700"
                                    >
                                        <div class="flex items-center justify-between">
                                            <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                                                Persona de Contacto <span class="text-red-500">*</span>
                                            </label>
                                            <span class="text-xs text-surface-500">
                                                Representante institucional
                                            </span>
                                        </div>

                                        <div class="flex gap-2 items-center w-full">
                                            <Select
                                                v-model="cotizacion.contacto_id"
                                                :options="personasOptions"
                                                optionValue="id"
                                                optionLabel="nombre"
                                                filter
                                                placeholder="Seleccione persona de contacto..."
                                                class="flex-1 text-xs"
                                                :disabled="!personasOptions.length"
                                            >
                                                <template #value="slotProps">
                                                    <div v-if="slotProps.value" class="flex items-center gap-2 font-medium">
                                                        <i class="pi pi-user text-surface-500 text-xs" />
                                                        <span class="truncate">
                                                            {{ personasOptions.find(e => e.id === slotProps.value)?.nombre }}
                                                        </span>
                                                    </div>
                                                    <span v-else-if="!personasOptions.length">Sin contactos registrados en esta institución</span>
                                                    <span v-else>{{ slotProps.placeholder }}</span>
                                                </template>
                                                <template #option="slotProps">
                                                    <div class="flex items-center justify-between gap-3 w-full">
                                                        <span class="font-medium text-surface-900 dark:text-surface-0 text-xs">
                                                            {{ slotProps.option.nombre }}
                                                        </span>
                                                        <span class="text-xs text-surface-500 font-mono">
                                                            {{ slotProps.option.nit || 'S/N' }}
                                                        </span>
                                                    </div>
                                                </template>
                                            </Select>
                                            <Button
                                                label="Agregar contacto"
                                                icon="pi pi-plus"
                                                severity="secondary"
                                                outlined
                                                class="shrink-0 text-xs font-semibold"
                                                @click="openModalNuevoContacto"
                                            />
                                        </div>

                                        <!-- Tarjeta Visual del Contacto Seleccionado -->
                                        <div
                                            v-if="selectedContacto"
                                            class="border border-surface-200 dark:border-surface-700 shadow-sm rounded-xl p-4 bg-white dark:bg-surface-900 relative mt-1 transition-all"
                                        >
                                            <!-- Botón de acción Cerrar en top-right -->
                                            <div class="absolute top-3 right-3 flex items-center">
                                                <Button
                                                    icon="pi pi-times"
                                                    text
                                                    rounded
                                                    class="w-7 h-7 !p-0 text-surface-400 hover:text-surface-800 dark:hover:text-surface-200"
                                                    title="Quitar contacto"
                                                    aria-label="Quitar contacto"
                                                    @click="deseleccionarContacto"
                                                />
                                            </div>

                                            <!-- Información Principal con Avatar -->
                                            <div class="flex items-center gap-3.5 mb-3.5 pr-8">
                                                <Avatar
                                                    icon="pi pi-user"
                                                    size="large"
                                                    shape="circle"
                                                    class="bg-primary/10 text-primary border border-primary/20 shrink-0"
                                                />
                                                <div class="flex flex-col min-w-0">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="font-bold text-sm text-surface-900 dark:text-surface-0 leading-tight truncate">
                                                            {{ selectedContacto.nombre }}
                                                        </span>
                                                        <Tag
                                                            value="Representante"
                                                            severity="secondary"
                                                            class="text-xs px-2 py-0"
                                                        />
                                                        <Tag
                                                            v-if="selectedContacto.isNew"
                                                            value="En borrador"
                                                            severity="warn"
                                                            class="text-xs px-2 py-0"
                                                        />
                                                    </div>
                                                    <span class="text-xs text-primary font-medium flex items-center gap-1 mt-1">
                                                        <i class="pi pi-id-card text-xs" />
                                                        CI: {{ selectedContacto.nit || 'Sin CI' }}
                                                    </span>
                                                </div>
                                            </div>

                                            <!-- Pills de Teléfono y Email del Contacto -->
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-surface-600 dark:text-surface-300 border-t border-surface-100 dark:border-surface-800 pt-3">
                                                <div class="flex items-center gap-2 font-medium bg-surface-100 dark:bg-surface-800/80 p-2.5 rounded-lg min-w-0">
                                                    <i class="pi pi-phone text-primary text-xs shrink-0" />
                                                    <span class="truncate">{{ selectedContacto.telefono || 'Sin teléfono' }}</span>
                                                </div>
                                                <div class="flex items-center gap-2 font-medium bg-surface-100 dark:bg-surface-800/80 p-2.5 rounded-lg min-w-0">
                                                    <i class="pi pi-envelope text-primary text-xs shrink-0" />
                                                    <span class="truncate">{{ selectedContacto.email || 'Sin correo' }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- BLOQUE 3: Documentos Base del Expediente (Obligatorios) -->
                                    <div class="pt-4 border-t border-surface-200 dark:border-surface-700 flex flex-col gap-3">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider block">
                                                    Documentos Base de Apertura (PDF) <span class="text-red-500">* Obligatorio</span>
                                                </span>
                                                <span class="text-xs text-surface-500">
                                                    Ambos documentos son indispensables para iniciar el trámite formal (máx. 10 MB por archivo).
                                                </span>
                                            </div>
                                            <Tag
                                                :value="archivoSolicitud && archivoHabilitacion ? 'Completos (2/2)' : 'Pendientes'"
                                                :severity="archivoSolicitud && archivoHabilitacion ? 'success' : 'danger'"
                                                class="text-xs px-2 py-0.5 shrink-0"
                                            />
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                            <!-- Tarjeta 1: Solicitud de Arrendamiento -->
                                            <div class="p-3.5 rounded-xl bg-white dark:bg-surface-900 border border-surface-200 dark:border-surface-700 shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm">
                                                <!-- Encabezado del Documento -->
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="flex items-center gap-2.5 min-w-0">
                                                        <div class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                                                            <i class="pi pi-file-pdf text-base" />
                                                        </div>
                                                        <div class="min-w-0">
                                                            <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                                                1. Solicitud de Arrendamiento <span class="text-red-500">*</span>
                                                            </p>
                                                            <p v-if="archivoSolicitud" class="text-xs text-emerald-700 dark:text-emerald-400 font-semibold truncate m-0">
                                                                {{ archivoSolicitud.name }} ({{ formatFileSize(archivoSolicitud.size) }})
                                                            </p>
                                                            <p v-else class="text-xs text-surface-500 truncate m-0">
                                                                Formulario de requerimiento
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <Tag
                                                        :value="archivoSolicitud ? 'Adjunto' : 'Pendiente'"
                                                        :severity="archivoSolicitud ? 'success' : 'warn'"
                                                        class="text-xs px-2 py-0.5 shrink-0"
                                                    />
                                                </div>

                                                <!-- Miniatura Interactiva Nativa (0 KB JS, Ultra-ligera) -->
                                                <div v-if="archivoSolicitud" class="relative group rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[140px]">
                                                    <!-- Iframe nativo del navegador con primera página del PDF -->
                                                    <iframe
                                                        v-if="urlBlobSolicitud"
                                                        :src="urlBlobSolicitud + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                                                        class="w-full h-[140px] border-0 pointer-events-none select-none bg-white"
                                                        loading="lazy"
                                                    />
                                                    <!-- Capa invisible interactiva para abrir el modal al hacer clic -->
                                                    <div
                                                        class="absolute inset-0 cursor-pointer"
                                                        title="Click para ampliar documento en pantalla completa"
                                                        @click="verDocumentoLocal('solicitud')"
                                                    />
                                                    <!-- Barra oscura inferior translúcida idéntica a imagen 2 -->
                                                    <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                                                        <span class="text-xs text-white font-bold truncate max-w-[50%]">
                                                            {{ archivoSolicitud.name }}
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
                                                    <input type="file" accept="application/pdf,.pdf" class="hidden" @change="onSolicitudSelected" />
                                                </label>

                                                <!-- Botonera de acciones: CONSERVA LOS 3 BOTONES -->
                                                <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-800">
                                                    <!-- Botón 1: Ver -->
                                                    <Button
                                                        v-if="archivoSolicitud"
                                                        label="Ver"
                                                        icon="pi pi-eye"
                                                        severity="secondary"
                                                        outlined
                                                        class="!py-1.5 !px-3 text-xs font-semibold flex-1"
                                                        title="Visualizar documento en modal"
                                                        @click="verDocumentoLocal('solicitud')"
                                                    />

                                                    <!-- Botón 2: Cambiar PDF o Adjuntar PDF -->
                                                    <label class="cursor-pointer inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg border border-surface-300 dark:border-surface-600 hover:bg-surface-100 dark:hover:bg-surface-800 text-xs font-semibold text-surface-700 dark:text-surface-200 transition-colors flex-1 text-center">
                                                        <i class="pi pi-upload text-xs" />
                                                        <span>{{ archivoSolicitud ? 'Cambiar PDF' : 'Adjuntar PDF' }}</span>
                                                        <input type="file" accept="application/pdf,.pdf" class="hidden" @change="onSolicitudSelected" />
                                                    </label>

                                                    <!-- Botón 3: Quitar / Eliminar -->
                                                    <Button
                                                        v-if="archivoSolicitud"
                                                        icon="pi pi-trash"
                                                        text
                                                        rounded
                                                        severity="danger"
                                                        size="small"
                                                        class="shrink-0 w-8 h-8 !p-0"
                                                        title="Quitar archivo adjunto"
                                                        @click="removeSolicitud"
                                                    />
                                                </div>
                                            </div>

                                            <!-- Tarjeta 2: Verificación de Habilitación -->
                                            <div class="p-3.5 rounded-xl bg-white dark:bg-surface-900 border border-surface-200 dark:border-surface-700 shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm">
                                                <!-- Encabezado del Documento -->
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="flex items-center gap-2.5 min-w-0">
                                                        <div class="w-8 h-8 rounded-lg bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                                                            <i class="pi pi-file-pdf text-base" />
                                                        </div>
                                                        <div class="min-w-0">
                                                            <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                                                2. Verificación de Habilitación <span class="text-red-500">*</span>
                                                            </p>
                                                            <p v-if="archivoHabilitacion" class="text-xs text-emerald-700 dark:text-emerald-400 font-semibold truncate m-0">
                                                                {{ archivoHabilitacion.name }} ({{ formatFileSize(archivoHabilitacion.size) }})
                                                            </p>
                                                            <p v-else class="text-xs text-surface-500 truncate m-0">
                                                                Certificación administrativa
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <Tag
                                                        :value="archivoHabilitacion ? 'Adjunto' : 'Pendiente'"
                                                        :severity="archivoHabilitacion ? 'success' : 'warn'"
                                                        class="text-xs px-2 py-0.5 shrink-0"
                                                    />
                                                </div>

                                                <!-- Miniatura Interactiva Nativa (0 KB JS, Ultra-ligera) -->
                                                <div v-if="archivoHabilitacion" class="relative group rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[140px]">
                                                    <!-- Iframe nativo del navegador con primera página del PDF -->
                                                    <iframe
                                                        v-if="urlBlobHabilitacion"
                                                        :src="urlBlobHabilitacion + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                                                        class="w-full h-[140px] border-0 pointer-events-none select-none bg-white"
                                                        loading="lazy"
                                                    />
                                                    <!-- Capa invisible interactiva para abrir el modal al hacer clic -->
                                                    <div
                                                        class="absolute inset-0 cursor-pointer"
                                                        title="Click para ampliar documento en pantalla completa"
                                                        @click="verDocumentoLocal('habilitacion')"
                                                    />
                                                    <!-- Barra oscura inferior translúcida idéntica a imagen 2 -->
                                                    <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                                                        <span class="text-xs text-white font-bold truncate max-w-[50%]">
                                                            {{ archivoHabilitacion.name }}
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
                                                    <input type="file" accept="application/pdf,.pdf" class="hidden" @change="onHabilitacionSelected" />
                                                </label>

                                                <!-- Botonera de acciones: CONSERVA LOS 3 BOTONES -->
                                                <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-800">
                                                    <!-- Botón 1: Ver -->
                                                    <Button
                                                        v-if="archivoHabilitacion"
                                                        label="Ver"
                                                        icon="pi pi-eye"
                                                        severity="secondary"
                                                        outlined
                                                        class="!py-1.5 !px-3 text-xs font-semibold flex-1"
                                                        title="Visualizar documento en modal"
                                                        @click="verDocumentoLocal('habilitacion')"
                                                    />

                                                    <!-- Botón 2: Cambiar PDF o Adjuntar PDF -->
                                                    <label class="cursor-pointer inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg border border-surface-300 dark:border-surface-600 hover:bg-surface-100 dark:hover:bg-surface-800 text-xs font-semibold text-surface-700 dark:text-surface-200 transition-colors flex-1 text-center">
                                                        <i class="pi pi-upload text-xs" />
                                                        <span>{{ archivoHabilitacion ? 'Cambiar PDF' : 'Adjuntar PDF' }}</span>
                                                        <input type="file" accept="application/pdf,.pdf" class="hidden" @change="onHabilitacionSelected" />
                                                    </label>

                                                    <!-- Botón 3: Quitar / Eliminar -->
                                                    <Button
                                                        v-if="archivoHabilitacion"
                                                        icon="pi pi-trash"
                                                        text
                                                        rounded
                                                        severity="danger"
                                                        size="small"
                                                        class="shrink-0 w-8 h-8 !p-0"
                                                        title="Quitar archivo adjunto"
                                                        @click="removeHabilitacion"
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Nota institucional sutil al pie de la columna izquierda -->
                                <div class="p-3 rounded-xl bg-blue-50/70 dark:bg-blue-950/20 border border-blue-200/80 dark:border-blue-900/50 flex items-start gap-2.5 text-xs text-blue-900 dark:text-blue-300 mt-2">
                                    <i class="pi pi-info-circle text-blue-600 dark:text-blue-400 text-sm mt-0.5 shrink-0" />
                                    <span>
                                        La documentación adjuntada respalda la apertura formal del trámite de cotización en el sistema del CFCHM.
                                    </span>
                                </div>
                            </div>

                            <!-- COLUMNA DERECHA: PARÁMETROS DEL EVENTO, CRONOGRAMA Y DESCRIPCIÓN -->
                            <div class="flex flex-col rounded-2xl border border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-800/20 p-5 sm:p-6 gap-5 justify-between">
                                <div class="flex flex-col gap-5">
                                    <!-- Cabecera de la columna derecha -->
                                    <div class="flex items-center justify-between pb-3 border-b border-surface-200 dark:border-surface-700">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                                                <i class="pi pi-calendar text-sm" />
                                            </div>
                                            <div>
                                                <h3 class="text-sm font-bold text-surface-900 dark:text-surface-0 m-0">
                                                    Datos y Fechas del Evento
                                                </h3>
                                                <p class="text-xs text-surface-500 m-0">
                                                    Cronograma y descripción del evento a cotizar
                                                </p>
                                            </div>
                                        </div>
                                        <span class="text-xs text-red-500 font-semibold">* Requerido</span>
                                    </div>

                                    <!-- Categoría de Evento -->
                                    <div class="flex flex-col gap-1.5">
                                        <label for="tipo_evento" class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                                            Categoría de Evento <span class="text-red-500">*</span>
                                        </label>
                                        <Select
                                            id="tipo_evento"
                                            v-model="cotizacion.tipo_evento"
                                            :options="tiposEvento"
                                            optionLabel="descripcion"
                                            optionValue="id"
                                            placeholder="Seleccione la categoría de evento..."
                                            class="w-full text-xs"
                                            @change="onTipoEventoChange"
                                        />
                                    </div>

                                    <!-- Fechas Inicio y Fin lado a lado -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div class="flex flex-col gap-1.5">
                                            <label for="fecha_inicio" class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                                                Fecha de Inicio <span class="text-red-500">*</span>
                                            </label>
                                            <DatePicker
                                                id="fecha_inicio"
                                                v-model="cotizacion.fecha_inicio"
                                                showIcon
                                                fluid
                                                placeholder="dd/mm/aaaa"
                                            />
                                        </div>

                                        <div class="flex flex-col gap-1.5">
                                            <label for="fecha_fin" class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                                                Fecha de Conclusión
                                            </label>
                                            <DatePicker
                                                id="fecha_fin"
                                                v-model="cotizacion.fecha_fin"
                                                showIcon
                                                fluid
                                                placeholder="dd/mm/aaaa"
                                                :minDate="cotizacion.fecha_inicio"
                                            />
                                        </div>
                                    </div>

                                    <!-- Resumen de días por temporada -->
                                    <div class="p-4 rounded-xl border border-surface-200 dark:border-surface-700 bg-white dark:bg-surface-900 shadow-sm">
                                        <div class="flex items-center justify-between pb-2 border-b border-surface-100 dark:border-surface-800 text-xs">
                                            <span class="font-bold text-surface-700 dark:text-surface-200">
                                                Cálculo de Duración y Temporada
                                            </span>
                                            <Tag
                                                v-if="conteoTemporadas.total > 0"
                                                :value="`Duración: ${conteoTemporadas.total} día(s)`"
                                                severity="info"
                                                class="text-xs"
                                            />
                                            <span v-else class="text-surface-400 text-xs">Fechas no definidas</span>
                                        </div>

                                        <div v-if="conteoTemporadas.total > 0" class="grid grid-cols-2 gap-3 pt-3 text-xs">
                                            <div class="flex items-center gap-2.5 p-2 rounded-lg bg-surface-50 dark:bg-surface-800">
                                                <div class="w-3 h-3 rounded-full bg-emerald-500 shrink-0" />
                                                <div>
                                                    <span class="text-surface-500 block text-[11px]">Temporada Baja</span>
                                                    <strong class="text-surface-900 dark:text-surface-0 font-bold text-xs">{{ conteoTemporadas.baja.count }} día(s)</strong>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2.5 p-2 rounded-lg bg-surface-50 dark:bg-surface-800">
                                                <div class="w-3 h-3 rounded-full bg-amber-500 shrink-0" />
                                                <div>
                                                    <span class="text-surface-500 block text-[11px]">Temporada Alta</span>
                                                    <strong class="text-surface-900 dark:text-surface-0 font-bold text-xs">{{ conteoTemporadas.alta.count }} día(s)</strong>
                                                </div>
                                            </div>
                                        </div>
                                        <div v-else class="pt-2 text-xs text-surface-400 text-center">
                                            Seleccione la fecha de inicio para calcular el cronograma según el calendario tarifario.
                                        </div>
                                    </div>

                                    <!-- Nombre o Descripción del Evento -->
                                    <div class="flex flex-col gap-1.5 flex-1">
                                        <label for="descripcion" class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                                            Nombre o Descripción del Evento <span class="text-red-500">*</span>
                                        </label>
                                        <Textarea
                                            id="descripcion"
                                            v-model="cotizacion.descripcion"
                                            rows="5"
                                            autoResize
                                            placeholder="Ej. Feria Internacional del Libro de La Paz 2026, requerimientos técnicos preliminares y montaje..."
                                            class="w-full text-xs"
                                        />
                                    </div>
                                </div>

                                <!-- Resumen o aclaración operativa al pie de la columna derecha -->
                                <div class="p-3 rounded-xl bg-surface-100/70 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 flex items-center justify-between text-xs text-surface-600 dark:text-surface-400 mt-2">
                                    <span class="flex items-center gap-1.5">
                                        <i class="pi pi-shield text-primary text-xs" />
                                        La selección de espacios y tarifas se habilitará en el siguiente paso.
                                    </span>
                                </div>
                            </div>

                        </div>

                        <!-- BARRA INFERIOR DE ACCIÓN -->
                        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-surface-200 dark:border-surface-800">
                            <!-- Indicador de requisitos completos con documentos obligatorios -->
                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <span class="font-semibold text-surface-500 uppercase tracking-wider">Validación:</span>
                                <span class="inline-flex items-center gap-1" :class="cotizacion.entidad_id ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-surface-400'">
                                    <i :class="cotizacion.entidad_id ? 'pi pi-check' : 'pi pi-circle'" class="text-xs" />
                                    Cliente
                                </span>
                                <span v-if="selectedEntidad?.tipo === 'institucion'" class="inline-flex items-center gap-1" :class="cotizacion.contacto_id ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-surface-400'">
                                    <i :class="cotizacion.contacto_id ? 'pi pi-check' : 'pi pi-circle'" class="text-xs" />
                                    Contacto
                                </span>
                                <span class="inline-flex items-center gap-1" :class="cotizacion.tipo_evento ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-surface-400'">
                                    <i :class="cotizacion.tipo_evento ? 'pi pi-check' : 'pi pi-circle'" class="text-xs" />
                                    Categoría
                                </span>
                                <span class="inline-flex items-center gap-1" :class="cotizacion.fecha_inicio ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-surface-400'">
                                    <i :class="cotizacion.fecha_inicio ? 'pi pi-check' : 'pi pi-circle'" class="text-xs" />
                                    Fechas
                                </span>
                                <span class="inline-flex items-center gap-1" :class="archivoSolicitud ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-surface-400'">
                                    <i :class="archivoSolicitud ? 'pi pi-check' : 'pi pi-circle'" class="text-xs" />
                                    1. Solicitud PDF *
                                </span>
                                <span class="inline-flex items-center gap-1" :class="archivoHabilitacion ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-surface-400'">
                                    <i :class="archivoHabilitacion ? 'pi pi-check' : 'pi pi-circle'" class="text-xs" />
                                    2. Habilitación PDF *
                                </span>
                            </div>

                            <Button
                                label="Continuar a Espacios"
                                icon="pi pi-arrow-right"
                                iconPos="right"
                                severity="primary"
                                :disabled="!isStep1Valid"
                                @click="activateCallback(2)"
                            />
                        </div>

                    </div>
                </StepPanel>
                <!-- PASO 2: ESPACIOS (Reservado para siguiente fase) -->
                <!-- ============================================== -->
                <StepPanel :value="2" v-slot="{ activateCallback }">
                    <div class="flex flex-col gap-5">
                        <!-- FILTROS -->
                        <div class="flex flex-wrap gap-4 items-center">
                            <div class="flex flex-wrap gap-2">
                                <Button label="Todos"
                                    :severity="activeTipoEspacio === 'todos' ? 'primary' : 'secondary'"
                                    :outlined="activeTipoEspacio !== 'todos'" class="rounded-full !px-4"
                                    @click="activeTipoEspacio = 'todos'" />
                                <Button v-for="tipo in tipoEspacios" :key="tipo.id" :label="tipo.nombre"
                                    :severity="activeTipoEspacio === tipo.id ? 'primary' : 'secondary'"
                                    :outlined="activeTipoEspacio !== tipo.id" class="rounded-full !px-4"
                                    @click="activeTipoEspacio = tipo.id" />
                            </div>

                            <div class="w-px h-8 bg-surface-200 dark:bg-surface-700 hidden sm:block"></div>

                            <div class="flex flex-wrap gap-2">
                                <Button v-for="bloque in bloquesConEspacios" :key="'bq_' + bloque.id"
                                    :outlined="activeBloque !== bloque.id"
                                    @click="activeBloque = activeBloque === bloque.id ? 'todos' : bloque.id"
                                    class="rounded-full !px-4 hover:shadow-md transition-all font-bold"
                                    :style="activeBloque === bloque.id ? { backgroundColor: bloque.color + '20', borderColor: bloque.color, color: bloque.color } : { color: bloque.color, borderColor: '#e2e8f0' }">
                                    <i class="pi pi-building text-sm mr-2" :style="{ color: bloque.color }"></i> {{
                                        bloque.descripcion
                                    }}
                                </Button>
                            </div>
                        </div>

                        <!-- BANNER DE AVISO DE ESPACIOS OCUPADOS EN LAS FECHAS -->
                        <div v-if="espaciosOcupadosIds.length > 0"
                            class="p-3.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 rounded-xl flex items-start gap-3 text-amber-800 dark:text-amber-200 text-xs">
                            <i class="pi pi-exclamation-triangle text-base text-amber-600 dark:text-amber-400 shrink-0 mt-0.5"></i>
                            <div class="flex-1 leading-relaxed">
                                <span class="font-bold">Aviso de ocupación:</span> Se detectaron <strong>{{ espaciosOcupadosIds.length }} espacio(s) ocupado(s)</strong> en estas fechas por eventos con garantía o reserva confirmada (incluye 1 día previo de montaje y 1 día posterior de desmontaje). Se inhabilitaron para evitar solapamientos.
                            </div>
                        </div>

                        <!-- GRID DE RESULTADOS -->
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mt-2">
                            <div v-for="espacio in filteredEspacios" :key="espacio.id"
                                class="border rounded-xl overflow-hidden transition-all duration-300 relative flex flex-col h-full"
                                :class="{
                                    'border-primary-500 ring-2 ring-primary-500/20 shadow-md bg-primary-50/50 dark:bg-primary-900/10': isEspacioSelected(espacio.id),
                                    'border-red-300 dark:border-red-900/50 bg-red-50/20 dark:bg-red-950/20 opacity-90': espaciosOcupadosIds.includes(espacio.id) && !isEspacioSelected(espacio.id),
                                    'bg-surface-0 dark:bg-surface-900 border-surface-200 dark:border-surface-700 shadow-sm hover:shadow-md': !isEspacioSelected(espacio.id) && !espaciosOcupadosIds.includes(espacio.id)
                                }">

                                <!-- Header Tarjeta -->
                                <div class="px-5 pt-5 pb-3">
                                    <div class="flex justify-between items-start mb-2 gap-2">
                                        <h3
                                            class="font-bold text-lg text-surface-900 dark:text-surface-0 leading-tight flex-1">
                                            <i v-if="isEspacioSelected(espacio.id)"
                                                class="pi pi-check text-primary mr-1 text-sm"></i>
                                            {{ espacio.nombre }}
                                        </h3>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <Tag v-if="espaciosOcupadosIds.includes(espacio.id)" severity="danger" value="Ocupado" class="text-[0.6rem] !px-1.5 !py-0.5" />
                                            <span
                                                class="text-[0.6rem] font-bold uppercase tracking-wider px-2 py-0.5 rounded border whitespace-nowrap"
                                                :style="{ backgroundColor: getBloqueColor(espacio.bloque_id) + '10', color: getBloqueColor(espacio.bloque_id), borderColor: getBloqueColor(espacio.bloque_id) + '40' }">
                                                {{ getTipoEspacioName(espacio.tipo_espacio_id) }}
                                            </span>
                                            <!-- Botón Cerrar -->
                                            <Button v-if="isEspacioSelected(espacio.id)" icon="pi pi-times" rounded text
                                                class="w-7 h-7 !p-0 text-red-500 hover:bg-red-100"
                                                @click="deselectEspacio(espacio.id)" />
                                        </div>
                                    </div>
                                </div>

                                <div class="px-5 pb-3">
                                    <div class="text-xs text-surface-500 dark:text-surface-400 mb-1">
                                        <span>{{ getTipoEspacioName(espacio.tipo_espacio_id) }}</span> &bull;
                                        <span>{{ espacio.area_m2 || '-' }}m²</span> &bull;
                                        <span>{{ espacio.aforo ? espacio.aforo + ' pax' : 'aforo libre' }}</span>
                                    </div>
                                    <div class="font-bold text-primary mb-2">
                                        Bs {{ getSpaceMinPrice(espacio.id).toLocaleString() }}/día
                                    </div>

                                    <p class="text-xs text-muted-color">Incluye: {{ espacio.descripcion }}.</p>
                                </div>

                                <!-- Footer Tarjeta -->
                                <div class="mt-auto px-5 pb-5 pt-3 border-t border-surface border-dashed">
                                    <!-- BLOQUEADO / OCUPADO -->
                                    <div v-if="espaciosOcupadosIds.includes(espacio.id)" class="flex flex-col gap-2">
                                        <div class="text-[0.68rem] text-red-600 dark:text-red-400 font-medium leading-snug p-2 rounded bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900/40">
                                            <i class="pi pi-lock mr-1 font-bold"></i>
                                            {{ getInfoOcupacionEspacio(espacio.id) }}
                                        </div>
                                        <Button label="No disponible" severity="danger" outlined disabled
                                            class="w-full text-xs font-semibold opacity-60 cursor-not-allowed !py-2" />
                                    </div>

                                    <!-- NO SELECC -->
                                    <Button v-else-if="!isEspacioSelected(espacio.id)" label="+ Agregar" severity="secondary"
                                        class="w-full text-sm !bg-surface-100 dark:!bg-surface-800 border-none !text-surface-700 dark:!text-surface-300 hover:!bg-surface-200 dark:hover:!bg-surface-700"
                                        @click="selectEspacio(espacio)" />

                                    <!-- SELECCIONADO -->
                                    <div v-else class="flex flex-col gap-3">
                                        <div class="flex gap-2">
                                            <div class="w-24">
                                                <label
                                                    class="text-[0.6rem] font-bold text-muted-color uppercase mb-1 block">Días
                                                    Uso</label>
                                                <InputNumber v-model="getEspacioData(espacio.id).dias" showButtons
                                                    :min="1"
                                                    :max="conteoTemporadas.total > 0 ? conteoTemporadas.total : 1"
                                                    inputClass="w-full p-2 text-center font-bold text-sm"
                                                    class="w-full !border-surface-200" decrementButtonIcon="pi pi-minus"
                                                    incrementButtonIcon="pi pi-plus"
                                                    @update:modelValue="recalcularDiasEspacio(espacio.id)" />
                                            </div>
                                            <div class="flex-1 overflow-hidden">
                                                <div class="flex items-center gap-1 mb-1">
                                                    <label
                                                        class="text-[0.6rem] font-bold text-muted-color uppercase block">Tarifa
                                                        Aplicada</label>
                                                    <!-- Botón toggle alta/baja (solo visible cuando hay ambas temporadas) -->
                                                    <Button v-if="conteoTemporadas.alta.count > 0 && conteoTemporadas.baja.count > 0"
                                                        v-tooltip.top="preferirBajaMap[espacio.id] ? 'Priorizando descuento de Baja. Click para Alta primero' : 'Priorizando descuento de Alta. Click para Baja primero'"
                                                        :icon="preferirBajaMap[espacio.id] ? 'pi pi-arrow-down' : 'pi pi-arrow-up'"
                                                        text rounded size="small"
                                                        :class="preferirBajaMap[espacio.id] ? '!text-blue-500 hover:bg-blue-50' : '!text-orange-500 hover:bg-orange-50'"
                                                        class="w-5 h-5 !p-0"
                                                        @click="togglePreferirBaja(espacio.id)" />
                                                </div>
                                                <div class="text-xs font-bold text-primary bg-primary-50 dark:bg-primary-900/20 px-2 py-2 rounded border border-primary-200 dark:border-primary-800 truncate">
                                                    <i class="pi pi-tag mr-1"></i>
                                                    {{ getTipoTarifaName() || 'Selecciona tipo de evento primero' }}
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex flex-col gap-1 mt-1 pt-2 border-t border-surface">
                                            <!-- Desglose por temporada -->
                                            <div v-if="conteoTemporadas.baja.count > 0"
                                                class="flex justify-between items-center text-[0.65rem] text-muted-color">
                                                <span>Temp. Baja: {{ (getEspacioData(espacio.id).precio_baja ||
                                                    0).toLocaleString() }}/d
                                                    &times; {{ getEspacioData(espacio.id)._dias_baja ?? conteoTemporadas.baja.count }}d</span>
                                                <span class="font-bold">Bs {{ ((getEspacioData(espacio.id).precio_baja
                                                    || 0) *
                                                    (getEspacioData(espacio.id)._dias_baja ?? conteoTemporadas.baja.count)).toLocaleString() }}</span>
                                            </div>
                                            <div v-if="conteoTemporadas.alta.count > 0"
                                                class="flex justify-between items-center text-[0.65rem] text-muted-color">
                                                <span>Temp. Alta: {{ (getEspacioData(espacio.id).precio_alta ||
                                                    0).toLocaleString() }}/d
                                                    &times; {{ getEspacioData(espacio.id)._dias_alta ?? conteoTemporadas.alta.count }}d</span>
                                                <span class="font-bold">Bs {{ ((getEspacioData(espacio.id).precio_alta
                                                    || 0) *
                                                    (getEspacioData(espacio.id)._dias_alta ?? conteoTemporadas.alta.count)).toLocaleString() }}</span>
                                            </div>

                                            <div
                                                class="flex justify-between items-center mt-1 pt-1 border-t border-surface/50">
                                                <span
                                                    class="text-xs font-bold text-surface-600 dark:text-surface-400">Total
                                                    Espacio</span>
                                                <span class="font-black text-sm text-primary">Bs {{
                                                    calculateSubtotal(espacio.id).toLocaleString() }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="filteredEspacios.length === 0"
                                class="col-span-full py-10 text-center text-muted-color border-2 border-dashed border-surface-200 dark:border-surface-700 rounded-xl">
                                <i class="pi pi-inbox text-4xl mb-3 text-surface-400"></i>
                                <p>No se encontraron espacios.</p>
                            </div>
                        </div>

                        <!-- BOTONERA INFERIOR FIJA -->
                        <div class="sticky bottom-4 bg-surface-0 dark:bg-surface-900 p-4 border border-surface shadow-[0_10px_40px_rgba(0,0,0,0.1)] mt-4 rounded-xl flex items-center justify-between flex-wrap gap-4 z-20 transition-all duration-500"
                            :class="{ 'translate-y-0 opacity-100': cotizacion.espacios.length > 0, 'translate-y-20 opacity-0 pointer-events-none hidden': cotizacion.espacios.length === 0 }">

                            <div
                                class="flex items-center gap-6 bg-surface-900 dark:bg-surface-800 text-surface-0 p-3 sm:px-6 w-full sm:w-auto rounded-xl flex-1 justify-between shadow-inner">
                                <div class="flex items-center gap-2 font-medium text-sm">
                                    <span class="bg-primary/20 text-primary-300 font-bold px-2 py-1 rounded">{{
                                        cotizacion.espacios.length }}</span>
                                    espacio{{ cotizacion.espacios.length !== 1 ? 's' : '' }} seleccionado{{
                                        cotizacion.espacios.length
                                            !== 1 ? 's' : '' }}
                                </div>
                                <div class="font-black text-2xl truncate text-primary-300">
                                    Bs {{ paso2Subtotal.toLocaleString() }}
                                </div>
                            </div>

                            <div class="flex items-center gap-3 w-full sm:w-auto justify-between sm:justify-end">
                                <Button label="Volver a Datos del Evento" icon="pi pi-arrow-left" severity="secondary" outlined @click="activateCallback(1)" />
                                <Button label="Continuar a Servicios" icon="pi pi-arrow-right" iconPos="right" severity="primary"
                                    :disabled="!isStep2Valid"
                                    @click="activateCallback(3)" />
                            </div>
                        </div>

                        <div class="flex pt-4 items-center justify-between" v-if="cotizacion.espacios.length === 0">
                            <Button label="Volver a Datos del Evento" severity="secondary" icon="pi pi-arrow-left" outlined
                                @click="activateCallback(1)" />
                            <span class="text-xs text-amber-600 dark:text-amber-400 font-semibold flex items-center gap-1.5">
                                <i class="pi pi-exclamation-circle" />
                                Debe seleccionar al menos un espacio para continuar
                            </span>
                        </div>
                    </div>
                </StepPanel>
                <!-- ============================================== -->
                <!-- PASOS 3 Y 4: SERVICIOS Y RESUMEN               -->
                <!-- ============================================== -->
                <StepPanel :value="3" v-slot="{ activateCallback }">
                    <div class="flex flex-col gap-4">
                        <!-- Cabecera de servicios -->
                        <div class="flex items-center justify-between mb-2">
                            <div>
                                <h2 class="text-xl font-bold text-surface-900 dark:text-surface-0">Servicios Adicionales
                                </h2>
                                <p class="text-sm text-muted-color">Selecciona el mobiliario y equipos necesarios para
                                    tu evento.</p>
                            </div>
                            <div class="hidden md:block">
                                <span class="text-xs font-medium text-muted-color uppercase tracking-wider">Total
                                    Paso</span>
                                <div class="text-xl font-black text-primary">Bs {{ paso3Subtotal.toLocaleString() }}
                                </div>
                            </div>
                        </div>

                        <!-- Lista de servicios -->
                        <div class="flex flex-col gap-2">
                            <!-- Cabecera de columnas pro -->
                            <div
                                class="hidden md:flex items-center gap-4 px-4 py-1 text-[0.6rem] font-bold text-muted-color uppercase tracking-widest border-b border-transparent">
                                <div class="w-6"></div> <!-- Espacio checkbox -->
                                <div class="flex-1">Descripción del Servicio</div>
                                <div class="w-24 text-center">Cantidad</div>
                                <div class="w-24 text-center">Días</div>
                                <div class="w-32 text-right">Subtotal</div>
                            </div>

                            <div v-for="servicio in servicios" :key="servicio.id"
                                class="flex items-center gap-4 p-4 rounded-xl border transition-all duration-300"
                                :class="[
                                    isServicioSelected(servicio.id)
                                        ? 'bg-primary/5 border-primary shadow-sm'
                                        : 'bg-surface-0 dark:bg-surface-900 border-surface-200 dark:border-surface-700 hover:border-surface-400'
                                ]">
                                <!-- Checkbox de selección -->
                                <Checkbox :modelValue="isServicioSelected(servicio.id)" binary
                                    @update:modelValue="toggleServicio(servicio)" />

                                <!-- Información del servicio -->
                                <div class="flex-1 min-w-0 cursor-pointer" @click="toggleServicio(servicio)">
                                    <div class="flex items-center gap-2 flex-wrap mb-0.5">
                                        <span class="font-bold text-surface-900 dark:text-surface-0 text-sm sm:text-base">
                                            {{ servicio.nombre }}
                                        </span>
                                        <!-- Badges de Stock / Disponibilidad según fechas -->
                                        <template v-if="serviciosComprometidos[servicio.id]">
                                            <!-- Sin stock disponible -->
                                            <Tag v-if="serviciosComprometidos[servicio.id].stock !== null && serviciosComprometidos[servicio.id].stock > 0 && serviciosComprometidos[servicio.id].disponible <= 0"
                                                severity="danger"
                                                class="text-[0.65rem] !py-0.5 !px-2 font-bold cursor-pointer"
                                                v-tooltip.top="getDetalleCompromisoServicio(servicio.id)">
                                                <i class="pi pi-times-circle mr-1 text-[0.6rem]"></i>
                                                Agotado (0 de {{ serviciosComprometidos[servicio.id].stock }})
                                            </Tag>

                                            <!-- Con reservas parciales -->
                                            <Tag v-else-if="serviciosComprometidos[servicio.id].total_comprometido > 0"
                                                severity="warn"
                                                class="text-[0.65rem] !py-0.5 !px-2 font-bold cursor-pointer"
                                                v-tooltip.top="getDetalleCompromisoServicio(servicio.id)">
                                                <i class="pi pi-exclamation-triangle mr-1 text-[0.6rem]"></i>
                                                {{ serviciosComprometidos[servicio.id].disponible }} disp. de {{ serviciosComprometidos[servicio.id].stock }} ({{ serviciosComprometidos[servicio.id].total_comprometido }} en uso)
                                            </Tag>

                                            <!-- Stock completo disponible -->
                                            <Tag v-else-if="serviciosComprometidos[servicio.id].stock !== null && serviciosComprometidos[servicio.id].stock > 0"
                                                severity="success"
                                                class="text-[0.65rem] !py-0.5 !px-2 font-bold cursor-pointer"
                                                v-tooltip.top="getDetalleCompromisoServicio(servicio.id)">
                                                <i class="pi pi-check-circle mr-1 text-[0.6rem]"></i>
                                                {{ serviciosComprometidos[servicio.id].stock }} {{ serviciosComprometidos[servicio.id].unidad }} disp.
                                            </Tag>
                                        </template>
                                    </div>
                                    <div class="text-xs text-muted-color">
                                        Bs {{ Number(servicio.precio).toLocaleString() }}/{{ servicio.unidad }}
                                        <span v-if="servicio.nota" class="ml-1 opacity-70 italic">• {{ servicio.nota
                                            }}</span>
                                    </div>
                                </div>

                                <!-- Controles (Solo visibles si está seleccionado) -->
                                <div class="flex items-center gap-4 sm:gap-8" v-if="isServicioSelected(servicio.id)">
                                    <!-- Cantidad -->
                                    <div class="flex flex-col items-center w-32">
                                        <label
                                            class="md:hidden text-[0.6rem] font-bold text-muted-color uppercase mb-1">Cant.</label>
                                        <InputNumber v-model="getServicioData(servicio.id).cantidad" showButtons
                                            buttonLayout="horizontal" :min="1"
                                            :max="serviciosComprometidos[servicio.id]?.stock ? serviciosComprometidos[servicio.id].disponible : undefined"
                                            class="w-full"
                                            inputClass="text-center font-bold w-full text-surface-900 dark:text-surface-0"
                                            incrementButtonIcon="pi pi-plus" decrementButtonIcon="pi pi-minus"
                                            incrementButtonClass="p-button-secondary"
                                            decrementButtonClass="p-button-secondary" />
                                    </div>

                                    <!-- Días (Solo si no es por evento) -->
                                    <div class="flex flex-col items-center w-32">
                                        <template v-if="!servicio.porEv">
                                            <label
                                                class="md:hidden text-[0.6rem] font-bold text-muted-color uppercase mb-1">Días</label>
                                            <InputNumber v-model="getServicioData(servicio.id).dias" showButtons
                                                buttonLayout="horizontal" :min="1" class="w-full"
                                                inputClass="text-center font-bold w-full text-surface-900 dark:text-surface-0"
                                                incrementButtonIcon="pi pi-plus" decrementButtonIcon="pi pi-minus"
                                                incrementButtonClass="p-button-secondary"
                                                decrementButtonClass="p-button-secondary" />
                                        </template>
                                        <div v-else class="text-[0.65rem] text-surface-400 italic">Por Evento</div>
                                    </div>

                                    <!-- Subtotal fila -->
                                    <div class="w-32 text-right">
                                        <label
                                            class="md:hidden text-[0.6rem] font-bold text-muted-color uppercase mb-1">Subtotal</label>
                                        <div class="text-sm sm:text-base font-black text-primary">
                                            Bs {{
                                                calculateServicioSubtotal(getServicioData(servicio.id)).toLocaleString() }}
                                        </div>
                                    </div>
                                </div>
                                <div v-else
                                    class="text-surface-300 dark:text-surface-600 italic text-xs hidden md:block w-[18rem] text-right pr-4">
                                    No seleccionado
                                </div>
                            </div>
                        </div>

                        <!-- Barra flotante totalizadora (Paso 3) -->
                        <div class="sticky bottom-4 bg-surface-900 dark:bg-surface-800 p-4 border border-surface-700 shadow-2xl mt-6 rounded-2xl flex items-center justify-between z-20 text-surface-0 transition-all"
                            :class="{ 'opacity-100 translate-y-0': cotizacion.servicios.length > 0, 'opacity-50 pointer-events-none': cotizacion.servicios.length === 0 }">
                            <div class="flex items-center gap-3">
                                <i class="pi pi-briefcase text-xl text-primary-300"></i>
                                <div>
                                    <div class="text-xs text-primary-200 font-medium">{{ cotizacion.servicios.length }}
                                        servicios seleccionados</div>
                                    <div class="text-2xl font-black text-white">Bs {{ paso3Subtotal.toLocaleString() }}
                                    </div>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <Button label="Volver a Espacios" icon="pi pi-arrow-left" severity="secondary" outlined
                                    @click="activateCallback(2)" />
                                <Button label="Continuar a Resumen" icon="pi pi-arrow-right" iconPos="right" severity="primary" class="!font-bold"
                                    @click="activateCallback(4)" />
                            </div>
                        </div>

                        <!-- Navegación si no hay servicios seleccionados (Paso Opcional) -->
                        <div class="flex pt-4 items-center justify-between" v-if="cotizacion.servicios.length === 0">
                            <Button label="Volver a Espacios" severity="secondary" icon="pi pi-arrow-left" outlined
                                @click="activateCallback(2)" />
                            <div class="flex items-center gap-3">
                                <span class="text-xs text-surface-500">
                                    Paso opcional: puede continuar sin contratar servicios adicionales
                                </span>
                                <Button label="Continuar a Resumen" icon="pi pi-arrow-right" iconPos="right" severity="primary" @click="activateCallback(4)" />
                            </div>
                        </div>
                    </div>
                </StepPanel>
                <StepPanel :value="4" v-slot="{ activateCallback }">
                    <div
                        class="flex flex-col bg-white dark:bg-surface-900 rounded-3xl shadow-2xl overflow-hidden border border-surface-200 dark:border-surface-800">
                        <!-- HEADER PREMIUM (Dark Green) - BALANCED & READABLE -->
                        <div class="bg-[#0b3d33] px-8 py-5 !text-white relative overflow-hidden">
                            <!-- Decoración sutil -->
                            <div class="absolute -right-24 -top-24 w-80 h-80 bg-white/5 rounded-full blur-3xl"></div>

                            <div class="flex flex-col md:flex-row justify-between items-center relative z-10">
                                <div class="flex flex-col">
                                    <span
                                        class="text-xs font-bold text-[#d4af37] uppercase tracking-wide leading-none !m-0 !p-0">Nueva
                                        Cotización</span>
                                    <h2 class="text-3xl font-bold !text-white !m-0 !p-0 leading-none">
                                        {{ entidades.find(e => e.id === cotizacion.entidad_id)?.nombre || 'Solicitud de Cotización' }}
                                    </h2>
                                    <div
                                        class="flex items-center gap-3 !text-white/70 text-sm font-medium leading-none !m-0 !p-0 mt-0.5">
                                        <div class="flex items-center gap-1">
                                            <i class="pi pi-user text-[0.8rem] opacity-50"></i>
                                            <span>{{ entidades.find(e => e.id === (cotizacion.contacto_id || cotizacion.entidad_id))?.nombre || 'Titular' }}</span>
                                        </div>
                                        <template v-if="entidades.find(e => e.id === (cotizacion.contacto_id || cotizacion.entidad_id))?.telefono">
                                            <div class="flex items-center gap-1">
                                                <i class="pi pi-whatsapp text-[0.8rem] opacity-50"></i>
                                                <span>+{{ entidades.find(e => e.id === (cotizacion.contacto_id || cotizacion.entidad_id))?.telefono_codigo || '591' }} {{ entidades.find(e => e.id === (cotizacion.contacto_id || cotizacion.entidad_id))?.telefono }}</span>
                                            </div>
                                        </template>
                                        <template v-if="entidades.find(e => e.id === (cotizacion.contacto_id || cotizacion.entidad_id))?.email">
                                            <div class="flex items-center gap-1">
                                                <i class="pi pi-envelope text-[0.8rem] opacity-50"></i>
                                                <span>{{ entidades.find(e => e.id === (cotizacion.contacto_id || cotizacion.entidad_id))?.email }}</span>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <div class="text-right flex flex-col items-end">
                                    <span
                                        class="text-xs font-bold text-white/40 uppercase tracking-wide leading-none mb-1">{{ tiposEvento.find(e => e.id === cotizacion.tipo_evento)?.descripcion || 'Evento Social' }}</span>
                                    <div class="text-lg font-bold !text-[#d4af37] flex items-center gap-2 leading-none">
                                        <span>{{ cotizacion.fecha_inicio ? new
                                            Date(cotizacion.fecha_inicio).toLocaleDateString() : '-'
                                            }}</span>
                                        <span class="opacity-30">→</span>
                                        <span>{{ cotizacion.fecha_fin ? new
                                            Date(cotizacion.fecha_fin).toLocaleDateString() : '-'
                                            }}</span>
                                        <span class="ml-1 text-sm text-white/60 font-medium normal-case">({{
                                            conteoTemporadas.total }}
                                            días)</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- BODY: ESPACIOS -->
                        <div class="flex flex-col">
                            <div
                                class="bg-surface-50 dark:bg-surface-800/50 px-8 py-2 border-y border-surface-100 dark:border-surface-800">
                                <span
                                    class="text-xs font-bold text-surface-600 dark:text-surface-400 uppercase tracking-wide">Espacios
                                    ({{ cotizacion.espacios.length }})</span>
                            </div>

                            <div class="divide-y divide-surface-100 dark:divide-surface-800">
                                <div v-for="espacio in cotizacion.espacios" :key="espacio.espacio_id"
                                    class="px-8 py-1.5 hover:bg-surface-50 dark:hover:bg-surface-800/30 transition-colors">
                                    <div class="flex justify-between items-center text-surface-900 dark:text-surface-0">
                                        <div class="flex flex-col">
                                            <h4 class="font-bold text-base leading-none m-0 p-0">
                                                {{ espacios.find(e => e.id === espacio.espacio_id)?.nombre || 'Espacio Seleccionado' }}
                                            </h4>
                                            <div class="text-xs font-medium text-surface-500 dark:text-surface-400 mt-0.5 flex items-center gap-1.5 leading-none">
                                                <span>{{ getTipoTarifaName() }}</span>
                                                <span class="text-surface-300">·</span>
                                                <span>{{ espacio.dias }} día{{ espacio.dias !== 1 ? 's' : '' }}</span>
                                                <span class="text-surface-300">·</span>
                                                <span class="uppercase">{{ getFullBloqueLabel(espacio.espacio_id) }}</span>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-[0.65rem] text-surface-400 font-medium uppercase tracking-tight">
                                                Bs {{ espacio.precio_baja ? espacio.precio_baja.toLocaleString() : '0' }}/d baja
                                                <span v-if="espacio.precio_alta"> &middot; Bs {{ espacio.precio_alta.toLocaleString() }}/d alta</span>
                                            </div>
                                            <div class="text-xl font-black">Bs {{ calculateSubtotal(espacio.espacio_id).toLocaleString() }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div v-if="cotizacion.espacios.length === 0"
                                    class="p-6 text-center italic text-surface-400 text-xs">
                                    No se han seleccionado espacios.
                                </div>
                            </div>
                        </div>

                        <!-- BODY: SERVICIOS -->
                        <div class="flex flex-col">
                            <div
                                class="bg-surface-50 dark:bg-surface-800/50 px-8 py-2 border-y border-surface-100 dark:border-surface-800">
                                <span
                                    class="text-xs font-bold text-surface-600 dark:text-surface-400 uppercase tracking-wide">Servicios
                                    Adicionales ({{ cotizacion.servicios.length }})</span>
                            </div>

                            <div class="divide-y divide-surface-100 dark:divide-surface-800">
                                <div v-for="servicio in cotizacion.servicios" :key="servicio.servicio_id"
                                    class="px-8 py-2 hover:bg-surface-50 dark:hover:bg-surface-800/30 transition-colors">
                                    <div class="flex justify-between items-center text-surface-900 dark:text-surface-0">
                                        <div class="flex flex-col">
                                            <h4
                                                class="font-bold text-base leading-none m-0 p-0 text-surface-800 dark:text-surface-100">
                                                {{ servicio.nombre }}</h4>
                                            <div
                                                class="text-[0.7rem] font-medium text-surface-500 dark:text-surface-400 mt-0.5 leading-none">
                                                {{ servicio.cantidad }} {{ servicio.unidad }} <span
                                                    v-if="!servicio.porEv">&times; {{
                                                    servicio.dias || conteoTemporadas.total }} días</span>
                                                <span v-else>(por evento)</span>
                                            </div>
                                        </div>
                                        <div class="text-xl font-black text-surface-900 dark:text-surface-0">
                                            Bs {{ calculateServicioSubtotal(servicio).toLocaleString() }}
                                        </div>
                                    </div>
                                </div>
                                <div v-if="cotizacion.servicios.length === 0"
                                    class="p-6 text-center italic text-surface-400 text-xs">
                                    No se han seleccionado servicios adicionales.
                                </div>
                            </div>
                        </div>

                        <!-- TOTAL FOOTER -->
                        <div
                            class="mt-auto border-t-2 border-surface-900 dark:border-[#2a2a2a] px-6 py-4 flex flex-col gap-2 bg-surface-50/50 dark:bg-surface-800/20">
                            <div
                                class="flex justify-end gap-8 text-xs font-bold text-surface-600 dark:text-surface-400 uppercase tracking-tight">
                                <span>Subtotal Espacios: Bs {{ paso2Subtotal.toLocaleString() }}</span>
                                <span>Subtotal Servicios: Bs {{ paso3Subtotal.toLocaleString() }}</span>
                            </div>

                            <div class="flex justify-between items-center">
                                <!-- Nota legal -->
                                <div class="px-8 mt-2">
                                    <p class="text-sm text-surface-400 dark:text-surface-500 italic pb-4">
                                        * Todos los precios incluyen impuestos de ley (IT/IVA).
                                    </p>
                                </div>
                                <div class="flex items-baseline gap-4">
                                    <span
                                        class="text-base font-black text-surface-900 dark:text-surface-0 uppercase tracking-tighter">Total
                                        Cotización</span>
                                    <span class="text-4xl font-black text-[#e11d48]">Bs {{ (paso2Subtotal +
                                        paso3Subtotal).toLocaleString() }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- BARRA DE ACCIONES DE DISEÑO -->
                        <div
                            class="flex justify-between items-center px-6 py-3 bg-surface-100 dark:bg-surface-800/80 border-t border-surface-200 dark:border-surface-700">
                            <Button label="Editar" icon="pi pi-pencil" severity="secondary" @click="activateCallback(3)"
                                outlined class="!py-1.5 !px-4 text-xs" />

                            <div class="flex gap-2">
                                <Button label="Vista Previa" icon="pi pi-eye" severity="secondary"
                                    @click="generarPreviewPDF" class="!font-bold shadow-sm !py-1.5 !px-4 text-xs" />
                                <Button label="Imprimir" icon="pi pi-print" severity="info"
                                    class="bg-[#0b3d33] !border-none !font-bold shadow-md !py-1.5 !px-4 text-xs"
                                    @click="imprimirCotizacion" />
                                <Button label="Guardar Cotización" icon="pi pi-save" severity="danger"
                                    class="!bg-[#e11d48] !border-none !px-6 !py-2 !font-black shadow-lg hover:!scale-105 transition-transform text-sm"
                                    @click="guardarCotizacionCompleta" :loading="isSubmitting" />
                            </div>
                        </div>
                    </div>

                    <!-- RESUMEN FINAL FLOTANTE (Referencia Imagen 2) -->
                    <div class="flex justify-end mt-4 mr-4 animate-fadein">
                        <div class="text-right flex flex-col gap-1">
                            <span
                                class="text-[0.65rem] font-black text-surface-500 uppercase tracking-[0.2em] mb-1">Resumen</span>
                            <div class="text-xs text-surface-700 dark:text-surface-300">
                                <span class="font-bold">Espacios:</span>
                                {{cotizacion.espacios.map(esp => espacios.find(e => e.id ===
                                    esp.espacio_id)?.nombre).join(', ') ||
                                'Ninguno' }}
                            </div>
                            <div class="text-xs text-surface-700 dark:text-surface-300">
                                <span class="font-bold">Servicios:</span>
                                {{cotizacion.servicios.map(s => s.nombre).join(', ') || 'Ninguno'}}
                            </div>
                            <div class="text-xs text-surface-700 dark:text-surface-300">
                                <span class="font-bold">Días:</span> {{ conteoTemporadas.total }}
                            </div>
                            <div v-if="archivoSolicitud || archivoHabilitacion" class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                                <span class="font-bold">Documentos:</span>
                                {{ [archivoSolicitud ? 'Solicitud' : null, archivoHabilitacion ? 'Habilitación' : null].filter(Boolean).join(', ') }}
                            </div>
                        </div>
                    </div>
                </StepPanel>
            </StepPanels>
        </Stepper>

        <!-- ============================================================== -->
        <!-- MODAL: CREACIÓN TEMPORAL DE ENTIDADES O CONTACTOS              -->
        <!-- Se abre cuando se hace click en el botón "Nuevo" de búsquedas. -->
        <!-- ============================================================== -->
        <Dialog
            v-model:visible="showModalCliente"
            :style="{ width: '36rem', maxWidth: '96vw' }"
            :breakpoints="{ '960px': '75vw', '640px': '98vw' }"
            modal
        >
            <!-- Cabecera del modal enriquecida -->
            <template #header>
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
                        :class="isCreatingContacto
                            ? 'bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300'
                            : (nuevoRegistro.tipo === 'institucion'
                                ? 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'
                                : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300')"
                    >
                        <i
                            :class="isCreatingContacto
                                ? 'pi pi-id-card text-lg'
                                : (nuevoRegistro.tipo === 'institucion' ? 'pi pi-building text-lg' : 'pi pi-user text-lg')"
                        ></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-surface-900 dark:text-surface-0 m-0 leading-tight">
                            <span v-if="isCreatingContacto">Nuevo Contacto de Institución</span>
                            <span v-else-if="nuevoRegistro.tipo === 'institucion'">Nueva Institución / Empresa</span>
                            <span v-else>Nuevo Cliente (Persona Natural)</span>
                        </h3>
                        <p class="text-xs text-surface-500 dark:text-surface-400 m-0 mt-0.5">
                            <span v-if="isCreatingContacto">Registrar persona de contacto o representante para esta cotización.</span>
                            <span v-else-if="nuevoRegistro.tipo === 'institucion'">Registrar persona jurídica o empresa para esta cotización.</span>
                            <span v-else>Registrar cliente particular o persona individual para esta cotización.</span>
                        </p>
                    </div>
                </div>
            </template>

            <div class="space-y-4 pt-2">
                <!-- Nombre o Razón Social -->
                <div>
                    <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                        {{ nuevoRegistro.tipo === 'institucion' ? 'Razón Social / Nombre de la Institución' : 'Nombre Completo' }}
                        <span class="text-red-500">*</span>
                    </label>
                    <InputText
                        v-model="nuevoRegistro.nombre"
                        fluid
                        class="text-sm font-semibold"
                        :placeholder="nuevoRegistro.tipo === 'institucion' ? 'Ej: Banco Unión S.A.' : 'Ej: Roberto Flores Morales'"
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- CI / NIT -->
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                            {{ nuevoRegistro.tipo === 'institucion' ? 'NIT / Documento Fiscal' : 'C.I. / Documento' }}
                        </label>
                        <InputText
                            v-model="nuevoRegistro.nit"
                            fluid
                            class="text-sm"
                            :placeholder="nuevoRegistro.tipo === 'institucion' ? 'Ej: 1020304050' : 'Ej: 4893201 LP'"
                        />
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                            Correo Electrónico
                        </label>
                        <InputText
                            v-model="nuevoRegistro.email"
                            fluid
                            class="text-sm"
                            placeholder="correo@ejemplo.com"
                            type="email"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Celular / WhatsApp con selector de país -->
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                            Celular / WhatsApp <span class="text-red-500">*</span>
                        </label>
                        <div class="flex items-stretch w-full">
                            <Select
                                v-model="nuevoRegistro.telefono_codigo"
                                :options="countryCodes"
                                optionValue="code"
                                optionLabel="label"
                                filter
                                filterPlaceholder="País..."
                                class="w-[6.5rem] shrink-0"
                                :pt="{ root: { class: 'rounded-r-none border-r-0 hover:z-10 focus:z-10' } }"
                            >
                                <template #value="{ value }">
                                    <span v-if="value" class="font-semibold text-sm tracking-tight flex items-center h-full">
                                        {{ countryCodes.find(c => c.code === value)?.flag }}&thinsp;+{{ value }}
                                    </span>
                                </template>
                                <template #option="{ option }">
                                    <span class="text-sm">{{ option.label }}</span>
                                </template>
                            </Select>
                            <InputText
                                v-model="nuevoRegistro.telefono"
                                placeholder="70000000"
                                class="flex-1 min-w-0 w-full text-sm !rounded-l-none focus:z-10 relative"
                                type="tel"
                                inputmode="numeric"
                            />
                        </div>
                    </div>

                    <!-- Teléfono Fijo -->
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                            {{ nuevoRegistro.tipo === 'institucion' ? 'Teléfono de Oficina (Fijo)' : 'Teléfono Fijo / Domicilio' }}
                        </label>
                        <InputText
                            v-model="nuevoRegistro.telefono_fijo"
                            fluid
                            class="text-sm"
                            placeholder="Ej: 22123456"
                        />
                    </div>
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-2 pt-3">
                    <Button label="Cancelar" icon="pi pi-times" text severity="secondary" @click="showModalCliente = false" />
                    <Button
                        :label="isCreatingContacto ? 'Guardar Contacto' : (nuevoRegistro.tipo === 'institucion' ? 'Guardar Institución' : 'Guardar Cliente')"
                        icon="pi pi-check"
                        severity="primary"
                        @click="guardarNuevoRegistro"
                        :disabled="!nuevoRegistro.nombre?.trim()"
                    />
                </div>
            </template>
        </Dialog>

        <Dialog v-model:visible="showPdfPreview" modal :style="{ width: '95vw', maxWidth: '1400px' }"
            :breakpoints="{ '960px': '98vw' }" class="p-0 overflow-hidden shadow-2xl" :closable="false"
            :pt="{ mask: { style: 'backdrop-filter: blur(4px)' } }">
            <template #header>
                <div
                    class="flex items-center justify-between w-full bg-[#06352c] text-white p-4 pl-6 border-b border-[#0d4a3e]">
                    <div class="flex items-center gap-3">
                        <div class="bg-yellow-400 p-1.5 rounded-lg flex items-center justify-center">
                            <i class="pi pi-file-pdf text-xl text-[#06352c]"></i>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-bold text-lg leading-none">Vista Previa del Documento</span>
                            <span class="text-[0.65rem] text-white/60 uppercase tracking-widest mt-1">Previsualización
                                en tiempo real</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <Button label="Imprimir / PDF" icon="pi pi-print" severity="secondary" @click="printPdfPreview"
                            class="!bg-white !text-[#06352c] !border-none !py-2 !px-5 !font-bold shadow-lg hover:!bg-surface-100" />
                        <Button label="Guardar PDF" icon="pi pi-save" severity="success" @click="downloadPdfPreview"
                            class="!py-2 !px-5 !font-bold shadow-lg" />
                        <div class="w-px h-8 bg-white/20 mx-1"></div>
                        <Button icon="pi pi-times" text rounded @click="showPdfPreview = false"
                            class="!text-white hover:bg-white/10 w-10 h-10" />
                    </div>
                </div>
            </template>

            <div class="w-full h-[85vh] bg-surface-200 dark:bg-surface-950 overflow-hidden flex flex-col">
                <div class="flex-1 overflow-auto p-4 md:p-8 flex justify-center bg-surface-200 dark:bg-surface-950">
                    <iframe v-if="pdfUrl" :src="pdfUrl" data-pdf-preview
                        class="w-full max-w-[1000px] h-full border-none shadow-2xl bg-white rounded-sm"></iframe>
                    <div v-else class="flex-1 flex flex-col items-center justify-center gap-4 py-20">
                        <i class="pi pi-spin pi-spinner text-5xl text-primary"></i>
                        <p class="text-surface-600 dark:text-surface-400 font-medium text-xl">Generando documento
                            oficial...</p>
                    </div>
                </div>
                <!-- Tip Footer -->
                <div class="p-3 bg-[#f8fafc] dark:bg-surface-900 border-t border-surface text-center">
                    <span class="text-xs text-surface-600 dark:text-surface-400 flex items-center justify-center gap-2">
                        <i class="pi pi-info-circle text-primary"></i>
                        <span>Usa <strong class="text-[#06352c] dark:text-primary">Imprimir / PDF</strong> para obtener
                            una
                            copia física o digital perfecta del documento.</span>
                    </span>
                </div>
            </div>
        </Dialog>

        <!-- Loading / Success Overlay -->
        <transition name="fade">
            <div v-if="isReloading" class="fixed inset-0 z-[2000] flex items-center justify-center bg-white/80 dark:bg-surface-900/80 backdrop-blur-md">
                <div class="flex flex-col items-center bg-white dark:bg-surface-950 p-8 rounded-2xl shadow-2xl border border-surface-200 dark:border-surface-800 min-w-[320px] max-w-[90%] text-center transform transition-all">
                    <div class="w-20 h-20 bg-green-100 dark:bg-green-900/40 rounded-full flex items-center justify-center mb-5 animate-bounce">
                        <i class="pi pi-check text-green-500 dark:text-green-400" style="font-size: 3rem"></i>
                    </div>
                    <h3 class="text-xl font-bold text-surface-900 dark:text-surface-0 mb-2">¡Guardado Exitoso!</h3>
                    <p class="text-surface-500 dark:text-surface-400 text-sm">Todo está listo. Recargando la vista...</p>
                </div>
            </div>
        </transition>
        <!-- MODAL VISOR PDF PARA DOCUMENTOS LOCALES (PASO 1) -->
        <ModalVisorPdf
            v-model:visible="visorPdfVisible"
            :titulo="visorPdfTitulo"
            :subtitulo="visorPdfSubtitulo"
            :url="visorPdfUrl"
        />

    </div>
</template>
<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import clienteServices from '@/services/cliente.services';
import eventoServices from '@/services/evento.services';
import cotizacionServices from '@/services/cotizacion.services';
import temporadaServices from '@/services/temporada.services';
import { useCountryCodes } from '@/composables/useCountryCodes';

import tarifaServices from '@/services/tarifa.services';
import espacioServices from '@/services/espacio.services';
import bloqueServices from '@/services/bloque.services';
import tipoEspacioServices from '@/services/tipoespacio.services';
import servicioServices from '@/services/servicio.services';
import ModalVisorPdf from '@/components/cotizacion/ModalVisorPdf.vue';

const { countryCodes, defaultCode, buildWhatsAppUrl } = useCountryCodes();

// ============================================================================
// ESTADO GENERAL DEL WIZARD
// ============================================================================
// activeStep maneja qué panel del Stepper está visible (1=Datos, 2=Espacios, 3=Servicios, 4=Resumen)
const activeStep = ref(1);
const showPdfPreview = ref(false);
const pdfUrl = ref(null);

const printPdfPreview = () => {
    const iframe = document.querySelector('iframe[data-pdf-preview]');
    if (iframe) {
        iframe.contentWindow.print();
    }
};

const downloadPdfPreview = () => {
    if (pdfUrl.value) {
        const link = document.createElement('a');
        link.href = pdfUrl.value;
        link.download = `Cotizacion_${new Date().toISOString().split('T')[0]}.pdf`;
        link.click();
    }
};

// ============================================================================
// DATOS DE BASE DE DATOS
// ============================================================================
// Unimos clientes e instituciones en un solo arreglo reactivo para alimentar el buscador principal.
const entidades = ref([]);

const tiposEvento = ref([]);
const temporadas = ref([]);
const bloques = ref([]);
const tipoEspacios = ref([]);
const espacios = ref([]);
const tarifas = ref([]);

const servicios = ref([]);

onMounted(async () => {

    listarClientes()
    listarEventos()
    listarTemporadas()
    listarTipoEspacios()
    listarBloques()
    listarEspacios()
    listarTarifas()
    listarServicios()
});

async function listarClientes() {
    try {
        const { data } = await clienteServices.index();
        // Mapeamos los datos de la API al formato esperado por la UI
        entidades.value = data.map(c => ({
            id: c.id,
            nombre: c.nombre,
            nit: c.ci_nit,
            tipo: c.tipo_cliente_id === 1 ? 'institucion' : 'cliente',
            telefono: c.telefono,
            email: c.correo,
            cliente_id: c.cliente_id // Referencia para saber a qué institución pertenece si es contacto
        }));
    } catch (e) {
        console.error("Error al cargar las entidades", e);
    }
}

async function listarEventos() {
    try {
        const { data } = await eventoServices.listar();
        tiposEvento.value = data?.data ? data.data : data;
    } catch (e) {
        console.error("Error al cargar los eventos", e);
    }
}

async function listarTemporadas() {
    try {
        const { data } = await temporadaServices.listar();
        temporadas.value = data;
        console.log(data);
    } catch (e) {
        console.error("Error al cargar las temporadas", e);
    }
}

async function listarTipoEspacios() {
    try {
        const { data } = await tipoEspacioServices.listar();
        tipoEspacios.value = data;
    } catch (e) { console.error("Error al cargar tipo_espacios", e); }
}

async function listarBloques() {
    try {
        const { data } = await bloqueServices.listar();
        bloques.value = data;
    } catch (e) { console.error("Error al cargar bloques", e); }
}

async function listarEspacios() {
    try {
        const { data } = await espacioServices.listar();
        espacios.value = data;
    } catch (e) { console.error("Error al cargar espacios", e); }
}

async function listarTarifas() {
    try {
        const { data } = await tarifaServices.listar();
        // Soporte para respuestas directas o envueltas en .data (Laravel Resources/Pagination)
        tarifas.value = data?.data ? data.data : data;
    } catch (e) { console.error("Error al cargar tarifas globales", e); }
}

async function listarServicios() {
    try {
        const { data } = await servicioServices.listar();
        servicios.value = data;
    } catch (e) { console.error("Error al cargar servicios", e); }
}

// Diccionario de caché local para tarifas cargadas al vuelo por espacio
const tarifasPorEspacio = ref({});

// Arreglo dinámico que guardará las personas (contactos) asociadas a una institución seleccionada.
const personasOptions = ref([]);

// ============================================================================
// MODELO DE LA COTIZACIÓN ACTUAL
// ============================================================================
// Este objeto guarda los datos que se están llenando en el formulario actual.
const cotizacion = ref({
    entidad_id: null,   // ID del Cliente o Institución principal
    contacto_id: null,  // ID de la persona de contacto (puede ser el mismo cliente)
    tipo_evento: null,  // Objeto con el tipo de evento
    fecha_inicio: null, // Fecha seleccionada
    fecha_fin: null,
    descripcion: '',
    espacios: [],        // Arreglo con los espacios agregados y sus configuraciones
    servicios: []
});

// Control de Ocupación y Disponibilidad (Montaje -1d hasta Desmontaje +1d)
const espaciosOcupadosIds = ref([]);
const espaciosOcupaciones = ref([]);
const serviciosComprometidos = ref({});
const cargandoDisponibilidad = ref(false);
const cargandoOcupacionServicios = ref(false);

// Documentos Base Paso 1 (PDFs adjuntos y previsualización nativa)
const archivoSolicitud = ref(null);
const archivoHabilitacion = ref(null);
const urlBlobSolicitud = ref(null);
const urlBlobHabilitacion = ref(null);

// Visor Modal PDF para documentos locales Paso 1 antes de registrar
const visorPdfVisible = ref(false);
const visorPdfUrl = ref('');
const visorPdfTitulo = ref('');
const visorPdfSubtitulo = ref('');

const verDocumentoLocal = (tipo) => {
    let file = null;
    let titulo = '';
    let blobUrl = '';
    if (tipo === 'solicitud') {
        file = archivoSolicitud.value;
        blobUrl = urlBlobSolicitud.value;
        titulo = '1. Solicitud de Arrendamiento';
    } else if (tipo === 'habilitacion') {
        file = archivoHabilitacion.value;
        blobUrl = urlBlobHabilitacion.value;
        titulo = '2. Verificación de Habilitación';
    }

    if (!file) return;

    visorPdfUrl.value = (blobUrl || URL.createObjectURL(file)) + '#toolbar=1&navpanes=0';
    visorPdfTitulo.value = titulo;
    visorPdfSubtitulo.value = `${file.name} (${formatFileSize(file.size)})`;
    visorPdfVisible.value = true;
};

const onSolicitudSelected = (event) => {
    const file = event.target.files?.[0];
    if (file) {
        if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
            toast.add({ severity: 'error', summary: 'Archivo no válido', detail: 'La Solicitud de Arrendamiento debe ser un archivo PDF.', life: 4000 });
            event.target.value = '';
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            toast.add({ severity: 'error', summary: 'Archivo muy grande', detail: 'El archivo excede el límite de 10 MB.', life: 4000 });
            event.target.value = '';
            return;
        }
        if (urlBlobSolicitud.value) {
            URL.revokeObjectURL(urlBlobSolicitud.value);
        }
        archivoSolicitud.value = file;
        urlBlobSolicitud.value = URL.createObjectURL(file);
    }
};

const removeSolicitud = () => {
    if (urlBlobSolicitud.value) {
        URL.revokeObjectURL(urlBlobSolicitud.value);
    }
    archivoSolicitud.value = null;
    urlBlobSolicitud.value = null;
};

const onHabilitacionSelected = (event) => {
    const file = event.target.files?.[0];
    if (file) {
        if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
            toast.add({ severity: 'error', summary: 'Archivo no válido', detail: 'La Verificación de Habilitación debe ser un archivo PDF.', life: 4000 });
            event.target.value = '';
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            toast.add({ severity: 'error', summary: 'Archivo muy grande', detail: 'El archivo excede el límite de 10 MB.', life: 4000 });
            event.target.value = '';
            return;
        }
        if (urlBlobHabilitacion.value) {
            URL.revokeObjectURL(urlBlobHabilitacion.value);
        }
        archivoHabilitacion.value = file;
        urlBlobHabilitacion.value = URL.createObjectURL(file);
    }
};

const removeHabilitacion = () => {
    if (urlBlobHabilitacion.value) {
        URL.revokeObjectURL(urlBlobHabilitacion.value);
    }
    archivoHabilitacion.value = null;
    urlBlobHabilitacion.value = null;
};

const formatFileSize = (bytes) => {
    if (!bytes || bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
};

const formatDateToYMD = (date) => {
    if (!date) return null;
    if (typeof date === 'string') {
        if (/^\d{4}-\d{2}-\d{2}/.test(date)) return date.substring(0, 10);
        const d = new Date(date);
        return isNaN(d.getTime()) ? date : d.toISOString().split('T')[0];
    }
    if (date instanceof Date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }
    return date;
};


// ============================================================================
// VERIFICACIÓN DE DISPONIBILIDAD Y OCUPACIÓN (BLOQUEO DE RECURSOS)
// ============================================================================
const verificarDisponibilidadEspacios = async () => {
    if (!cotizacion.value.fecha_inicio) return;
    const fechaIni = formatDateToYMD(cotizacion.value.fecha_inicio);
    const fechaFin = formatDateToYMD(cotizacion.value.fecha_fin || cotizacion.value.fecha_inicio);
    cargandoDisponibilidad.value = true;
    try {
        const res = await espacioServices.verificarDisponibilidad(fechaIni, fechaFin);
        const data = res.data?.data || res.data;
        espaciosOcupadosIds.value = data.espacios_ocupados_ids || [];
        espaciosOcupaciones.value = data.ocupaciones || [];

        // Si algún espacio previamente seleccionado cayó en colisión con un evento confirmado, quitarlo
        const previosOcupados = cotizacion.value.espacios.filter(e => espaciosOcupadosIds.value.includes(e.espacio_id));
        if (previosOcupados.length > 0) {
            cotizacion.value.espacios = cotizacion.value.espacios.filter(e => !espaciosOcupadosIds.value.includes(e.espacio_id));
            toast.add({
                severity: 'warn',
                summary: 'Espacio no disponible',
                detail: 'Uno o más espacios seleccionados ya no están disponibles en estas fechas debido a un evento confirmado (incluyendo ventana de montaje/desmontaje).',
                life: 6000
            });
        }
    } catch (err) {
        console.error('Error al verificar disponibilidad de espacios:', err);
    } finally {
        cargandoDisponibilidad.value = false;
    }
};

const consultarOcupacionServicios = async () => {
    if (!cotizacion.value.fecha_inicio) return;
    const fechaIni = formatDateToYMD(cotizacion.value.fecha_inicio);
    const fechaFin = formatDateToYMD(cotizacion.value.fecha_fin || cotizacion.value.fecha_inicio);
    cargandoOcupacionServicios.value = true;
    try {
        const res = await servicioServices.consultarOcupacion(fechaIni, fechaFin);
        const data = res.data?.data || res.data;
        const mapa = {};
        (data.comprometidos || []).forEach(item => {
            mapa[item.servicio_id] = item;
        });
        serviciosComprometidos.value = mapa;
    } catch (err) {
        console.error('Error al consultar ocupación de servicios:', err);
    } finally {
        cargandoOcupacionServicios.value = false;
    }
};

const getInfoOcupacionEspacio = (espacioId) => {
    const o = espaciosOcupaciones.value.find(item => item.espacio_id === espacioId);
    if (!o) return 'Ocupado por evento con garantía/reserva confirmada (incluye montaje y desmontaje).';
    return `Ocupado por ${o.cotizacion_codigo} (${o.evento_nombre || 'Evento'}) del ${o.fecha_montaje} al ${o.fecha_desmontaje} (con montaje/desmontaje).`;
};

const getDetalleCompromisoServicio = (servicioId) => {
    const comp = serviciosComprometidos.value[servicioId];
    if (!comp) return '';
    const stockTotal = comp.stock !== null && comp.stock > 0 ? `${comp.stock} ${comp.unidad}` : 'Ilimitado / No controlado';
    const comprometido = `${comp.total_comprometido} ${comp.unidad}`;
    const disponible = comp.stock !== null && comp.stock > 0 ? `${comp.disponible} ${comp.unidad}` : 'Disponible';

    let texto = `• Stock Total Inicial: ${stockTotal}\n• Comprometido en estas fechas: ${comprometido}\n• Disponible para este evento: ${disponible}`;
    if (comp.detalles && comp.detalles.length > 0) {
        texto += '\n\nEventos que reservan este servicio en fechas concurrentes:';
        comp.detalles.forEach(d => {
            texto += `\n- ${d.cotizacion_codigo} (${d.evento || 'Evento'}): ${d.cantidad} ${comp.unidad}`;
            texto += `\n  Fechas: ${d.fechas} | Liberación: ${d.fecha_liberacion || 'al fin de desmontaje'}`;
        });
    }
    return texto;
};

// Reactividad ante cambio de fechas en Paso 1
watch([() => cotizacion.value.fecha_inicio, () => cotizacion.value.fecha_fin], ([newIni, newFin]) => {
    if (newIni) {
        verificarDisponibilidadEspacios();
        consultarOcupacionServicios();
    } else {
        espaciosOcupadosIds.value = [];
        espaciosOcupaciones.value = [];
        serviciosComprometidos.value = {};
    }
});

// ============================================================================
// PROPIEDADES COMPUTADAS & VALIDACIONES
// ============================================================================
// Extrae el objeto completo de la entidad actualmente seleccionada de la lista global
const selectedEntidad = computed(() => entidades.value.find(e => e.id === cotizacion.value.entidad_id));

// Extrae el objeto completo del contacto actualmente seleccionado
const selectedContacto = computed(() => entidades.value.find(e => e.id === cotizacion.value.contacto_id));

// Valida si el Paso 1 (Datos del Evento) está listo para avanzar.
// Se requiere obligatoriamente: cliente, contacto, tipo de evento, fecha de inicio y AMBOS documentos base.
const isStep1Valid = computed(() => {
    return Boolean(
        cotizacion.value.entidad_id &&
        cotizacion.value.contacto_id &&
        cotizacion.value.tipo_evento &&
        cotizacion.value.fecha_inicio &&
        archivoSolicitud.value &&
        archivoHabilitacion.value
    );
});

// Valida si el Paso 2 (Espacios) tiene al menos un espacio seleccionado.
const isStep2Valid = computed(() => {
    return Array.isArray(cotizacion.value.espacios) && cotizacion.value.espacios.length > 0;
});

// El Paso 3 (Servicios) es opcional según normativa institucional.
const isStep3Valid = computed(() => true);

// Guardia de navegación en el Stepper: solo permite avanzar a pasos validados,
// pero permite regresar libremente a pasos ya completados.
watch(activeStep, (newStep, oldStep) => {
    if (newStep === 2) {
        if (!isStep1Valid.value) {
            activeStep.value = 1;
            toast.add({
                severity: 'warn',
                summary: 'Paso 1 incompleto',
                detail: 'Debe completar los datos del evento y adjuntar obligatoriamente la Solicitud de Arrendamiento y Verificación de Habilitación.',
                life: 4500
            });
            return;
        }
        verificarDisponibilidadEspacios();
    }
    if (newStep === 3) {
        consultarOcupacionServicios();
    }
    if ((newStep === 3 || newStep === 4) && (!isStep1Valid.value || !isStep2Valid.value)) {
        if (!isStep1Valid.value) {
            activeStep.value = 1;
            toast.add({
                severity: 'warn',
                summary: 'Paso 1 requerido',
                detail: 'Primero complete los datos del evento y adjunte los documentos base de apertura.',
                life: 4500
            });
        } else {
            activeStep.value = 2;
            toast.add({
                severity: 'warn',
                summary: 'Espacios requeridos',
                detail: 'Debe seleccionar al menos un espacio en el Paso 2 antes de continuar.',
                life: 4500
            });
        }
    }
});

// Calcula cuántos días caen en temporada alta y baja según las fechas seleccionadas
const conteoTemporadas = computed(() => {
    const inicio = cotizacion.value.fecha_inicio;
    let fin = cotizacion.value.fecha_fin;

    // Si no hay fecha de inicio, retorna todo en 0
    if (!inicio) return { alta: { count: 0, id: null }, baja: { count: 0, id: null }, total: 0 };

    // Si no hay fecha final seleccionada aún, usamos la misma que el inicio (evento de 1 día)
    if (!fin) fin = inicio;

    const count = {
        alta: { count: 0, id: null },
        baja: { count: 0, id: null },
        total: 0
    };

    let currentDate = new Date(inicio);
    const endDate = new Date(fin);
    currentDate.setHours(0, 0, 0, 0);
    endDate.setHours(0, 0, 0, 0);

    if (endDate < currentDate) return count;

    while (currentDate <= endDate) {
        count.total++;
        const currentMonth = currentDate.getMonth() + 1;

        const temporada = temporadas.value.find(t =>
            currentMonth >= t.mes_inicio && currentMonth <= t.mes_fin
        );

        if (temporada) {
            if (temporada.descripcion.toLowerCase().includes('alta')) {
                count.alta.count++;
                count.alta.id = temporada.id;
            } else {
                count.baja.count++;
                count.baja.id = temporada.id;
            }
        }
        currentDate.setDate(currentDate.getDate() + 1);
    }
    return count;
});

// ============================================================================
// COMPUTADAS: SELECCIÓN DE ESPACIOS (PASO 2)
// ============================================================================
const activeTipoEspacio = ref('todos'); // 'todos' o ID del tipo
const activeBloque = ref('todos');      // 'todos' o ID del bloque

// Pre-calcula la lista de espacios aplicando los filtros de pestañas.
const filteredEspacios = computed(() => {
    let result = espacios.value;

    // Filtro por Tipo de Espacio   
    if (activeTipoEspacio.value !== 'todos') {
        result = result.filter(e => e.tipo_espacio_id === activeTipoEspacio.value);
    }

    // Filtro por Bloque
    if (activeBloque.value !== 'todos') {
        result = result.filter(e => e.bloque_id === activeBloque.value);
    }

    return result;
});

// Solo muestra bloques que tienen al menos un espacio asignado
const bloquesConEspacios = computed(() => {
    const bloqueIdsUsados = new Set(espacios.value.map(e => e.bloque_id).filter(Boolean));
    return bloques.value.filter(b => bloqueIdsUsados.has(b.id));
});

// Helper para UI
const getTipoTarifaName = () => {
    // Retorna el nombre del tipo de evento seleccionado en lugar del hardcoded 'Tarifa del Evento'
    const eventoId = cotizacion.value.tipo_evento;
    if (!eventoId) return 'Tarifa del Evento';
    const ev = tiposEvento.value.find(e => e.id === eventoId);
    return ev ? ev.descripcion : 'Tarifa del Evento';
};

const getTarifaDisplayName = (espacioId, valueId) => {
    if (!valueId) return 'Seleccione';
    const t = getTarifasOptions(espacioId).find(tr => tr.id === valueId);
    if (!t) return 'Tarifa Seleccionada';
    // Mostramos el nombre del evento + temporada para identificar la tarifa
    const eventoNombre = t.evento?.descripcion || t.evento_nombre || '';
    const tempNombre = t.temporada?.descripcion || t.temporada_nombre || '';
    return [eventoNombre, tempNombre].filter(Boolean).join(' • ') || ('T ' + t.id);
};

const getOptionTarifaDisplayName = (option) => {
    if (!option) return '';
    const eventoNombre = option.evento?.descripcion || option.evento_nombre || '';
    const tempNombre = option.temporada?.descripcion || option.temporada_nombre || '';
    return [eventoNombre, tempNombre].filter(Boolean).join(' • ') || ('T ' + option.id);
};

const isEspacioSelected = (espacioId) => {
    return cotizacion.value.espacios.some(e => e.espacio_id === espacioId);
};

const getEspacioData = (espacioId) => {
    return cotizacion.value.espacios.find(e => Number(e.espacio_id) === Number(espacioId)) || {};
};

const getTarifasOptions = (espacioId) => {
    // Filtrar solo las tarifas que corresponden al evento seleccionado
    const eventoId = cotizacion.value.tipo_evento;
    const tarifasDelEspacio = tarifasPorEspacio.value[espacioId] || [];
    if (eventoId) {
        return tarifasDelEspacio.filter(t => Number(t.evento_id) === Number(eventoId));
    }
    return tarifasDelEspacio;
};

// Vigilamos cambios en las temporadas para refrescar precios Y sincronizar días
watch(() => conteoTemporadas.value, (newVal) => {
    const eventoId = cotizacion.value.tipo_evento;
    if (!eventoId) return;
    cotizacion.value.espacios.forEach(sp => {
        // Sincronizar días al total de días recalculado
        sp.dias = newVal.total > 0 ? newVal.total : 1;
        autoSeleccionarTarifa(sp.espacio_id, eventoId);
    });
}, { deep: true });

// Vigilamos cambios en el tipo de evento para refrescar tarifas de todos los espacios seleccionados
watch(() => cotizacion.value.tipo_evento, (nuevoEventoId) => {
    if (!nuevoEventoId) return;
    cotizacion.value.espacios.forEach(sp => {
        sp.evento_id = nuevoEventoId;
        autoSeleccionarTarifa(sp.espacio_id, nuevoEventoId);
    });
});

// Estado por espacio: si el toggle está en 'preferirBaja', los días extra se descuentan de baja primero
const preferirBajaMap = ref({});

const togglePreferirBaja = (espacioId) => {
    preferirBajaMap.value[espacioId] = !preferirBajaMap.value[espacioId];
    recalcularDiasEspacio(espacioId);
};

/**
 * Recalcula la distribución de días entre alta y baja al cambiar manualmente el campo días.
 * Si preferirBaja=true: reduce primero de los días bajos, si no alcanza, reduce de los altos.
 * Si preferirBaja=false: reduce primero de los días altos, luego de los bajos.
 */
const recalcularDiasEspacio = (espacioId) => {
    const sp = cotizacion.value.espacios.find(e => Number(e.espacio_id) === Number(espacioId));
    if (!sp) return;

    const totalMaximo = conteoTemporadas.value.total;
    const diasUsados = Math.min(sp.dias || 1, totalMaximo);

    const maxBaja = conteoTemporadas.value.baja.count;
    const maxAlta = conteoTemporadas.value.alta.count;
    const preferBaja = !!preferirBajaMap.value[espacioId];

    let asignadoBaja, asignadoAlta;

    if (preferBaja) {
        // Descuenta días primero de los días bajos
        asignadoBaja = Math.min(diasUsados, maxBaja);
        asignadoAlta = Math.min(diasUsados - asignadoBaja, maxAlta);
    } else {
        // Descuenta días primero de los días altos (default original)
        asignadoAlta = Math.min(diasUsados, maxAlta);
        asignadoBaja = Math.min(diasUsados - asignadoAlta, maxBaja);
    }

    sp._dias_baja = asignadoBaja;
    sp._dias_alta = asignadoAlta;
};

const calculateSubtotal = (espacioId) => {
    const sp = getEspacioData(espacioId);
    if (!sp || !sp.tipo_tarifa_id) return 0;

    // Usar los días distribuidos si fueron calculados, de lo contrario usar los de temporada
    const diasBaja = sp._dias_baja !== undefined ? sp._dias_baja : (conteoTemporadas.value.baja.count || 0);
    const diasAlta = sp._dias_alta !== undefined ? sp._dias_alta : (conteoTemporadas.value.alta.count || 0);

    const subBaja = diasBaja * (sp.precio_baja || 0);
    const subAlta = diasAlta * (sp.precio_alta || 0);

    return subBaja + subAlta;
};

// Obtener el precio más bajo "desde" de las tarifas asociadas a un espacio
const getSpaceMinPrice = (espacioId) => {
    // Tarifas generales para obtener el precio MINIMO en la visual inicial (Card Grid)
    const t = tarifas.value.filter(tariff => Number(tariff.espacio_id) === Number(espacioId));
    if (!t || t.length === 0) return 0;
    // Buscar la menor
    return Math.min(...t.map(item => Number(item.precio_dia || 0)));
};

// Determina el color del bloque buscando por ID
const getBloqueColor = (bloqueId) => {
    const b = bloques.value.find(bk => bk.id === bloqueId);
    return b ? b.color : '#cbd5e1'; // Gris por default
};

const getFullBloqueLabel = (espacioId) => {
    const s = espacios.value.find(e => Number(e.id) === Number(espacioId));
    if (!s || !s.bloque_id) return '';
    const b = bloques.value.find(bk => Number(bk.id) === Number(s.bloque_id));
    return b ? `Bloque ${b.descripcion}` : '';
};

const getTipoEspacioName = (tipoId) => {
    const te = tipoEspacios.value.find(t => t.id === tipoId);
    return te ? te.nombre : '';
};

// ============================================================================
// MÉTODOS DE LÓGICA DE NEGOCIO Y UI INTERACCIÓN
// ============================================================================

/**
 * Agrega un espacio al arreglo reactivo de la cotización.
 */
const selectEspacio = async (espacio) => {
    // Si el espacio está ocupado, bloquear
    if (espaciosOcupadosIds.value.includes(espacio.id)) {
        toast.add({
            severity: 'error',
            summary: 'Espacio no disponible',
            detail: getInfoOcupacionEspacio(espacio.id),
            life: 5000
        });
        return;
    }

    // Evitar dobles
    if (cotizacion.value.espacios.find(e => e.espacio_id === espacio.id)) return;

    const eventoId = cotizacion.value.tipo_evento;
    if (!eventoId) {
        toast.add({ severity: 'warn', summary: 'Selecciona un Evento', detail: 'Debes seleccionar el tipo de evento en el Paso 1 antes de elegir espacios.', life: 4000 });
        return;
    }

    cotizacion.value.espacios.push({
        espacio_id: espacio.id,
        dias: conteoTemporadas.value.total > 0 ? conteoTemporadas.value.total : 1,
        tipo_tarifa_id: null,
        evento_id: eventoId, // Guardamos el evento_id para filtrar tarifas
        precio_baja: 0,
        precio_alta: 0,
        precio_aplicado: 0
    });

    // Cargar tarifas básicas del espacio para visualización
    if (!tarifasPorEspacio.value[espacio.id]) {
        try {
            // Intentamos cargar usando el nuevo endpoint con evento_id
            const { data } = await tarifaServices.obtenerPorEspacio(espacio.id);
            tarifasPorEspacio.value[espacio.id] = data;
        } catch (e) {
            console.error("No se pudo extraer las tarifas dinámicamente", e)
        }
    }

    // Auto-seleccionar la tarifa que corresponde al evento seleccionado
    await autoSeleccionarTarifa(espacio.id, eventoId);
};

/**
 * Auto-selecciona la tarifa que corresponde al evento_id actual.
 * Busca en el endpoint filtrado por evento: GET /api/tarifas/filtro/{espacioId}/{temporadaId}/{eventoId}
 */
const autoSeleccionarTarifa = async (espacioId, eventoId) => {
    const index = cotizacion.value.espacios.findIndex(e => Number(e.espacio_id) === Number(espacioId));
    if (index === -1) return;

    const parseItem = (item) => ({
        precio: item ? Number(item.precio_dia || 0) : 0,
        id: item ? item.id : null
    });

    // PROCESAR TEMPORADA BAJA
    if (conteoTemporadas.value.baja.count > 0 && conteoTemporadas.value.baja.id) {
        try {
            const { data } = await tarifaServices.filtrarPorEvento(espacioId, conteoTemporadas.value.baja.id, eventoId);
            const body = data?.data ? data.data : data;
            const item = Array.isArray(body) ? body[0] : body;
            const result = parseItem(item);
            cotizacion.value.espacios[index].precio_baja = result.precio;
            cotizacion.value.espacios[index].tarifa_id_baja = result.id;
            cotizacion.value.espacios[index].tipo_tarifa_id = result.id;
        } catch (e) {
            console.warn(`No se encontró tarifa para espacio=${espacioId}, temp=baja, evento=${eventoId}`, e);
            cotizacion.value.espacios[index].precio_baja = 0;
            cotizacion.value.espacios[index].tarifa_id_baja = null;
        }
    } else {
        cotizacion.value.espacios[index].precio_baja = 0;
        cotizacion.value.espacios[index].tarifa_id_baja = null;
    }

    // PROCESAR TEMPORADA ALTA
    if (conteoTemporadas.value.alta.count > 0 && conteoTemporadas.value.alta.id) {
        try {
            const { data } = await tarifaServices.filtrarPorEvento(espacioId, conteoTemporadas.value.alta.id, eventoId);
            const body = data?.data ? data.data : data;
            const item = Array.isArray(body) ? body[0] : body;
            const result = parseItem(item);
            cotizacion.value.espacios[index].precio_alta = result.precio;
            cotizacion.value.espacios[index].tarifa_id_alta = result.id;
            if (!cotizacion.value.espacios[index].tipo_tarifa_id) {
                cotizacion.value.espacios[index].tipo_tarifa_id = result.id;
            }
        } catch (e) {
            console.warn(`No se encontró tarifa para espacio=${espacioId}, temp=alta, evento=${eventoId}`, e);
            cotizacion.value.espacios[index].precio_alta = 0;
            cotizacion.value.espacios[index].tarifa_id_alta = null;
        }
    } else {
        cotizacion.value.espacios[index].precio_alta = 0;
        cotizacion.value.espacios[index].tarifa_id_alta = null;
    }
};

/**
 * Retorna el nombre descriptivo de la tarifa seleccionada para un espacio.
 */
const tarifaSeleccionada = (espacioId) => {
    const sp = getEspacioData(espacioId);
    if (!sp?.tipo_tarifa_id) return null;
    return sp.tipo_tarifa_id;
};

/**
 * Cuando cambia el tipo de evento, limpiamos los espacios seleccionados
 * porque las tarifas disponibles cambian.
 */
const onTipoEventoChange = () => {
    // Limpiar espacios seleccionados porque las tarifas dependen del evento
    cotizacion.value.espacios = [];
    // También limpiamos la caché de tarifas por espacio
    tarifasPorEspacio.value = {};
};

// Función para cargar los precios específicos de temporada al elegir un TIPO de tarifa (mantenida por compatibilidad)
const onTipoTarifaChange = async (espacioId, tipoId) => {
    if (!tipoId) return;
    const eventoId = cotizacion.value.tipo_evento;
    if (!eventoId) return;
    await autoSeleccionarTarifa(espacioId, eventoId);
};

// ============================================================================
// LÓGICA DE SERVICIOS (PASO 3)
// ============================================================================
const toggleServicio = (servicio) => {
    const index = cotizacion.value.servicios.findIndex(s => Number(s.servicio_id) === Number(servicio.id));
    if (index > -1) {
        cotizacion.value.servicios.splice(index, 1);
    } else {
        const comp = serviciosComprometidos.value[servicio.id];
        if (comp && comp.stock !== null && comp.stock > 0 && comp.disponible <= 0) {
            toast.add({
                severity: 'error',
                summary: 'Stock Agotado',
                detail: `No hay inventario disponible de "${servicio.nombre}" para estas fechas. Todo el stock inicial (${comp.stock} ${comp.unidad}) está reservado por otros eventos.`,
                life: 6000
            });
            return;
        }
        if (comp && comp.total_comprometido > 0) {
            toast.add({
                severity: 'warn',
                summary: 'Stock con reservas activas',
                detail: `Hay ${comp.total_comprometido} ${comp.unidad} en uso en estas fechas. Quedan ${comp.disponible} disponibles de un stock inicial de ${comp.stock}.`,
                life: 5000
            });
        }
        cotizacion.value.servicios.push({
            servicio_id: servicio.id,
            nombre: servicio.nombre,
            precio: Number(servicio.precio),
            cantidad: 1,
            dias: servicio.porEv ? 1 : (conteoTemporadas.value.total || 1),
            porEv: servicio.porEv,
            unidad: servicio.unidad
        });
    }
};

const isServicioSelected = (id) => {
    return cotizacion.value.servicios.some(s => Number(s.servicio_id) === Number(id));
};

const getServicioData = (id) => {
    return cotizacion.value.servicios.find(s => Number(s.servicio_id) === Number(id)) || {};
};

const calculateServicioSubtotal = (s) => {
    if (s.porEv) return (s.cantidad || 0) * (s.precio || 0);
    return (s.cantidad || 0) * (s.precio || 0) * (s.dias || 0);
};

const paso3Subtotal = computed(() => {
    return cotizacion.value.servicios.reduce((sum, s) => sum + calculateServicioSubtotal(s), 0);
});

/**
 * Quita un espacio del arreglo.
 */
const deselectEspacio = (espacioId) => {
    cotizacion.value.espacios = cotizacion.value.espacios.filter(e => e.espacio_id !== espacioId);
};

// Computa el costo total parcial visible en la barra flotante (Paso 2)
const paso2Subtotal = computed(() => {
    let sum = 0;
    cotizacion.value.espacios.forEach(sp => {
        if (sp.tipo_tarifa_id) {
            const sub = calculateSubtotal(sp.espacio_id);
            sp.precio_aplicado = sub;
            sum += sub;
        }
    });
    return sum;
});

/**
 * Evento disparado cuando el usuario elige una entidad (Cliente o Institución) en el primer Select.
 * - Si es Cliente: Se asume que él mismo es el contacto, por lo que se auto-asignan los IDs.
 * - Si es Institución: Filtramos la lista de todas las personas vinculadas a esa institución para mostrarlas en el segundo Select.
 */
const onEntidadChange = () => {
    cotizacion.value.contacto_id = null; // Reiniciar contacto al cambiar de entidad
    if (selectedEntidad.value?.tipo === 'cliente') {
        cotizacion.value.contacto_id = selectedEntidad.value.id; // Autoasignar si es persona
    } else if (selectedEntidad.value?.tipo === 'institucion') {
        // Cargar contactos vinculados a la institución seleccionada
        personasOptions.value = entidades.value.filter(e => e.tipo === 'cliente' && e.cliente_id === selectedEntidad.value.id);
    }
};

/**
 * Limpia la selección principal y por ende también el contacto.
 */
const deseleccionarEntidad = () => {
    cotizacion.value.entidad_id = null;
    cotizacion.value.contacto_id = null;
};

/**
 * Limpia únicamente la selección del contacto vinculado.
 */
const deseleccionarContacto = () => {
    cotizacion.value.contacto_id = null;
};

// ============================================================================
// GESTIÓN DEL MODAL PARA CREACIÓN EN MUB (MEMORIA)
// ============================================================================
const showModalCliente = ref(false); // Define si el modal está abierto o cerrado.
const isCreatingContacto = ref(false); // True: se crea un contacto para una Inst. / False: se crea una Entidad principal.

// Modelo temporal para el formulario del modal.
const nuevoRegistro = ref({ nit: '', nombre: '', telefono: '', telefono_codigo: defaultCode, telefono_fijo: '', email: '', tipo: 'cliente' });

/**
 * Prepara y abre el modal para crear un Cliente (Persona Natural).
 */
const openModalNuevoCliente = () => {
    isCreatingContacto.value = false;
    nuevoRegistro.value = { nit: '', nombre: '', telefono: '', telefono_codigo: defaultCode, telefono_fijo: '', email: '', tipo: 'cliente' };
    showModalCliente.value = true;
};

/**
 * Prepara y abre el modal para crear una Institución o Empresa.
 */
const openModalNuevaInstitucion = () => {
    isCreatingContacto.value = false;
    nuevoRegistro.value = { nit: '', nombre: '', telefono: '', telefono_codigo: defaultCode, telefono_fijo: '', email: '', tipo: 'institucion' };
    showModalCliente.value = true;
};

/**
 * Prepara y abre el modal para crear un Cliente (Persona) que será vinculado como contacto a la institución seleccionada.
 */
const openModalNuevoContacto = () => {
    isCreatingContacto.value = true;
    nuevoRegistro.value = { nit: '', nombre: '', telefono: '', telefono_codigo: defaultCode, telefono_fijo: '', email: '', tipo: 'cliente' };
    showModalCliente.value = true;
};

/**
 * Guarda en memoria el registro temporal, genera un ID único provisional y 
 * lo enlaza con la cotización en curso. No hace petición a API todavía.
 */
const guardarNuevoRegistro = () => {
    if (!nuevoRegistro.value.nombre?.trim()) {
        toast.add({
            severity: 'warn',
            summary: 'Nombre requerido',
            detail: 'Debe ingresar el nombre o razón social.',
            life: 3500
        });
        return;
    }

    // Validación temprana contra correos ya registrados en el sistema
    if (nuevoRegistro.value.email?.trim()) {
        const emailNorm = nuevoRegistro.value.email.trim().toLowerCase();
        const duplicado = entidades.value.find(e =>
            (e.email?.toLowerCase() === emailNorm || e.correo?.toLowerCase() === emailNorm)
        );
        if (duplicado) {
            toast.add({
                severity: 'error',
                summary: 'Correo ya registrado',
                detail: `El correo "${emailNorm}" ya pertenece a "${duplicado.nombre}". Debe utilizar un correo diferente o seleccionar a dicho cliente del listado.`,
                life: 6000
            });
            return;
        }
    }

    const newId = 'temp_' + Date.now();
    const newItem = { id: newId, ...nuevoRegistro.value, isNew: true };

    entidades.value.push(newItem); // Agregamos a la lista global en memoria

    if (isCreatingContacto.value) {
        // Enlazar el contacto nuevo a la institución actualmente seleccionada
        if (selectedEntidad.value) {
            newItem.cliente_id = selectedEntidad.value.id;
        }
        personasOptions.value.push(newItem); // Añadirlo a la lista visual del select secundario
        cotizacion.value.contacto_id = newId; // Auto-seleccionarlo
    } else {
        // Si era una nueva entidad principal, auto-seleccionarla
        cotizacion.value.entidad_id = newId;
        onEntidadChange(); // Activar la lógica reactiva (llenar contacto si es cliente, etc.)
    }

    showModalCliente.value = false; // Cerrar Modal
};

const router = useRouter();
const toast = useToast();
const isSubmitting = ref(false);
const isReloading = ref(false);

const imprimirCotizacion = () => {
    generarPreviewPDF();
};

/**
 * Construye el payload unificado para guardar o previsualizar la cotización.
 * @param {string|number} entidadId ID de la entidad
 * @param {string|number} contactoId ID del contacto
 * @param {boolean} isPreview Si es vista previa inyectamos datos completos para el PDF
 */
const buildCotizacionPayload = (entidadId, contactoId, isPreview = false) => {
    const payload = {
        descripcion: cotizacion.value.descripcion || `Cotización para Evento`,
        fecha_ini:   formatDateToYMD(cotizacion.value.fecha_inicio),
        fecha_fin:   formatDateToYMD(cotizacion.value.fecha_fin || cotizacion.value.fecha_inicio),
        evento_id:   cotizacion.value.tipo_evento, 
        clientes:    [],
        tarifas:     [],
        servicios:   []
    };

    if (entidadId) {
        const ent = entidades.value.find(e => e.id === entidadId);
        if (ent && ent.isNew) {
            payload.clientes.push({
                is_new: true,
                id: ent.id,
                tipo: ent.tipo,
                nombre: ent.nombre,
                nit: ent.nit,
                email: ent.email,
                correo: ent.email,
                telefono: ent.telefono,
                telefono_codigo: ent.telefono_codigo || defaultCode,
                telefono_fijo: ent.telefono_fijo,
                ...(isPreview ? ent : {})
            });
        } else if (entidadId) {
            let obj = { id: entidadId };
            if (isPreview && ent) Object.assign(obj, ent);
            payload.clientes.push(obj);
        }
    }
    
    if (contactoId && contactoId !== entidadId) {
        const cont = entidades.value.find(e => e.id === contactoId);
        if (cont && cont.isNew) {
            payload.clientes.push({
                is_new: true,
                id: cont.id,
                tipo: 'cliente',
                nombre: cont.nombre,
                nit: cont.nit,
                email: cont.email,
                correo: cont.email,
                telefono: cont.telefono,
                telefono_codigo: cont.telefono_codigo || defaultCode,
                telefono_fijo: cont.telefono_fijo,
                cliente_id: cont.cliente_id,
                ...(isPreview ? cont : {})
            });
        } else if (contactoId) {
            let obj = { id: contactoId };
            if (isPreview && cont) Object.assign(obj, cont);
            payload.clientes.push(obj);
        }
    }

    cotizacion.value.espacios.forEach(sp => {
        const diasBaja = sp._dias_baja !== undefined ? sp._dias_baja : conteoTemporadas.value.baja.count;
        const diasAlta = sp._dias_alta !== undefined ? sp._dias_alta : conteoTemporadas.value.alta.count;

        if (sp.tarifa_id_baja && diasBaja > 0) {
            payload.tarifas.push({ id: sp.tarifa_id_baja, dias: diasBaja, precio_aplicado: sp.precio_baja });
        }
        if (sp.tarifa_id_alta && diasAlta > 0) {
            payload.tarifas.push({ id: sp.tarifa_id_alta, dias: diasAlta, precio_aplicado: sp.precio_alta });
        }
    });

    cotizacion.value.servicios.forEach(sv => {
        payload.servicios.push({
            id: sv.servicio_id, cantidad: sv.cantidad, dias: sv.dias || conteoTemporadas.value.total || 1, precio_aplicado: sv.precio
        });
    });

    return payload;
};

const guardarCotizacionCompleta = async () => {
    if (isSubmitting.value) return;

    try {
        isSubmitting.value = true;

        const entidadId = cotizacion.value.entidad_id;
        const contactoId = cotizacion.value.contacto_id;

        // Construir payload atómico (los clientes nuevos se envían con is_new: true para crearse dentro de DB::transaction)
        const payload = buildCotizacionPayload(entidadId, contactoId);

        if (!cotizacion.value.descripcion) {
            const ent = entidades.value.find(e => e.id === entidadId);
            if (ent?.nombre) {
                payload.descripcion = `Cotización para ${ent.nombre}`;
            }
        }

        // Construir FormData si hay documentos adjuntos
        let requestData = payload;
        if (archivoSolicitud.value || archivoHabilitacion.value) {
            const formData = new FormData();
            formData.append('descripcion', payload.descripcion);
            formData.append('fecha_ini', payload.fecha_ini);
            formData.append('fecha_fin', payload.fecha_fin);
            formData.append('evento_id', payload.evento_id);
            formData.append('clientes', JSON.stringify(payload.clientes));
            formData.append('tarifas', JSON.stringify(payload.tarifas));
            formData.append('servicios', JSON.stringify(payload.servicios));

            if (archivoSolicitud.value) {
                formData.append('solicitud_arrendamiento', archivoSolicitud.value);
            }
            if (archivoHabilitacion.value) {
                formData.append('verificacion_habilitacion', archivoHabilitacion.value);
            }
            requestData = formData;
        }

        // Guardamos todo en la base de datos en una única transacción atómica con DB::transaction
        const response = await cotizacionServices.guardar(requestData);

        isSubmitting.value = false;

        const codigoGenerado = response.data?.codigo || response.data?.data?.codigo || 'Registrada exitosamente';

        toast.add({
            severity: 'success',
            summary:  `Cotización ${codigoGenerado}`,
            detail:   'La cotización se guardó exitosamente con todas sus entidades.',
            life:     8000
        });

        isReloading.value = true;
        setTimeout(() => {
            window.location.reload();
        }, 2500);

    } catch (e) {
        isSubmitting.value = false;
        console.error("Error al guardar la cotización", e);
        const detail = e.response?.data?.message || 'No se pudo guardar la cotización. Verifique los datos ingresados.';
        toast.add({
            severity: 'error',
            summary:  'Error al Guardar',
            detail:   detail,
            life:     6000
        });
    }
};

const generarPreviewPDF = async () => {
    try {
        // El backend generará el PDF y pintará "NO REGISTRADA - VISTA PREVIA"
        const payload = buildCotizacionPayload(cotizacion.value.entidad_id, cotizacion.value.contacto_id, true);

        const response = await cotizacionServices.preview(payload);

        // Verificar si el blob es realmente un JSON (error)
        if (response.data.type === 'application/json') {
            const reader = new FileReader();
            reader.onload = () => {
                const errorData = JSON.parse(reader.result);
                toast.add({
                    severity: 'error',
                    summary: 'Error de Servidor',
                    detail: errorData.message || 'Error al generar PDF',
                    life: 5000
                });
            };
            reader.readAsText(response.data);
            return;
        }

        const blob = new Blob([response.data], { type: 'application/pdf' });

        if (pdfUrl.value) URL.revokeObjectURL(pdfUrl.value);
        // Añadimos parámetros para ocultar el toolbar del navegador y centrar la hoja
        pdfUrl.value = window.URL.createObjectURL(blob) + '#toolbar=0&navpanes=0&scrollbar=1&view=FitH';
        showPdfPreview.value = true;
    } catch (e) {
        console.error("Error al generar vista previa", e);
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo conectar con el servicio de previsualización.', life: 3000 });
    }
};
</script>

<style scoped>
/* ========================================================================= */
/* CSS ESPECÍFICO PARA PERSONALIZAR EL STEPPER DE PRIMEVUE                   */
/* ========================================================================= */

/* Da padding horizontal a la lista de pestañas */
:deep(.p-step-list) {
    padding: 0 1rem;
}

/* Base style de cada pestaña. Borramos el fondo transparente borde. */
:deep(.p-step) {
    padding: 1.25rem 1rem;
    border-bottom: 2px solid transparent;
}

/* Indicador de pestaña activa que imita un sub-borde contínuo */
:deep(.p-step-active) {
    border-bottom: 2px solid var(--p-primary-color) !important;
}

/* Transiciones para la pantalla de carga */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
