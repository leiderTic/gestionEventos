<template>
    <div class="space-y-4">
        <!-- BARRA SUPERIOR DE CONTROL DEL ESTUDIO (CON SELECTOR DE CATÁLOGO OFICIAL) -->
        <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs">
            
            <!-- Left: Document Switcher en la Cabecera (Libera espacio para el Lienzo ~75%) -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary dark:bg-primary/20 dark:text-primary-300 flex items-center justify-center shrink-0 shadow-2xs">
                    <i class="pi pi-palette text-lg"></i>
                </div>

                <div class="space-y-0.5">
                    <div class="text-[10px] text-muted-color uppercase font-bold tracking-tight">Plantilla Oficial en Edición</div>
                    <div class="flex items-center gap-2">
                        <!-- SELECTOR DE PLANTILLAS MAESTRAS (DROPDOWN EN TOPBAR) -->
                        <div class="relative">
                            <Dropdown
                                v-model="plantillaSeleccionadaId"
                                :options="plantillas"
                                optionLabel="titulo"
                                optionValue="id"
                                placeholder="Seleccionar Documento Oficial"
                                class="w-72 sm:w-80 text-xs font-bold shadow-2xs"
                                @change="onPlantillaDropdownChange"
                            >
                                <template #value="slotProps">
                                    <div v-if="plantillaActiva" class="flex items-center gap-2 truncate">
                                        <i :class="[
                                            'text-xs shrink-0',
                                            esServiciosAdicionales ? 'pi pi-box text-indigo-600' : 'pi pi-file-edit text-primary'
                                        ]"></i>
                                        <span class="font-bold text-xs truncate">{{ plantillaActiva.titulo }}</span>
                                    </div>
                                    <span v-else>{{ slotProps.placeholder }}</span>
                                </template>
                                <template #option="slotProps">
                                    <div class="flex items-center justify-between gap-2 w-full text-xs py-0.5">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <i :class="[
                                                'text-xs shrink-0',
                                                slotProps.option.codigo.includes('SERVICIOS') ? 'pi pi-box text-indigo-600' : 'pi pi-file-edit text-primary'
                                            ]"></i>
                                            <span class="font-bold truncate">{{ slotProps.option.titulo }}</span>
                                        </div>
                                        <Tag :value="slotProps.option.activo ? 'Activa' : 'Borrador'" :severity="slotProps.option.activo ? 'success' : 'warn'" class="text-[9px] shrink-0" />
                                    </div>
                                </template>
                            </Dropdown>
                        </div>

                        <!-- Botón para Crear Nueva Plantilla -->
                        <Button
                            icon="pi pi-plus"
                            severity="secondary"
                            outlined
                            size="small"
                            class="!w-9 !h-9 !p-0 shrink-0"
                            title="Crear Nueva Plantilla Oficial"
                            @click="abrirCrearPlantilla"
                        />
                    </div>
                </div>
            </div>

            <!-- Right: Estado de la Plantilla + Simular Naturaleza Jurídica + Deshacer + Guardar -->
            <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto justify-end">
                <!-- Estado Activo/Borrador de la Plantilla en la BD -->
                <div class="flex items-center gap-2 bg-surface-50 dark:bg-surface-800 px-3 py-1.5 rounded-xl border border-surface-200 dark:border-surface-700 text-xs">
                    <span class="text-muted-color text-xs font-semibold">Estado:</span>
                    <span :class="['text-xs font-bold', form.activo ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400']">
                        {{ form.activo ? 'Activa' : 'Borrador' }}
                    </span>
                    <InputSwitch v-model="form.activo" title="Activa para uso en emisión o Borrador en edición" />
                </div>

                <!-- Selector para simular la vista del documento según la naturaleza jurídica del cliente (solo cotizaciones) -->
                <div v-if="esArrendamiento || esServiciosAdicionales" class="flex items-center gap-2 bg-surface-50 dark:bg-surface-800 px-3 py-1.5 rounded-xl border border-surface-200 dark:border-surface-700 text-xs">
                    <span class="text-muted-color text-xs font-semibold flex items-center gap-1">
                        <i class="pi pi-eye text-primary"></i> Simular:
                    </span>
                    <Dropdown
                        v-model="simularNaturaleza"
                        :options="listaNaturalezas"
                        placeholder="Naturaleza Jurídica"
                        class="!border-none !shadow-none text-xs font-bold !p-0"
                    />
                </div>

                <Button
                    label="Deshacer"
                    icon="pi pi-refresh"
                    severity="secondary"
                    outlined
                    size="small"
                    :disabled="cargando || guardando"
                    @click="recargarPlantillaActual"
                    title="Restaurar últimos valores guardados"
                />

                <Button
                    label="Guardar Plantilla"
                    icon="pi pi-check"
                    severity="primary"
                    size="small"
                    :loading="guardando"
                    :disabled="cargando || !plantillaActiva"
                    @click="guardarPlantilla"
                    class="font-bold shadow-xs"
                />
            </div>
        </div>

        <!-- WORKSPACE DEDICADO: CONTROLES (~25%) | LIENZO EXTENDIDO (~75%) -->
        <div v-if="cargando" class="py-24 flex flex-col items-center justify-center gap-3 text-muted-color">
            <i class="pi pi-spin pi-spinner text-3xl text-primary"></i>
            <span class="text-sm font-medium">Cargando catálogo oficial de plantillas maestras...</span>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            
            <!-- ======================================================================= -->
            <!-- PANEL IZQUIERDO (~25% - LG: 4 Cols / XL: 3 Cols): EDITOR MODULAR        -->
            <!-- ======================================================================= -->
            <div v-if="plantillaActiva" class="lg:col-span-4 xl:col-span-3 space-y-3 max-h-[84vh] overflow-y-auto overflow-x-hidden pr-1">
                
                <!-- Píldoras de Navegación por Secciones del Documento -->
                <div class="flex flex-wrap gap-1 p-1 bg-surface-100 dark:bg-surface-800 rounded-xl border border-surface-200 dark:border-surface-700 sticky top-0 z-20 backdrop-blur-md">
                    <button
                        type="button"
                        v-for="tab in tabsEditor"
                        :key="tab.id"
                        @click="tabActiva = tab.id"
                        :class="[
                            'flex items-center gap-1.5 px-2 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer border-none flex-1 justify-center',
                            tabActiva === tab.id
                                ? 'bg-surface-0 dark:bg-surface-900 text-primary shadow-xs'
                                : 'bg-transparent text-surface-600 dark:text-surface-400 hover:text-surface-900 dark:hover:text-surface-100'
                        ]"
                    >
                        <i :class="tab.icon"></i>
                        <span>{{ tab.label }}</span>
                    </button>
                </div>

                <!-- BLOQUE 1: MEMBRETE & IDENTIFICACIÓN -->
                <div v-show="tabActiva === 'membrete'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-2 border-b border-surface-200 dark:border-surface-700">
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                            <i class="pi pi-id-card text-primary"></i> Identificación Oficial y CITE
                        </span>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Título Oficial <span class="text-red-500">*</span>
                            </label>
                            <InputText v-model="form.titulo" fluid placeholder="Ej: Respuesta a Solicitud de Cotización por Arrendamiento" />
                        </div>

                        <div>
                            <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                Prefijo CITE <span class="text-red-500">*</span>
                            </label>
                            <InputGroup>
                                <InputGroupAddon class="bg-surface-100 dark:bg-surface-800 text-surface-600 dark:text-surface-300 text-xs font-bold">
                                    <i class="pi pi-hashtag text-primary mr-1"></i> CITE
                                </InputGroupAddon>
                                <InputText v-model.trim="form.prefijo_cite" placeholder="MEFP/UCPP/ UCFCM/NE N°" class="text-xs font-bold" />
                            </InputGroup>
                            <p class="text-[11px] text-muted-color mt-1">Prefijo oficial antes del número correlativo emitido.</p>
                        </div>

                        <!-- LOGO INSTITUCIONAL SUPERIOR -->
                        <div class="pt-2 border-t border-surface-200 dark:border-surface-700 space-y-2.5">
                            <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase">
                                <i class="pi pi-shield text-primary mr-1"></i> Logotipo del Encabezado
                            </label>

                            <!-- Tarjeta ejecutiva con el logo activo -->
                            <div class="p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-2.5">
                                <div class="flex items-center gap-3">
                                    <div class="w-16 h-12 bg-white rounded-lg p-1.5 flex items-center justify-center border border-surface-200 dark:border-surface-600 shadow-2xs shrink-0">
                                        <img
                                            :src="form.estatico?.logo_url || '/image/plantilla/logo-ucpp-oficial.png'"
                                            alt="Logotipo Encabezado"
                                            class="max-h-full max-w-full object-contain"
                                        />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 mb-1">
                                            <span
                                                :class="[
                                                    'text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider inline-flex items-center gap-1',
                                                    esLogoPersonalizado
                                                        ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 dark:border-amber-800'
                                                        : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800'
                                                ]"
                                            >
                                                <i :class="esLogoPersonalizado ? 'pi pi-file-edit' : 'pi pi-check-circle'"></i>
                                                {{ esLogoPersonalizado ? 'Personalizado' : 'Oficial UCPP' }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-muted-color m-0 leading-tight">
                                            {{ esLogoPersonalizado ? 'Logotipo específico asignado a este tipo de documento.' : 'Membrete institucional centralizado oficial de la UCPP.' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 pt-1 border-t border-surface-200/60 dark:border-surface-700/60">
                                    <label class="text-[11px] px-2.5 py-1.5 rounded-lg bg-surface-0 dark:bg-surface-700 hover:bg-surface-100 dark:hover:bg-surface-600 border border-surface-200 dark:border-surface-600 text-surface-700 dark:text-surface-200 transition-colors cursor-pointer flex items-center gap-1.5 font-semibold shadow-2xs">
                                        <i :class="subiendoLogo ? 'pi pi-spin pi-spinner' : 'pi pi-upload'" class="text-primary"></i>
                                        <span>{{ subiendoLogo ? 'Subiendo...' : 'Cambiar logotipo' }}</span>
                                        <input type="file" accept="image/*" class="hidden" :disabled="subiendoLogo" @change="e => onSubirImagen(e, 'logo')" />
                                    </label>

                                    <button
                                        v-if="esLogoPersonalizado"
                                        type="button"
                                        @click="restablecerLogoOficial"
                                        class="text-[11px] px-2.5 py-1.5 rounded-lg bg-surface-0 dark:bg-surface-700 hover:bg-surface-100 dark:hover:bg-surface-600 border border-surface-200 dark:border-surface-600 text-muted-color hover:text-surface-800 dark:hover:text-surface-200 transition-colors cursor-pointer flex items-center gap-1.5 font-semibold shadow-2xs"
                                        title="Restablecer al logotipo oficial institucional"
                                    >
                                        <i class="pi pi-undo text-amber-600"></i>
                                        <span>Restablecer oficial</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- MARCA DE AGUA (FONDO DE AGUA) EDITABLE -->
                        <div class="pt-3 border-t border-surface-200 dark:border-surface-700 space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase">
                                    <i class="pi pi-image text-primary mr-1"></i> Fondo de Agua (Marca de Agua)
                                </label>
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] font-semibold text-muted-color">
                                        {{ form.estatico.mostrar_fondo_agua !== false ? 'Activado' : 'Desactivado' }}
                                    </span>
                                    <InputSwitch v-model="form.estatico.mostrar_fondo_agua" />
                                </div>
                            </div>

                            <div v-show="form.estatico.mostrar_fondo_agua !== false" class="space-y-3 pt-1">
                                <!-- Tarjeta ejecutiva con la marca de agua activa -->
                                <div class="p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-2.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-16 h-14 bg-white rounded-lg p-1.5 flex items-center justify-center border border-surface-200 dark:border-surface-600 shadow-2xs shrink-0">
                                            <img
                                                :src="form.estatico?.fondo_agua_url || '/image/plantilla/fondo-agua.png'"
                                                alt="Marca de Agua"
                                                class="max-h-full max-w-full object-contain"
                                            />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 mb-1">
                                                <span
                                                    :class="[
                                                        'text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider inline-flex items-center gap-1',
                                                        esFondoPersonalizado
                                                            ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 dark:border-amber-800'
                                                            : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800'
                                                    ]"
                                                >
                                                    <i :class="esFondoPersonalizado ? 'pi pi-file-edit' : 'pi pi-check-circle'"></i>
                                                    {{ esFondoPersonalizado ? 'Personalizado' : 'Escudo Oficial' }}
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-muted-color m-0 leading-tight">
                                                {{ esFondoPersonalizado ? 'Imagen de fondo de agua personalizada para este documento.' : 'Escudo de Armas Oficial del Estado Plurinacional de Bolivia.' }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 pt-1 border-t border-surface-200/60 dark:border-surface-700/60">
                                        <label class="text-[11px] px-2.5 py-1.5 rounded-lg bg-surface-0 dark:bg-surface-700 hover:bg-surface-100 dark:hover:bg-surface-600 border border-surface-200 dark:border-surface-600 text-surface-700 dark:text-surface-200 transition-colors cursor-pointer flex items-center gap-1.5 font-semibold shadow-2xs">
                                            <i :class="subiendoFondo ? 'pi pi-spin pi-spinner' : 'pi pi-upload'" class="text-primary"></i>
                                            <span>{{ subiendoFondo ? 'Subiendo...' : 'Cambiar marca de agua' }}</span>
                                            <input type="file" accept="image/*" class="hidden" :disabled="subiendoFondo" @change="e => onSubirImagen(e, 'fondo_agua')" />
                                        </label>

                                        <button
                                            v-if="esFondoPersonalizado"
                                            type="button"
                                            @click="restablecerFondoOficial"
                                            class="text-[11px] px-2.5 py-1.5 rounded-lg bg-surface-0 dark:bg-surface-700 hover:bg-surface-100 dark:hover:bg-surface-600 border border-surface-200 dark:border-surface-600 text-muted-color hover:text-surface-800 dark:hover:text-surface-200 transition-colors cursor-pointer flex items-center gap-1.5 font-semibold shadow-2xs"
                                            title="Restablecer al Escudo Oficial del Estado"
                                        >
                                            <i class="pi pi-undo text-amber-600"></i>
                                            <span>Restablecer oficial</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Control de Opacidad (Sin desbordamiento) -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <label class="text-[11px] font-semibold text-surface-700 dark:text-surface-300">
                                            Nivel de Opacidad en las Hojas:
                                        </label>
                                        <span class="font-bold text-xs px-2 py-0.5 rounded bg-primary-50 dark:bg-primary-950/40 text-primary border border-primary-200 dark:border-primary-800 shadow-2xs">
                                            {{ form.estatico.fondo_agua_opacidad || 25 }}%
                                        </span>
                                    </div>
                                    <div class="w-full pt-1">
                                        <input
                                            type="range"
                                            v-model.number="form.estatico.fondo_agua_opacidad"
                                            min="5"
                                            max="70"
                                            step="5"
                                            class="w-full accent-primary h-2 bg-surface-200 dark:bg-surface-700 rounded-lg cursor-pointer block"
                                        />
                                    </div>
                                    <!-- Píldoras de selección rápida de opacidad -->
                                    <div class="flex items-center justify-between gap-1 pt-1">
                                        <button
                                            type="button"
                                            v-for="opc in [10, 20, 25, 35, 50]"
                                            :key="opc"
                                            @click="form.estatico.fondo_agua_opacidad = opc"
                                            :class="[
                                                'px-1.5 py-0.5 rounded text-[10px] transition-all cursor-pointer border flex-1 text-center font-medium',
                                                (form.estatico.fondo_agua_opacidad || 25) === opc
                                                    ? 'bg-primary text-white border-primary font-bold shadow-2xs'
                                                    : 'bg-surface-100 dark:bg-surface-800 text-surface-600 dark:text-surface-300 border-surface-200 dark:border-surface-700 hover:bg-surface-200 dark:hover:bg-surface-700'
                                            ]"
                                        >
                                            {{ opc }}%
                                        </button>
                                    </div>
                                    <p class="text-[10.5px] text-muted-color pt-0.5 leading-snug">
                                        Recomendado: 20% a 30% para asegurar legibilidad óptima de los textos oficiales.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BLOQUE ENCABEZADO TABULAR (A / DE / VÍA / REF) -->
                <div v-show="tabActiva === 'encabezado'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-4 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-surface-200 dark:border-surface-700">
                        <span class="font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                            <i class="pi pi-users text-primary"></i> Encabezado (A / DE / VÍA)
                        </span>
                    </div>

                    <div class="space-y-3">
                        <!-- DESTINATARIO (A:) -->
                        <div class="p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-2">
                            <span class="font-bold text-primary block uppercase">A: (Destinatario)</span>
                            <div>
                                <label class="block text-xs font-semibold text-muted-color mb-0.5">Nombre y Título</label>
                                <InputText v-model.trim="form.estatico.destinatario_nombre" fluid class="text-xs font-bold" placeholder="Ej: Lic. Juan Carlos Pérez" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-muted-color mb-0.5">Cargo Institucional</label>
                                <InputText v-model.trim="form.estatico.destinatario_cargo" fluid class="text-xs" placeholder="Ej: Director General Ejecutivo" />
                            </div>
                        </div>

                        <!-- VÍA: (Opcional) -->
                        <div v-if="!esMemorandum" class="p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-2">
                            <span class="font-bold text-surface-700 dark:text-surface-300 block uppercase">VÍA: (Opcional)</span>
                            <div>
                                <label class="block text-xs font-semibold text-muted-color mb-0.5">Nombre y Título</label>
                                <InputText v-model.trim="form.estatico.via_nombre" fluid class="text-xs font-bold" placeholder="Ej: Ing. María Flores" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-muted-color mb-0.5">Cargo</label>
                                <InputText v-model.trim="form.estatico.via_cargo" fluid class="text-xs" placeholder="Ej: Jefa de Unidad de Eventos" />
                            </div>
                        </div>

                        <!-- REMITENTE (DE:) -->
                        <div class="p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-2">
                            <span class="font-bold text-primary block uppercase">DE: (Remitente)</span>
                            <div>
                                <label class="block text-xs font-semibold text-muted-color mb-0.5">Nombre y Título</label>
                                <InputText v-model.trim="form.estatico.remitente_nombre" fluid class="text-xs font-bold" placeholder="Ej: Lic. Carlos Mendoza" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-muted-color mb-0.5">Cargo Institucional</label>
                                <InputText v-model.trim="form.estatico.remitente_cargo" fluid class="text-xs" placeholder="Ej: Responsable de Comercialización" />
                            </div>
                        </div>

                        <!-- REFERENCIA (REF.:) -->
                        <div>
                            <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Referencia / Asunto (REF.:)</label>
                            <InputText v-model.trim="form.estatico.referencia" fluid class="text-xs font-bold" placeholder="Ej: SOLICITUD DE AUTORIZACIÓN DE FECHAS" />
                        </div>
                    </div>
                </div>

                <!-- BLOQUE SECCIONES DE INFORME TÉCNICO (I A IV) -->
                <div v-show="tabActiva === 'informe_secciones'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-4 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-surface-200 dark:border-surface-700">
                        <span class="font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                            <i class="pi pi-chart-bar text-primary"></i> Secciones Canónicas del Informe
                        </span>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label class="block font-bold text-surface-800 dark:text-surface-200 uppercase mb-1">I. Antecedentes</label>
                            <Textarea v-model="form.estatico.seccion_antecedentes" rows="3" fluid autoResize class="text-xs" placeholder="Redacte antecedentes normativos, antecedentes de hecho o solicitudes previas..." />
                        </div>
                        <div>
                            <label class="block font-bold text-surface-800 dark:text-surface-200 uppercase mb-1">II. Análisis / Desarrollo Técnico</label>
                            <Textarea v-model="form.estatico.seccion_analisis" rows="4" fluid autoResize class="text-xs" placeholder="Detalle la evaluación técnica, verificación de espacios, logística o inspección..." />
                        </div>
                        <div>
                            <label class="block font-bold text-surface-800 dark:text-surface-200 uppercase mb-1">III. Conclusiones</label>
                            <Textarea v-model="form.estatico.seccion_conclusiones" rows="3" fluid autoResize class="text-xs" placeholder="Sintetice las conclusiones alcanzadas..." />
                        </div>
                        <div>
                            <label class="block font-bold text-surface-800 dark:text-surface-200 uppercase mb-1">IV. Recomendaciones</label>
                            <Textarea v-model="form.estatico.seccion_recomendaciones" rows="3" fluid autoResize class="text-xs" placeholder="Establezca las sugerencias técnicas a la autoridad..." />
                        </div>
                    </div>
                </div>

                <!-- BLOQUE 2: PÁRRAFOS INSTITUCIONALES (DINÁMICOS) -->
                <div v-show="tabActiva === 'parrafos'" class="space-y-3">
                    <div class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-2 border-b border-surface-200 dark:border-surface-700">
                            <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                                <i class="pi pi-align-left text-primary"></i> {{ esGenerico ? 'Cuerpo Principal del Documento' : 'Párrafo Principal de Saludo' }}
                            </span>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div v-if="esArrendamiento">
                                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                    Párrafo de Agradecimiento e Inicio
                                </label>
                                <Textarea v-model="form.estatico.parrafo_agradecimiento" rows="3" fluid autoResize placeholder="Redacte el párrafo de agradecimiento institucional..." />
                            </div>

                            <div v-else-if="esServiciosAdicionales">
                                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                    Párrafo de Introducción a Servicios Adicionales
                                </label>
                                <Textarea v-model="form.estatico.parrafo_intro" rows="3" fluid autoResize placeholder="Redacte el párrafo de introducción a servicios..." />
                            </div>

                            <div v-else>
                                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                                    Párrafo Principal / Introductorio del Documento
                                </label>
                                <Textarea v-model="form.estatico.parrafo_intro" rows="4" fluid autoResize placeholder="Escriba aquí el contenido o cuerpo del documento (deje en blanco si utilizará cláusulas dinámicas)..." />
                            </div>
                        </div>
                    </div>

                    <!-- PÁRRAFOS ADICIONALES DINÁMICOS (+ Añadir Párrafo) -->
                    <div class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-surface-200 dark:border-surface-700">
                            <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                                <i class="pi pi-plus-circle text-primary"></i> Párrafos Adicionales
                            </span>
                            <Button
                                label="Añadir Párrafo"
                                icon="pi pi-plus"
                                size="small"
                                severity="primary"
                                text
                                class="!p-1 text-xs font-bold"
                                @click="agregarParrafoAdicional"
                            />
                        </div>

                        <div v-if="form.estatico.parrafos_adicionales && form.estatico.parrafos_adicionales.length > 0" class="space-y-3">
                            <div
                                v-for="(p, pIdx) in form.estatico.parrafos_adicionales"
                                :key="p.id || pIdx"
                                class="p-3 rounded-xl border border-surface-200 dark:border-surface-700 bg-surface-50 dark:bg-surface-800/60 space-y-2 text-xs"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <InputText v-model="p.titulo" placeholder="Título opcional (ej: Condiciones Técnicas)" class="text-xs font-bold flex-1" />
                                    <Button icon="pi pi-trash" severity="danger" text size="small" class="!w-7 !h-7 !p-0" @click="eliminarParrafoAdicional(pIdx)" title="Eliminar párrafo" />
                                </div>
                                <Textarea v-model="p.texto" rows="2" fluid autoResize placeholder="Redactar el texto del párrafo institucional..." class="text-xs" />
                            </div>
                        </div>
                        <div v-else class="py-5 text-center text-xs text-muted-color border border-dashed rounded-xl border-surface-200 dark:border-surface-700">
                            No hay cláusulas adicionales. Pulsa <b>"Añadir Párrafo"</b> para agregar nuevas especificaciones libres.
                        </div>
                    </div>
                </div>

                <!-- BLOQUE 3: REQUISITOS LEGALES POR NATURALEZA JURÍDICA -->
                <div v-show="tabActiva === 'legales'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-2 border-b border-surface-200 dark:border-surface-700">
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                            <i class="pi pi-briefcase text-primary"></i> Cláusula B: Requisitos Legales
                        </span>
                    </div>

                    <!-- Selector de la Naturaleza a Configurar -->
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">
                            Seleccionar Naturaleza Jurídica
                        </label>
                        <Dropdown
                            v-model="naturalezaSeleccionadaEditor"
                            :options="listaNaturalezas"
                            class="w-full text-xs font-bold"
                        />
                    </div>

                    <!-- Editor de Requisitos de la Naturaleza Actual -->
                    <div v-if="requisitosActualesEditor" class="space-y-3 pt-1 border-t border-surface-100 dark:border-surface-800">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-surface-800 dark:text-surface-200">
                                {{ requisitosActualesEditor.inciso }} {{ requisitosActualesEditor.titulo }}
                            </span>
                            <span class="text-muted-color text-[11px]">
                                {{ requisitosActualesEditor.requisitos?.length || 0 }} requisitos
                            </span>
                        </div>

                        <!-- Lista de Requisitos de este tipo -->
                        <div class="space-y-2">
                            <div
                                v-for="(req, rIdx) in requisitosActualesEditor.requisitos"
                                :key="rIdx"
                                class="flex items-start gap-2 p-2 rounded-lg bg-surface-50 dark:bg-surface-800 border border-surface-200 dark:border-surface-700 text-xs"
                            >
                                <span class="font-bold text-primary shrink-0 mt-1">{{ getRomano(rIdx) }}</span>
                                <Textarea v-model="requisitosActualesEditor.requisitos[rIdx]" rows="2" fluid autoResize class="text-xs flex-1" />
                                <Button icon="pi pi-times" severity="secondary" text size="small" class="!w-6 !h-6 !p-0 mt-1" @click="eliminarRequisito(rIdx)" title="Eliminar este requisito" />
                            </div>
                        </div>

                        <!-- Añadir nuevo requisito -->
                        <div class="flex items-center gap-2 pt-1">
                            <InputText v-model="nuevoRequisitoTexto" fluid placeholder="Escribir nuevo requisito legal..." class="text-xs" @keyup.enter="agregarRequisito" />
                            <Button label="Añadir" icon="pi pi-plus" size="small" severity="primary" class="text-xs font-bold shrink-0" @click="agregarRequisito" :disabled="!nuevoRequisitoTexto.trim()" />
                        </div>
                    </div>
                    <div v-else class="py-6 text-center text-xs text-muted-color border border-dashed rounded-xl border-surface-200 dark:border-surface-700 space-y-2">
                        <i class="pi pi-briefcase text-2xl text-muted-color/60 block"></i>
                        <p class="m-0 font-medium">Esta plantilla no tiene requisitos legales configurados para esta naturaleza.</p>
                        <Button label="Habilitar Requisitos Estándar" icon="pi pi-plus" size="small" severity="secondary" text class="text-xs" @click="inicializarRequisitosEstandar" />
                    </div>
                </div>

                <!-- BLOQUE 4: CUENTAS FISCALES Y PLAZOS -->
                <div v-show="tabActiva === 'cuentas'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-4 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-surface-200 dark:border-surface-700">
                        <span class="font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                            <i class="pi pi-wallet text-primary"></i> Cuentas Banco Unión
                        </span>
                    </div>

                    <!-- Cuenta de Anticipo / Pago (Recursos Propios) -->
                    <div class="space-y-2 p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700">
                        <div class="font-bold text-surface-800 dark:text-surface-200 text-xs flex items-center gap-1.5">
                            <i class="pi pi-credit-card text-emerald-600"></i> Recursos Propios (Anticipo / Pago)
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold text-muted-color mb-0.5">Banco</label>
                                <InputText v-model="form.parametros.cuenta_anticipo_banco" fluid class="text-xs" placeholder="Ej: Banco Unión S.A." />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-muted-color mb-0.5">N° Cuenta</label>
                                <InputText v-model="form.parametros.cuenta_anticipo_numero" fluid class="text-xs font-mono font-bold" placeholder="Ej: 10000041434220" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-muted-color mb-0.5">Titular de la Cuenta</label>
                            <InputText v-model="form.parametros.cuenta_anticipo_titular" fluid class="text-xs font-bold" placeholder="Ej: MEFP-UCPP-RECURSOS PROPIOS" />
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <div>
                                <label class="block text-[11px] font-semibold text-muted-color mb-0.5">% Anticipo</label>
                                <InputNumber v-model="form.parametros.porcentaje_anticipo" :min="0" :max="100" suffix="%" fluid class="text-xs" placeholder="Ej: 20%" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-muted-color mb-0.5">% Saldo</label>
                                <InputNumber v-model="form.parametros.porcentaje_saldo" :min="0" :max="100" suffix="%" fluid class="text-xs" placeholder="Ej: 80%" />
                            </div>
                        </div>
                    </div>

                    <!-- Cuenta de Garantía (Fondo Rotativo) -->
                    <div class="space-y-2 p-3 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700">
                        <div class="font-bold text-surface-800 dark:text-surface-200 text-xs flex items-center gap-1.5">
                            <i class="pi pi-shield text-indigo-600"></i> Fondo Rotativo (Garantía)
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold text-muted-color mb-0.5">Banco</label>
                                <InputText v-model="form.parametros.cuenta_garantia_banco" fluid class="text-xs" placeholder="Ej: Banco Unión S.A." />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-muted-color mb-0.5">N° Cuenta</label>
                                <InputText v-model="form.parametros.cuenta_garantia_numero" fluid class="text-xs font-mono font-bold" placeholder="Ej: 10000041433686" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-muted-color mb-0.5">Titular de la Cuenta</label>
                            <InputText v-model="form.parametros.cuenta_garantia_titular" fluid class="text-xs font-bold" placeholder="Ej: MEFP-UCPP-FONDO ROTATIVO" />
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <div>
                                <label class="block text-[11px] font-semibold text-muted-color mb-0.5">% Garantía</label>
                                <InputNumber v-model="form.parametros.porcentaje_garantia" :min="0" :max="100" suffix="%" fluid class="text-xs" placeholder="Ej: 20%" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-muted-color mb-0.5">Plazo Saldo</label>
                                <InputText v-model="form.parametros.plazo_saldo" fluid class="text-xs" placeholder="Ej: hasta diez (10) días calendario" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BLOQUE 5: PIE INSTITUCIONAL, NORMATIVA Y FIRMAS -->
                <div v-show="tabActiva === 'pie'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-4 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-surface-200 dark:border-surface-700">
                        <span class="font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                            <i class="pi pi-envelope text-primary"></i> Canales y Firmas
                        </span>
                    </div>

                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Teléfono</label>
                                <InputText v-model="form.parametros.telefono" fluid class="text-xs" placeholder="Ej: 77240445" />
                            </div>
                            <div>
                                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Correo Oficial</label>
                                <InputText v-model="form.parametros.correo_electronico" fluid class="text-xs" placeholder="Ej: correo@ucpp.gob.bo" />
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Texto Normativa / Reglamento (Opcional)</label>
                            <Textarea v-model="form.estatico.normativa_reglamento" rows="3" fluid autoResize class="text-xs" placeholder="Redacte la normativa o reglamento aplicable (deje en blanco si no aplica)..." />
                        </div>

                        <div>
                            <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Fórmula de Despedida (Párrafo Cierre)</label>
                            <Textarea v-model="form.estatico.despedida" rows="2" fluid autoResize class="text-xs" placeholder="Ej: Sin otro particular, reitero a usted las seguridades de mi consideración..." />
                        </div>

                        <div>
                            <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Fórmula de Antefirma / Cierre</label>
                            <InputText v-model.trim="form.estatico.formula_cierre" fluid class="text-xs" :placeholder="esEstructuraTabular ? 'Es cuanto informo para fines consiguientes.' : 'Atentamente,'" />
                        </div>

                        <div class="space-y-2 pt-2 border-t border-surface-200 dark:border-surface-700">
                            <div class="flex items-center justify-between">
                                <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase">Pie de Firma Oficial</label>
                                <span v-if="esEstructuraTabular" class="text-xs text-primary font-semibold flex items-center gap-1">
                                    <i class="pi pi-info-circle"></i> Refleja Remitente (DE:)
                                </span>
                            </div>
                            <div v-if="esEstructuraTabular" class="p-2.5 rounded-xl bg-primary-50/60 dark:bg-primary-950/40 border border-primary-200 dark:border-primary-800 text-xs text-surface-700 dark:text-surface-300 space-y-1">
                                <p class="m-0 leading-relaxed">
                                    En documentos tabulares (<b>Informe Técnico</b>, <b>Nota Interna</b>, <b>Memorándum</b>), la primera línea de la firma muestra automáticamente el <b>Nombre del Remitente (DE:)</b> y su <b>Cargo</b> configurados en la pestaña <b>2. A / DE / VÍA</b>.
                                </p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-muted-color mb-0.5">Cargo / Título Firma (Fallback si no hay Remitente)</label>
                                <InputText v-model.trim="form.estatico.cargo_firma" fluid class="text-xs font-bold" placeholder="Ej: DIRECCIÓN GENERAL EJECUTIVA" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-muted-color mb-0.5">Institución / Unidad</label>
                                <InputText v-model.trim="form.estatico.institucion_firma" fluid class="text-xs" placeholder="Ej: Unidad de Coordinación de Programas y Proyectos - UCPP" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-muted-color mb-0.5">Ministerio</label>
                                <InputText v-model.trim="form.estatico.ministerio_firma" fluid class="text-xs" placeholder="Ej: Ministerio de Economía y Finanzas Públicas" />
                            </div>
                        </div>
                    </div>
                </div>


                <!-- BLOQUE VERIF 2: TÍTULO Y FINALIDAD -->
                <div v-show="tabActiva === 'verif_encabezado'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-3 text-xs">
                    <div class="pb-2 border-b border-surface-200 dark:border-surface-700 font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                        <i class="pi pi-align-left text-primary"></i> Encabezado y Finalidad
                    </div>
                    <div>
                        <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Subtítulo Institucional</label>
                        <InputText v-model="form.estatico.subtitulo_institucional" fluid class="text-xs" placeholder="CAMPO FERIAL CHUQUIAGO MARKA" />
                    </div>
                    <div>
                        <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Título del Formulario</label>
                        <Textarea v-model="form.estatico.titulo_formulario" rows="2" fluid autoResize class="text-xs" />
                    </div>
                    <div>
                        <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Párrafo de Finalidad</label>
                        <Textarea v-model="form.estatico.finalidad" rows="4" fluid autoResize class="text-xs" />
                    </div>
                </div>

                <!-- BLOQUE VERIF 3: CRITERIOS DE VERIFICACIÓN (TABLA DINÁMICA) -->
                <div v-show="tabActiva === 'verif_criterios'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-3 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-surface-200 dark:border-surface-700">
                        <span class="font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                            <i class="pi pi-check-circle text-primary"></i> Criterios ({{ (form.estatico?.criterios_verificacion || []).length }})
                        </span>
                        <Button label="Añadir" icon="pi pi-plus" size="small" text @click="agregarCriterioVerificacion" class="!py-1 !px-2 !text-xs font-bold" />
                    </div>
                    <div class="space-y-2.5">
                        <div
                            v-for="(crit, cIdx) in (form.estatico?.criterios_verificacion || [])"
                            :key="cIdx"
                            class="p-2.5 rounded-xl bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-1.5"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-primary text-[11px]">Criterio N.º {{ cIdx + 1 }}</span>
                                <Button icon="pi pi-trash" severity="danger" text rounded size="small" @click="eliminarCriterioVerificacion(cIdx)" class="!w-6 !h-6" />
                            </div>
                            <Textarea v-model="form.estatico.criterios_verificacion[cIdx]" rows="2" fluid autoResize class="text-xs" />
                        </div>
                    </div>
                </div>

                <!-- BLOQUE VERIF 4: OPCIONES DE RESULTADO Y NOTA LEGAL -->
                <div v-show="tabActiva === 'verif_resultado_nota'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-3 text-xs">
                    <div class="pb-2 border-b border-surface-200 dark:border-surface-700 font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                        <i class="pi pi-shield text-primary"></i> Opciones de Resultado y Nota
                    </div>
                    <div v-for="(op, oIdx) in (form.estatico?.opciones_resultado || [])" :key="op.codigo || oIdx" class="space-y-1">
                        <label class="block font-bold text-surface-600 dark:text-surface-300 text-[11px]">Opción: {{ op.codigo }}</label>
                        <InputText v-model="form.estatico.opciones_resultado[oIdx].texto" fluid class="text-xs" />
                    </div>
                    <div class="pt-2 border-t border-surface-200 dark:border-surface-700">
                        <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Nota Legal al Pie</label>
                        <Textarea v-model="form.estatico.nota_legal" rows="5" fluid autoResize class="text-xs" />
                    </div>
                </div>

                <!-- BLOQUES EMISION DE FACTURA -->
                <div v-show="tabActiva === 'factura_cabecera'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-3 text-xs">
                    <div class="pb-2 border-b border-surface-200 dark:border-surface-700 font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                        <i class="pi pi-users text-primary"></i> Cabecera Nota Interna (A / VÍA / DE / REF)
                    </div>
                    <div>
                        <label class="block font-bold text-surface-600 dark:text-surface-300 uppercase mb-1">A: (Destinatario)</label>
                        <InputText v-model="form.parametros.destinatario_nombre" fluid class="text-xs mb-1.5" placeholder="Nombre" />
                        <InputText v-model="form.parametros.destinatario_cargo_institucion" fluid class="text-xs" placeholder="Cargo" />
                    </div>
                    <div class="pt-2 border-t border-surface-200 dark:border-surface-700 space-y-2">
                        <label class="block font-bold text-surface-600 dark:text-surface-300 uppercase">VÍA: (Autoridades intermedias)</label>
                        <div v-for="(vp, vIdx) in (form.parametros.via_personas || [])" :key="vIdx" class="p-2 rounded-lg bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 space-y-1">
                            <InputText v-model="form.parametros.via_personas[vIdx].nombre" fluid class="text-xs" placeholder="Nombre" />
                            <InputText v-model="form.parametros.via_personas[vIdx].cargo" fluid class="text-xs" placeholder="Cargo" />
                        </div>
                    </div>
                    <div class="pt-2 border-t border-surface-200 dark:border-surface-700">
                        <label class="block font-bold text-surface-600 dark:text-surface-300 uppercase mb-1">DE: (Usuario que genera la solicitud)</label>
                        <div class="px-2.5 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-[#990033] dark:text-rose-300 font-semibold text-xs mb-1.5">
                            Dinámico: Usuario autenticado (Ej. Heidy Alicia Burgoa Beltrán)
                        </div>
                        <InputText v-model="form.parametros.remitente_cargo" fluid class="text-xs" placeholder="Cargo por defecto" />
                    </div>
                    <div class="pt-2 border-t border-surface-200 dark:border-surface-700">
                        <label class="block font-bold text-surface-600 dark:text-surface-300 uppercase mb-1">REF.: (Título fijo)</label>
                        <InputText v-model="form.estatico.referencia_titulo" fluid class="text-xs" />
                    </div>
                </div>

                <div v-show="tabActiva === 'factura_cuerpo'" class="p-4 rounded-2xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 shadow-xs space-y-3 text-xs">
                    <div class="pb-2 border-b border-surface-200 dark:border-surface-700 font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider flex items-center gap-2">
                        <i class="pi pi-align-left text-primary"></i> Redacción y Simulación de Fechas
                    </div>
                    <div class="p-2.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 space-y-1.5">
                        <label class="block font-bold text-amber-800 dark:text-amber-200 uppercase text-[11px]">Simular duración del evento (Vista Previa)</label>
                        <div class="flex gap-2">
                            <Button
                                label="1 Día (1 fecha)"
                                size="small"
                                :severity="simularRangoFactura === 'un_dia' ? 'primary' : 'secondary'"
                                :outlined="simularRangoFactura !== 'un_dia'"
                                class="flex-1 text-xs"
                                @click="simularRangoFactura = 'un_dia'"
                            />
                            <Button
                                label="2+ Días (Varias fechas)"
                                size="small"
                                :severity="simularRangoFactura === 'varios_dias' ? 'primary' : 'secondary'"
                                :outlined="simularRangoFactura !== 'varios_dias'"
                                class="flex-1 text-xs"
                                @click="simularRangoFactura = 'varios_dias'"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-surface-600 dark:text-surface-300 uppercase mb-1">Párrafo Introductorio (Depósitos)</label>
                        <Textarea v-model="form.estatico.parrafo_intro" rows="4" fluid autoResize class="text-xs" />
                    </div>
                    <div>
                        <label class="block font-bold text-surface-600 dark:text-surface-300 uppercase mb-1">Texto Previo a Tabla Factura</label>
                        <InputText v-model="form.estatico.parrafo_factura" fluid class="text-xs" />
                    </div>
                    <div>
                        <label class="block font-bold text-surface-600 dark:text-surface-300 uppercase mb-1">Fórmula de Cierre</label>
                        <InputText v-model="form.estatico.formula_cierre" fluid class="text-xs" />
                    </div>
                </div>

            </div>

            <!-- ======================================================================= -->
            <!-- PANEL DERECHO (~75% - LG: 8 Cols / XL: 9 Cols): MESA DE TRABAJO LIENZO  -->
            <!-- ======================================================================= -->
            <div class="lg:col-span-8 xl:col-span-9 max-h-[84vh] overflow-y-auto p-2 sm:p-4 rounded-2xl bg-surface-100/80 dark:bg-surface-950/80 border border-surface-200 dark:border-surface-800 shadow-inner flex flex-col">
                <DocumentoHojaCanvas
                    ref="canvasStudioRef"
                    :pdf-url="pdfBlobUrl"
                    :loading="cargandoPdf"
                    :naturaleza-juridica="simularNaturaleza"
                    :tipo-documento="tipoDocumentoSlug"
                    :imprimiendo="imprimiendoPdfMuestra"
                    :datos="datosCanvasSimulados"
                    @actualizar="() => actualizarVistaPreviaPdf(true)"
                    @descargar-pdf="descargarPdfMuestra"
                    @imprimir-pdf="imprimirPdfMuestra"
                />
            </div>

        </div>

        <!-- Modal de Crear Nueva Plantilla Oficial Estructurada -->
        <Dialog v-model:visible="modalCrearVisible" modal header="Crear Nueva Plantilla Oficial" :style="{ width: '46rem', maxWidth: '96vw' }">
            <div class="space-y-4 pt-1 text-xs">
                <div>
                    <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase mb-1.5">
                        1. Seleccione el Tipo de Documento Estructurado <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-[38vh] overflow-y-auto pr-1">
                        <div
                            v-for="tipo in catalogoTiposDocumento"
                            :key="tipo.id"
                            @click="seleccionarTipoEstructura(tipo)"
                            :class="[
                                'p-2.5 rounded-xl border transition-all cursor-pointer flex items-start gap-2.5',
                                nuevaPlantillaForm.tipo_estructura === tipo.id
                                    ? 'border-primary bg-primary-50/60 dark:bg-primary-950/40 ring-1 ring-primary shadow-2xs'
                                    : 'border-surface-200 dark:border-surface-700 bg-surface-0 dark:bg-surface-800/80 hover:border-surface-400'
                            ]"
                        >
                            <div :class="['w-8 h-8 rounded-lg flex items-center justify-center shrink-0 text-white font-bold shadow-2xs text-sm', tipo.bgClass]">
                                <i :class="tipo.icon"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-xs text-surface-900 dark:text-surface-0 flex items-center justify-between">
                                    <span>{{ tipo.nombre }}</span>
                                    <span class="text-xs px-1.5 py-0.5 rounded bg-surface-100 dark:bg-surface-700 text-surface-700 dark:text-surface-200 font-bold tracking-wider">{{ tipo.sigla }}</span>
                                </div>
                                <p class="text-xs text-muted-color m-0 mt-0.5 leading-snug line-clamp-2">{{ tipo.descripcion }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-t border-surface-200 dark:border-surface-700 space-y-3">
                    <label class="block font-bold text-surface-700 dark:text-surface-300 uppercase">
                        2. Identificación de la Nueva Plantilla
                    </label>
                    <div>
                        <label class="block text-xs font-semibold text-muted-color mb-0.5">Título Oficial de la Plantilla <span class="text-red-500">*</span></label>
                        <InputText v-model.trim="nuevaPlantillaForm.titulo" fluid placeholder="Ej: Informe de Inspección Técnica de Pabellones" @input="onTituloInput" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-muted-color mb-0.5">Código Único (Identificador) <span class="text-red-500">*</span></label>
                            <InputText v-model.trim="nuevaPlantillaForm.codigo" fluid placeholder="EJ: INFORME_INSPECCION_PABELLONES" class="uppercase font-bold text-xs tracking-wide" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted-color mb-0.5">Prefijo CITE Oficial</label>
                            <InputText v-model.trim="nuevaPlantillaForm.prefijo_cite" fluid placeholder="MEFP/UCPP/ UCFCM/INF N°" class="text-xs font-bold tracking-wide" />
                        </div>
                    </div>
                </div>
            </div>
            <template #footer>
                <div class="flex items-center justify-end gap-2 pt-3">
                    <Button label="Cancelar" text severity="secondary" size="small" @click="modalCrearVisible = false" />
                    <Button label="Crear y Configurar" icon="pi pi-check" size="small" severity="primary" :loading="creandoPlantilla" @click="confirmarCrearPlantilla" />
                </div>
            </template>
        </Dialog>
    </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import plantillaDocumentoServices from '@/services/plantillaDocumento.services';
import DocumentoHojaCanvas from '@/components/cotizacion/DocumentoHojaCanvas.vue';
import { imprimirPdfBlob } from '@/utils/pdfPrinter';
import { sanitizarPayload, normalizarCodigoCite } from '@/utils/formSanitizer';

const toast = useToast();

const plantillas = ref([]);
const plantillaActiva = ref(null);
const plantillaSeleccionadaId = ref(null);
const cargando = ref(false);
const guardando = ref(false);

const LOGO_OFICIAL_DEFAULT = '/image/plantilla/logo-ucpp-oficial.png';
const FONDO_AGUA_DEFAULT = '/image/plantilla/fondo-agua.png';

const subiendoLogo = ref(false);
const subiendoFondo = ref(false);

const tabActiva = ref('parrafos'); // 'membrete' | 'parrafos' | 'legales' | 'cuentas' | 'pie'

const listaNaturalezas = [
    'Persona Natural',
    'Persona natural o jurídica dedicada al comercio',
    'Representación diplomática',
    'Fundación y/o asociación',
    'Sociedad Civil',
    'Otros solicitantes'
];

const simularNaturaleza = ref('Persona natural o jurídica dedicada al comercio');
const naturalezaSeleccionadaEditor = ref('Persona natural o jurídica dedicada al comercio');
const nuevoRequisitoTexto = ref('');

const ROMANOS = ['i.', 'ii.', 'iii.', 'iv.', 'v.', 'vi.', 'vii.', 'viii.'];
const getRomano = (idx) => ROMANOS[idx] || `${idx + 1}.`;

const modalCrearVisible = ref(false);
const creandoPlantilla = ref(false);

const catalogoTiposDocumento = [
    {
        id: 'nota_externa',
        nombre: 'Nota Externa',
        sigla: 'NE',
        prefijoDefecto: 'MEFP/UCPP/ UCFCM/NE N°',
        codigoPrefijo: 'NOTA_EXTERNA_',
        icon: 'pi pi-send',
        bgClass: 'bg-emerald-600',
        descripcion: 'Cartas y notas formales a solicitantes o instituciones externas.'
    },
    {
        id: 'nota_interna',
        nombre: 'Nota Interna',
        sigla: 'NI',
        prefijoDefecto: 'MEFP/UCPP/ UCFCM/NI N°',
        codigoPrefijo: 'NOTA_INTERNA_',
        icon: 'pi pi-sync',
        bgClass: 'bg-blue-600',
        descripcion: 'Comunicaciones oficiales entre jefaturas y unidades de la UCPP (A / DE / VÍA).'
    },
    {
        id: 'informe_tecnico',
        nombre: 'Informe Técnico',
        sigla: 'INF',
        prefijoDefecto: 'MEFP/UCPP/ UCFCM/INF N°',
        codigoPrefijo: 'INFORME_TECNICO_',
        icon: 'pi pi-chart-bar',
        bgClass: 'bg-amber-600',
        descripcion: 'Estructura canónica: I. Antecedentes, II. Análisis, III. Conclusiones y IV. Recomendaciones.'
    },
    {
        id: 'memorandum',
        nombre: 'Memorándum',
        sigla: 'MEM',
        prefijoDefecto: 'MEFP/UCPP/ UCFCM/MEM N°',
        codigoPrefijo: 'MEMORANDUM_',
        icon: 'pi pi-bookmark',
        bgClass: 'bg-purple-600',
        descripcion: 'Instrucciones ejecutivas, comisiones de trabajo o designaciones internas.'
    },
    {
        id: 'arrendamiento',
        nombre: 'Cotización Arrendamiento',
        sigla: 'COT-ARR',
        prefijoDefecto: 'MEFP/UCPP/ UCFCM/NE N°',
        codigoPrefijo: 'RESPUESTA_ARRENDAMIENTO_',
        icon: 'pi pi-building',
        bgClass: 'bg-teal-600',
        descripcion: 'Clon comercial de cotización con cuentas de Banco Unión y requisitos legales.'
    },
    {
        id: 'servicios',
        nombre: 'Cotización Servicios',
        sigla: 'COT-SRV',
        prefijoDefecto: 'MEFP/UCPP/ UCFCM/NE N°',
        codigoPrefijo: 'RESPUESTA_SERVICIOS_',
        icon: 'pi pi-cog',
        bgClass: 'bg-indigo-600',
        descripcion: 'Clon comercial para cotización de servicios adicionales (100% anticipo).'
    },
    {
        id: 'en_blanco',
        nombre: 'Documento Libre',
        sigla: 'GEN',
        prefijoDefecto: 'MEFP/UCPP/ UCFCM/DOC N°',
        codigoPrefijo: 'DOC_',
        icon: 'pi pi-file',
        bgClass: 'bg-slate-600',
        descripcion: 'Plantilla libre en blanco sin secciones preestablecidas para redacción abierta.'
    }
];

const nuevaPlantillaForm = reactive({
    titulo: '',
    codigo: '',
    prefijo_cite: 'MEFP/UCPP/ UCFCM/NE N°',
    tipo_estructura: 'nota_externa'
});

function seleccionarTipoEstructura(tipo) {
    nuevaPlantillaForm.tipo_estructura = tipo.id;
    nuevaPlantillaForm.prefijo_cite = tipo.prefijoDefecto;
    onTituloInput();
}

function onTituloInput() {
    if (nuevaPlantillaForm.titulo) {
        const slug = nuevaPlantillaForm.titulo
            .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
            .toUpperCase()
            .replace(/[^A-Z0-9]/g, '_')
            .replace(/_+/g, '_')
            .replace(/^_|_$/g, '');
        const currentTipo = catalogoTiposDocumento.find(t => t.id === nuevaPlantillaForm.tipo_estructura);
        const prefix = currentTipo ? currentTipo.codigoPrefijo : '';
        nuevaPlantillaForm.codigo = prefix + slug;
    }
}

const form = reactive({
    id: null,
    codigo: '',
    titulo: '',
    prefijo_cite: '',
    activo: true,
    parametros: {},
    estatico: {}
});

const esLogoPersonalizado = computed(() => {
    const url = form.estatico?.logo_url;
    return Boolean(url && url !== LOGO_OFICIAL_DEFAULT);
});

const esFondoPersonalizado = computed(() => {
    const url = form.estatico?.fondo_agua_url;
    return Boolean(url && url !== FONDO_AGUA_DEFAULT);
});

function restablecerLogoOficial() {
    if (!form.estatico) form.estatico = {};
    form.estatico.logo_url = LOGO_OFICIAL_DEFAULT;
    toast.add({
        severity: 'info',
        summary: 'Logotipo Restablecido',
        detail: 'Se restableció el logotipo oficial institucional UCPP.',
        life: 2500
    });
}

function restablecerFondoOficial() {
    if (!form.estatico) form.estatico = {};
    form.estatico.fondo_agua_url = FONDO_AGUA_DEFAULT;
    toast.add({
        severity: 'info',
        summary: 'Marca de Agua Restablecida',
        detail: 'Se restableció el Escudo Oficial del Estado Plurinacional.',
        life: 2500
    });
}

const esServiciosAdicionales = computed(() => {
    return (form.codigo || '').toUpperCase().includes('SERVICIOS');
});

const esArrendamiento = computed(() => {
    return (form.codigo || '').toUpperCase().includes('ARRENDAMIENTO');
});

const esGenerico = computed(() => {
    return !esArrendamiento.value && !esServiciosAdicionales.value;
});

const tipoEstructuraActiva = computed(() => {
    if (form.estatico?.tipo_estructura) return form.estatico.tipo_estructura;
    if (esServiciosAdicionales.value || esArrendamiento.value) return 'nota_externa';
    const cod = (form.codigo || '').toUpperCase();
    if (cod.includes('INFORME') || cod.includes('INF')) return 'informe_tecnico';
    if (cod.includes('INTERNA') || cod.includes('NI')) return 'nota_interna';
    if (cod.includes('MEMO')) return 'memorandum';
    return 'en_blanco';
});

const esFormularioVerificacion = computed(() => tipoEstructuraActiva.value === 'formulario_verificacion');
const esEmisionFactura = computed(() => tipoEstructuraActiva.value === 'emision_factura');
const simularRangoFactura = ref('un_dia');
const esInforme = computed(() => tipoEstructuraActiva.value === 'informe_tecnico');
const esNotaInterna = computed(() => tipoEstructuraActiva.value === 'nota_interna');
const esMemorandum = computed(() => tipoEstructuraActiva.value === 'memorandum');
const esEstructuraTabular = computed(() => esInforme.value || esNotaInterna.value || esMemorandum.value);

const tabsEditor = computed(() => {
    if (esEmisionFactura.value) {
        return [
            { id: 'membrete', label: '1. Membrete / CITE', icon: 'pi pi-id-card' },
            { id: 'factura_cabecera', label: '2. A / VÍA / DE / REF', icon: 'pi pi-users' },
            { id: 'factura_cuerpo', label: '3. Cuerpo y Fechas', icon: 'pi pi-align-left' },
            { id: 'pie', label: '4. H.R. y Moscas', icon: 'pi pi-envelope' },
        ];
    }
    if (esFormularioVerificacion.value) {
        return [
            { id: 'membrete', label: '1. Membrete', icon: 'pi pi-id-card' },
            { id: 'verif_encabezado', label: '2. Encabezado', icon: 'pi pi-align-left' },
            { id: 'verif_criterios', label: '3. Criterios', icon: 'pi pi-check-circle' },
            { id: 'verif_resultado_nota', label: '4. Resultado y Nota', icon: 'pi pi-shield' },
        ];
    }
    if (esInforme.value) {
        return [
            { id: 'membrete', label: '1. CITE', icon: 'pi pi-id-card' },
            { id: 'encabezado', label: '2. A / DE / VÍA', icon: 'pi pi-users' },
            { id: 'informe_secciones', label: '3. Secciones I a IV', icon: 'pi pi-chart-bar' },
            { id: 'parrafos', label: '4. Anexos', icon: 'pi pi-align-left' },
            { id: 'pie', label: '5. Firmas', icon: 'pi pi-envelope' },
        ];
    }
    if (esNotaInterna.value) {
        return [
            { id: 'membrete', label: '1. CITE', icon: 'pi pi-id-card' },
            { id: 'encabezado', label: '2. A / DE / VÍA', icon: 'pi pi-users' },
            { id: 'parrafos', label: '3. Cuerpo', icon: 'pi pi-align-left' },
            { id: 'pie', label: '4. Firmas', icon: 'pi pi-envelope' },
        ];
    }
    if (esMemorandum.value) {
        return [
            { id: 'membrete', label: '1. CITE', icon: 'pi pi-id-card' },
            { id: 'encabezado', label: '2. A / DE', icon: 'pi pi-users' },
            { id: 'parrafos', label: '3. Instrucción', icon: 'pi pi-align-left' },
            { id: 'pie', label: '4. Firma', icon: 'pi pi-envelope' },
        ];
    }
    if (esArrendamiento.value || esServiciosAdicionales.value) {
        return [
            { id: 'membrete', label: '1. CITE', icon: 'pi pi-id-card' },
            { id: 'parrafos', label: '2. Párrafos', icon: 'pi pi-align-left' },
            { id: 'legales', label: '3. Requisitos', icon: 'pi pi-briefcase' },
            { id: 'cuentas', label: '4. Cuentas', icon: 'pi pi-wallet' },
            { id: 'pie', label: '5. Firmas', icon: 'pi pi-envelope' },
        ];
    }
    return [
        { id: 'membrete', label: '1. CITE', icon: 'pi pi-id-card' },
        { id: 'parrafos', label: '2. Contenido', icon: 'pi pi-align-left' },
        { id: 'pie', label: '3. Firmas', icon: 'pi pi-envelope' },
    ];
});

watch(tabsEditor, (newTabs) => {
    if (!newTabs.some(t => t.id === tabActiva.value)) {
        tabActiva.value = newTabs[0]?.id || 'membrete';
    }
});

const tipoDocumentoSlug = computed(() => {
    if (esServiciosAdicionales.value) return 'respuesta-servicios-adicionales';
    if (esArrendamiento.value) return 'respuesta-arrendamiento';
    return 'documento-generico';
});

const requisitosLegalesMap = computed(() => {
    return form.estatico?.requisitos_legales_por_naturaleza || {};
});

const requisitosActualesEditor = computed(() => {
    const map = form.estatico?.requisitos_legales_por_naturaleza;
    if (!map) return null;
    return map[naturalezaSeleccionadaEditor.value] || null;
});

const requisitosFiltradosSimulados = computed(() => {
    const map = form.estatico?.requisitos_legales_por_naturaleza;
    if (!map) return null;
    return map[simularNaturaleza.value] || null;
});

// Canvas reactivity binding in real-time
function agregarCriterioVerificacion() {
    if (!form.estatico) form.estatico = {};
    if (!Array.isArray(form.estatico.criterios_verificacion)) {
        form.estatico.criterios_verificacion = [];
    }
    form.estatico.criterios_verificacion.push('Nuevo criterio de verificación...');
}

function eliminarCriterioVerificacion(idx) {
    if (Array.isArray(form.estatico?.criterios_verificacion)) {
        form.estatico.criterios_verificacion.splice(idx, 1);
    }
}

const datosCanvasSimulados = computed(() => ({
    ...form.parametros,
    ...form.estatico,
    cite: '001',
    prefijo_cite: form.prefijo_cite || 'MEFP/UCPP/ UCFCM/NE N°',
    anio: new Date().getFullYear(),
    fecha: new Date(),
    del: null,
    tipo_estructura: tipoEstructuraActiva.value,
    plazo: form.parametros?.plazo_anticipo || (esGenerico.value ? '' : 'tres (3) días hábiles'),
    destinatario_nombre: form.estatico?.destinatario_nombre || (esGenerico.value ? 'DESTINATARIO' : 'ING. CARLOS MENDOZA FLORES'),
    destinatario_cargo_institucion: form.estatico?.destinatario_cargo_institucion || (esGenerico.value ? 'CARGO / INSTITUCIÓN' : 'REPRESENTANTE LEGAL - GRUPO EMPRESARIAL S.R.L.'),
    remitente_nombre: form.estatico?.remitente_nombre || (esEstructuraTabular.value ? 'LIC. MARCO ANTONIO PÉREZ' : ''),
    remitente_cargo: form.estatico?.remitente_cargo || (esEstructuraTabular.value ? 'RESPONSABLE TÉCNICO' : ''),
    via_nombre: form.estatico?.via_nombre || '',
    via_cargo: form.estatico?.via_cargo || '',
    seccion_antecedentes: form.estatico?.seccion_antecedentes || '',
    seccion_analisis: form.estatico?.seccion_analisis || '',
    seccion_conclusiones: form.estatico?.seccion_conclusiones || '',
    seccion_recomendaciones: form.estatico?.seccion_recomendaciones || '',
    evento_nombre: esGenerico.value ? '' : 'FERIA INTERNACIONAL DE TECNOLOGÍA E INNOVACIÓN 2026',
    fechas_evento_texto: esGenerico.value ? '' : 'del 15 al 18 de octubre del 2026',
    fecha_montaje_texto: esGenerico.value ? '' : '14 de octubre de 2026',
    fecha_desmontaje_texto: esGenerico.value ? '' : '19 de octubre de 2026',
    espacios_texto: esServiciosAdicionales.value ? 'Depósito 4 y Sala de Prensa' : (esArrendamiento.value ? 'Auditorio Illimani y Sala VIP' : ''),
    telefono: form.parametros?.telefono || '',
    correo_electronico: form.parametros?.correo_electronico || '',
    hoja_ruta: form.parametros?.hoja_ruta || (esGenerico.value ? '' : '2026-04812-R'),
    moscas: form.parametros?.moscas || '',
    formula_cierre: form.estatico?.formula_cierre || (esEstructuraTabular.value ? 'Es cuanto informo para fines consiguientes.' : 'Atentamente,'),
    requisitos_filtrados: requisitosFiltradosSimulados.value,
    requisitos_legales_por_naturaleza: form.estatico?.requisitos_legales_por_naturaleza || {},
    naturaleza_simulada: simularNaturaleza.value,
    esServiciosAdicionales: esServiciosAdicionales.value,
    esArrendamiento: esArrendamiento.value,
    esGenerico: esGenerico.value,
    resaltar_variables: true,
    titulo: form.titulo || 'Documento_Oficial',
    ...(esEmisionFactura.value ? {
        cite: form.parametros?.cite || '0683',
        prefijo_cite: form.prefijo_cite || 'MEFP/UCPP/UCFCM/NI Nº',
        destinatario_nombre: form.parametros?.destinatario_nombre || 'Humberto Nina Apaza',
        destinatario_cargo_institucion: form.parametros?.destinatario_cargo_institucion || 'JEFE DE LA UNIDAD ADMINISTRATIVA FINANCIERA',
        via_personas: form.parametros?.via_personas || [],
        remitente_nombre: 'Heidy Alicia Burgoa Beltrán',
        remitente_cargo: form.parametros?.remitente_cargo || 'PROFESIONAL EN COMERCIALIZACIÓN Y VENTAS',
        evento_nombre: 'ASAMBLEA DE CIRCUITO DE LOS TESTIGOS DE JEHOVÁ AYMARA (AP-1)',
        espacios_texto: 'Teatro Auditorio Illimani',
        fechas_evento_texto: simularRangoFactura.value === 'varios_dias' ? 'del 27 al 28 de diciembre del 2026' : '27 de diciembre del 2026',
        monto_cotizado_texto: '7.500',
        contacto_entrega_nombre: 'Sr. Manuel Salas',
        contacto_entrega_telefono: 'xxx',
        hoja_ruta: form.parametros?.hoja_ruta || '2026-45040-R',
        moscas: form.parametros?.moscas || 'HNA/RMRR/JLJC/HABB',
        adjuntos: form.parametros?.adjuntos || 'Adj. Boucher de Deposito Bancario',
        copia: form.parametros?.copia || 'CC: Arch',
    } : {}),
    ...(esFormularioVerificacion.value ? {
        fecha_solicitud_texto: '30/11/2026',
        denominacion_evento: 'FERIA INTERNACIONAL DE TECNOLOGÍA E INNOVACIÓN 2026',
        fechas_solicitadas: 'Del 15/10/2026 al 18/10/2026',
        ambientes_solicitados: 'Auditorio Illimani, Sala VIP',
        representante: 'ING. CARLOS MENDOZA FLORES',
        nit_ci: '1020323023 / 4928190 LP',
        telefono_contacto: '+591 77240445',
        tipo_evento: 'Feria y Exposición',
        criterios_respuestas: (form.estatico?.criterios_verificacion || []).map((c, idx) => ({
            numero: idx + 1,
            criterio: typeof c === 'string' ? c : (c?.criterio || ''),
            respuesta: idx === 0 || idx === 3 ? 'si' : 'no'
        })),
        resultado: 'HABILITADO',
        justificacion: 'Observación / justificación ingresada desde el formulario al verificar la cotización.'
    } : {}),
}));

watch(esLogoPersonalizado, (val) => {
    if (!val) {
        form.estatico.logo_url = '/image/plantilla/logo-ucpp-oficial.png';
    }
});

const pdfBlobUrl = ref(null);
const cargandoPdf = ref(false);

// La previsualización es 100% reactiva en el cliente con Vue 3. Cero llamadas HTTP al backend mientras se teclea.

onUnmounted(() => {
    if (pdfBlobUrl.value) URL.revokeObjectURL(pdfBlobUrl.value);
});

onMounted(() => {
    cargarPlantillas();
});

async function cargarPlantillas() {
    cargando.value = true;
    try {
        const res = await plantillaDocumentoServices.listar();
        plantillas.value = res.data || [];
        if (plantillas.value.length > 0) {
            seleccionarPlantilla(plantillas.value[0]);
        }
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudieron cargar las plantillas de documentos.',
            life: 4000
        });
    } finally {
        cargando.value = false;
    }
}

function onPlantillaDropdownChange(event) {
    const found = plantillas.value.find(p => p.id === event.value);
    if (found) {
        seleccionarPlantilla(found);
    }
}

function seleccionarPlantilla(p) {
    plantillaActiva.value = p;
    plantillaSeleccionadaId.value = p.id;
    form.id = p.id;
    form.codigo = p.codigo;
    form.titulo = p.titulo;
    form.prefijo_cite = p.prefijo_cite;
    form.activo = p.activo;
    form.parametros = JSON.parse(JSON.stringify(p.parametros_default || {}));
    form.estatico = JSON.parse(JSON.stringify(p.contenido_estatico || {}));

    if (!form.estatico.parrafos_adicionales) {
        form.estatico.parrafos_adicionales = [];
    }
    if (!form.estatico.logo_url) {
        form.estatico.logo_url = LOGO_OFICIAL_DEFAULT;
    }
    if (form.estatico.mostrar_fondo_agua === undefined) {
        form.estatico.mostrar_fondo_agua = true;
    }
    if (!form.estatico.fondo_agua_url) {
        form.estatico.fondo_agua_url = FONDO_AGUA_DEFAULT;
    }
    if (form.estatico.fondo_agua_opacidad === undefined) {
        form.estatico.fondo_agua_opacidad = 25;
    }
}

async function onSubirImagen(e, tipo) {
    const file = e.target.files?.[0];
    if (!file) return;
    if (file.size > 4 * 1024 * 1024) {
        toast.add({
            severity: 'warn',
            summary: 'Archivo demasiado grande',
            detail: 'La imagen no debe superar los 4MB.',
            life: 4000
        });
        return;
    }

    if (tipo === 'logo') subiendoLogo.value = true;
    else subiendoFondo.value = true;

    try {
        const res = await plantillaDocumentoServices.subirImagen(file, tipo);
        const urlSubida = res.data?.url;
        if (urlSubida) {
            if (tipo === 'logo') {
                form.estatico.logo_url = urlSubida;
            } else {
                form.estatico.fondo_agua_url = urlSubida;
            }
            toast.add({
                severity: 'success',
                summary: 'Imagen Subida con Éxito',
                detail: 'El archivo se actualizó y previsualiza en el documento.',
                life: 3000
            });
        }
    } catch (err) {
        console.error('Error al subir imagen:', err);
        const msg = err.response?.data?.message || 'No se pudo subir la imagen al servidor.';
        toast.add({ severity: 'error', summary: 'Error al subir', detail: msg, life: 4000 });
    } finally {
        if (tipo === 'logo') subiendoLogo.value = false;
        else subiendoFondo.value = false;
        e.target.value = '';
    }
}

function recargarPlantillaActual() {
    if (plantillaActiva.value) {
        seleccionarPlantilla(plantillaActiva.value);
        toast.add({
            severity: 'info',
            summary: 'Cambios Deshechos',
            detail: 'Se restablecieron los valores del documento a la última versión guardada.',
            life: 3000
        });
    }
}

function agregarParrafoAdicional() {
    if (!form.estatico.parrafos_adicionales) {
        form.estatico.parrafos_adicionales = [];
    }
    form.estatico.parrafos_adicionales.push({
        id: 'p_' + Date.now(),
        titulo: '',
        texto: ''
    });
}

function inicializarRequisitosEstandar() {
    const origen = plantillas.value.find(p => p.codigo?.includes('ARRENDAMIENTO'));
    if (origen?.contenido_estatico?.requisitos_legales_por_naturaleza) {
        if (!form.estatico) form.estatico = {};
        form.estatico.requisitos_legales_por_naturaleza = JSON.parse(JSON.stringify(origen.contenido_estatico.requisitos_legales_por_naturaleza));
        toast.add({ severity: 'info', summary: 'Requisitos Inicializados', detail: 'Se cargó la estructura estándar de requisitos legales.', life: 3000 });
    }
}

function eliminarParrafoAdicional(idx) {
    form.estatico.parrafos_adicionales.splice(idx, 1);
}

function agregarRequisito() {
    if (!nuevoRequisitoTexto.value.trim()) return;
    const map = form.estatico?.requisitos_legales_por_naturaleza;
    if (map && map[naturalezaSeleccionadaEditor.value]) {
        if (!map[naturalezaSeleccionadaEditor.value].requisitos) {
            map[naturalezaSeleccionadaEditor.value].requisitos = [];
        }
        map[naturalezaSeleccionadaEditor.value].requisitos.push(nuevoRequisitoTexto.value.trim());
        nuevoRequisitoTexto.value = '';
    }
}

function eliminarRequisito(rIdx) {
    const map = form.estatico?.requisitos_legales_por_naturaleza;
    if (map && map[naturalezaSeleccionadaEditor.value]?.requisitos) {
        map[naturalezaSeleccionadaEditor.value].requisitos.splice(rIdx, 1);
    }
}

async function guardarPlantilla() {
    if (!form.id) return;
    guardando.value = true;
    try {
        const payload = sanitizarPayload({
            titulo: form.titulo,
            prefijo_cite: form.prefijo_cite,
            activo: form.activo,
            parametros_default: form.parametros,
            contenido_estatico: form.estatico,
        });

        const res = await plantillaDocumentoServices.actualizar(form.id, payload);
        const idx = plantillas.value.findIndex(p => p.id === form.id);
        if (idx !== -1 && res.data?.plantilla) {
            plantillas.value[idx] = res.data.plantilla;
            plantillaActiva.value = res.data.plantilla;
        }

        toast.add({
            severity: 'success',
            summary: 'Plantilla Guardada',
            detail: 'Los cambios se guardaron con éxito en la base de datos oficial.',
            life: 4000
        });
    } catch (e) {
        console.error('Error al guardar plantilla', e);
        const msg = e.response?.data?.message || 'No se pudo guardar la plantilla.';
        toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 });
    } finally {
        guardando.value = false;
    }
}

function abrirCrearPlantilla() {
    nuevaPlantillaForm.titulo = '';
    nuevaPlantillaForm.codigo = '';
    nuevaPlantillaForm.prefijo_cite = 'MEFP/UCPP/ UCFCM/NE N°';
    nuevaPlantillaForm.tipo_estructura = 'nota_externa';
    modalCrearVisible.value = true;
}

async function confirmarCrearPlantilla() {
    if (!nuevaPlantillaForm.titulo || !nuevaPlantillaForm.codigo) {
        toast.add({ severity: 'warn', summary: 'Campos requeridos', detail: 'Debe ingresar el título y código de la plantilla.', life: 4000 });
        return;
    }
    creandoPlantilla.value = true;
    try {
        let parametrosDefault = {
            telefono: '',
            correo_electronico: '',
            moscas: '',
            plazo_anticipo: '',
            plazo_saldo: '',
            cuenta_anticipo_banco: '',
            cuenta_anticipo_numero: '',
            cuenta_anticipo_titular: '',
            cuenta_garantia_banco: '',
            cuenta_garantia_numero: '',
            cuenta_garantia_titular: '',
            porcentaje_anticipo: null,
            porcentaje_saldo: null,
            porcentaje_garantia: null
        };

        let contenidoEstatico = {
            tipo_estructura: nuevaPlantillaForm.tipo_estructura,
            logo_url: '/image/plantilla/logo-ucpp-oficial.png',
            fondo_agua_url: '/image/plantilla/fondo-agua.png',
            fondo_agua_opacidad: 25,
            mostrar_fondo_agua: true,
            referencia: nuevaPlantillaForm.titulo,
            saludo: '',
            parrafo_intro: '',
            parrafo_agradecimiento: '',
            normativa_reglamento: '',
            despedida: '',
            cargo_firma: 'DIRECCIÓN GENERAL EJECUTIVA',
            institucion_firma: 'Unidad de Coordinación de Programas y Proyectos - UCPP',
            ministerio_firma: 'Ministerio de Economía y Finanzas Públicas',
            remitente_nombre: '',
            remitente_cargo: '',
            via_nombre: '',
            via_cargo: '',
            destinatario_nombre: '',
            destinatario_cargo_institucion: '',
            seccion_antecedentes: '',
            seccion_analisis: '',
            seccion_conclusiones: '',
            seccion_recomendaciones: '',
            parrafos_adicionales: [],
            requisitos_legales_por_naturaleza: {}
        };

        if (nuevaPlantillaForm.tipo_estructura === 'arrendamiento') {
            parametrosDefault = {
                telefono: '77240445',
                correo_electronico: 'heidy.burgoa@economiayfinanzas.gob.bo',
                moscas: 'RMRR/JLJC/HABB',
                cuenta_anticipo_banco: 'Banco Unión S.A.',
                cuenta_anticipo_numero: '10000041434220',
                cuenta_anticipo_titular: 'MEFP-UCPP-RECURSOS PROPIOS',
                cuenta_garantia_banco: 'Banco Unión S.A.',
                cuenta_garantia_numero: '10000041433686',
                cuenta_garantia_titular: 'MEFP-UCPP-FONDO ROTATIVO',
                porcentaje_anticipo: 20,
                porcentaje_saldo: 80,
                porcentaje_garantia: 20,
                plazo_saldo: 'hasta diez (10) días calendario'
            };
            const origen = plantillas.value.find(p => p.codigo?.includes('ARRENDAMIENTO')) || plantillaActiva.value;
            contenidoEstatico = {
                ...contenidoEstatico,
                saludo: 'De mi consideración:',
                parrafo_agradecimiento: origen?.contenido_estatico?.parrafo_agradecimiento || 'Agradeciendo la consideración del Campo Ferial Chuquiago Marka para la realización de su evento, expresamos nuestra disposición para atender sus consultas y requerimientos, brindando la orientación y coordinación necesarias para la adecuada organización y desarrollo de la actividad.',
                normativa_reglamento: origen?.contenido_estatico?.normativa_reglamento || '',
                despedida: 'Sin otro particular, reitero a usted las seguridades de mi consideración y estima.',
                cargo_firma: 'DIRECCIÓN GENERAL EJECUTIVA',
                institucion_firma: 'Unidad de Coordinación de Programas y Proyectos - UCPP',
                ministerio_firma: 'Ministerio de Economía y Finanzas Públicas',
                requisitos_legales_por_naturaleza: origen?.contenido_estatico?.requisitos_legales_por_naturaleza || {}
            };
        } else if (nuevaPlantillaForm.tipo_estructura === 'servicios') {
            parametrosDefault = {
                telefono: '77240445',
                correo_electronico: 'heidy.burgoa@economiayfinanzas.gob.bo',
                moscas: 'RMRR/JLJC/HABB',
                cuenta_anticipo_banco: 'Banco Unión S.A.',
                cuenta_anticipo_numero: '10000041434220',
                cuenta_anticipo_titular: 'MEFP-UCPP-RECURSOS PROPIOS',
                cuenta_garantia_banco: 'Banco Unión S.A.',
                cuenta_garantia_numero: '10000041433686',
                cuenta_garantia_titular: 'MEFP-UCPP-FONDO ROTATIVO',
                porcentaje_anticipo: 100,
                porcentaje_saldo: 0,
                porcentaje_garantia: 10
            };
            const origen = plantillas.value.find(p => p.codigo?.includes('SERVICIOS')) || plantillaActiva.value;
            contenidoEstatico = {
                ...contenidoEstatico,
                saludo: 'De mi consideración:',
                parrafo_intro: origen?.contenido_estatico?.parrafo_intro || 'A tiempo de saludarlo con la mayor atención, habiéndose recibido su nota de solicitud de cotización de servicios adicionales para el alquiler de las instalaciones, adjunto a la presente se remite la cotización correspondiente.',
                normativa_reglamento: origen?.contenido_estatico?.normativa_reglamento || '',
                despedida: 'Sin otro particular, reitero a usted las seguridades de mi consideración y estima.',
                cargo_firma: 'DIRECCIÓN GENERAL EJECUTIVA',
                institucion_firma: 'Unidad de Coordinación de Programas y Proyectos - UCPP',
                ministerio_firma: 'Ministerio de Economía y Finanzas Públicas',
                requisitos_legales_por_naturaleza: origen?.contenido_estatico?.requisitos_legales_por_naturaleza || {}
            };
        } else if (nuevaPlantillaForm.tipo_estructura === 'nota_externa') {
            contenidoEstatico = {
                ...contenidoEstatico,
                saludo: 'De mi consideración:',
                despedida: 'Sin otro particular, reitero a usted las seguridades de mi consideración y estima.'
            };
        } else if (nuevaPlantillaForm.tipo_estructura === 'informe_tecnico') {
            contenidoEstatico = {
                ...contenidoEstatico,
                cargo_firma: 'RESPONSABLE TÉCNICO',
                institucion_firma: 'Unidad de Coordinación de Programas y Proyectos - UCPP',
                ministerio_firma: 'Ministerio de Economía y Finanzas Públicas'
            };
        } else if (nuevaPlantillaForm.tipo_estructura === 'nota_interna') {
            contenidoEstatico = {
                ...contenidoEstatico,
                cargo_firma: 'JEFE DE UNIDAD',
                institucion_firma: 'Unidad de Coordinación de Programas y Proyectos - UCPP',
                ministerio_firma: 'Ministerio de Economía y Finanzas Públicas'
            };
        } else if (nuevaPlantillaForm.tipo_estructura === 'memorandum') {
            contenidoEstatico = {
                ...contenidoEstatico,
                cargo_firma: 'DIRECTOR GENERAL EJECUTIVO',
                institucion_firma: 'Unidad de Coordinación de Programas y Proyectos - UCPP',
                ministerio_firma: 'Ministerio de Economía y Finanzas Públicas'
            };
        }

        const payload = sanitizarPayload({
            titulo: nuevaPlantillaForm.titulo,
            codigo: nuevaPlantillaForm.codigo.toUpperCase().trim(),
            prefijo_cite: nuevaPlantillaForm.prefijo_cite,
            activo: true,
            parametros_default: parametrosDefault,
            contenido_estatico: contenidoEstatico
        });

        const res = await plantillaDocumentoServices.guardar(payload);
        modalCrearVisible.value = false;
        await cargarPlantillas();
        if (res.data?.plantilla) {
            seleccionarPlantilla(res.data.plantilla);
        }
        toast.add({ severity: 'success', summary: 'Plantilla Creada', detail: 'La nueva plantilla oficial fue registrada con éxito.', life: 4000 });
    } catch (e) {
        console.error('Error al crear plantilla', e);
        const msg = e.response?.data?.message || 'No se pudo crear la plantilla.';
        toast.add({ severity: 'error', summary: 'Error', detail: msg, life: 5000 });
    } finally {
        creandoPlantilla.value = false;
    }
}

const canvasStudioRef = ref(null);
const descargandoPdfMuestra = ref(false);

const descargarPdfMuestra = () => {
    if (canvasStudioRef.value?.descargarPdf) {
        canvasStudioRef.value.descargarPdf();
    } else if (canvasStudioRef.value?.imprimirDocumento) {
        canvasStudioRef.value.imprimirDocumento();
    } else {
        window.print();
    }
};

const imprimiendoPdfMuestra = ref(false);

const imprimirPdfMuestra = () => {
    if (canvasStudioRef.value?.imprimirDocumento) {
        canvasStudioRef.value.imprimirDocumento();
    } else {
        window.print();
    }
};
</script>
