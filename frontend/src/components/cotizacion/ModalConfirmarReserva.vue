<template>
    <Dialog
        :visible="visible"
        @update:visible="$emit('update:visible', $event)"
        modal
        :showHeader="false"
        :dismissableMask="false"
        class="!p-0 !border-0 !rounded-2xl !overflow-hidden shadow-2xl max-w-[1024px]"
        :style="{ width: '95vw', maxHeight: '90vh' }"
        :contentStyle="{ padding: '0', display: 'flex', flexDirection: 'column', height: '100%', maxHeight: '90vh', overflow: 'hidden' }"
    >
        <template #default>
            <div class="flex flex-col h-full max-h-[90vh] bg-surface-0 dark:bg-surface-950 overflow-hidden">
        <!-- HEADER EJECUTIVO COMPACTO -->
        <div class="shrink-0 bg-surface-900 dark:bg-surface-950 text-white px-6 py-4 border-b border-surface-800 relative">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-400 flex items-center justify-center shrink-0">
                        <i class="pi pi-verified text-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h3 class="text-sm sm:text-base font-extrabold tracking-wide uppercase m-0 text-white">
                                Confirmación de Reserva · Registro de Anticipo
                            </h3>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                {{ cotizacion?.codigo || 'COT' }}
                            </span>
                        </div>
                        <p class="text-xs text-surface-300 m-0 mt-0.5 truncate">
                            {{ nombreClienteResumen }} · {{ cotizacion?.evento?.descripcion || 'Evento' }} · Total: <strong class="text-white">Bs {{ formatCurrency(subtotalReserva) }}</strong>
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="$emit('update:visible', false)"
                    class="w-8 h-8 rounded-lg bg-white/5 hover:bg-white/15 text-surface-300 hover:text-white flex items-center justify-center transition-colors cursor-pointer border-0 shrink-0"
                    title="Cerrar"
                >
                    <i class="pi pi-times text-sm"></i>
                </button>
            </div>

            <!-- RESUMEN DE MONTOS Y LÍMITES -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mt-3.5 text-xs">
                <div class="bg-white/5 border border-white/10 rounded-xl px-3 py-2">
                    <span class="block text-[10px] text-surface-400 uppercase font-semibold">Anticipo Mín. (20%)</span>
                    <span class="text-sm font-black text-emerald-400">Bs {{ formatCurrency(anticipoReserva) }}</span>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl px-3 py-2">
                    <span class="block text-[10px] text-surface-400 uppercase font-semibold">Saldo ({{ porcentajeSaldoReserva }}%)</span>
                    <span class="text-sm font-black text-white">Bs {{ formatCurrency(saldoReserva) }}</span>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl px-3 py-2">
                    <span class="block text-[10px] text-surface-400 uppercase font-semibold">Garantía (20%)</span>
                    <span class="text-sm font-black text-sky-300">Bs {{ formatCurrency(garantiaReserva) }}</span>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl px-3 py-2">
                    <span class="block text-[10px] text-surface-400 uppercase font-semibold">Límite Saldo / Garantía</span>
                    <span class="text-xs font-bold text-amber-300 flex items-center gap-1 mt-0.5">
                        <i class="pi pi-calendar-clock text-[11px]"></i>
                        {{ formatDateShort(fechaLimitePago) }}
                    </span>
                </div>
            </div>

            <!-- STEPPER DE NAVEGACIÓN (4 PASOS LIMPIOS) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 mt-4">
                <button
                    v-for="paso in pasosConfig"
                    :key="paso.num"
                    type="button"
                    @click="pasoActual = paso.num"
                    :class="[
                        'flex items-center gap-2.5 px-3 py-2 rounded-xl border text-left transition-all cursor-pointer',
                        pasoActual === paso.num
                            ? 'bg-emerald-500/20 border-emerald-400 text-white shadow-sm'
                            : 'bg-white/5 border-white/10 text-surface-300 hover:bg-white/10'
                    ]"
                >
                    <div
                        :class="[
                            'w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold shrink-0',
                            paso.completo
                                ? 'bg-emerald-500 text-white'
                                : (pasoActual === paso.num ? 'bg-white text-surface-900' : 'bg-white/10 text-surface-300')
                        ]"
                    >
                        <i v-if="paso.completo" class="pi pi-check text-[10px]"></i>
                        <span v-else>{{ paso.num }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold truncate">{{ paso.titulo }}</div>
                        <div class="text-[10px] truncate" :class="paso.opcional ? 'text-amber-300' : 'text-surface-400'">
                            {{ paso.subtitulo }}
                        </div>
                    </div>
                </button>
            </div>
        </div>

        <!-- CUERPO DEL PASO ACTIVO (SIN SCROLL INFINITO) -->
        <div class="flex-1 overflow-y-auto p-5 sm:p-6 bg-surface-50 dark:bg-surface-900 space-y-5">
            <!-- PASO 1: RESPALDO DE ACEPTACIÓN + ANTICIPO (OBLIGATORIO) -->
            <div v-if="pasoActual === 1" class="space-y-5">
                <!-- Bloque 1A: Respaldo de Aceptación -->
                <div class="border border-surface-200 dark:border-surface-800 rounded-xl p-4 sm:p-5 bg-white dark:bg-surface-950/50 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-2.5 border-b border-surface-200 dark:border-surface-800">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">1</div>
                            <div>
                                <h4 class="text-sm font-bold text-surface-900 dark:text-surface-100 m-0">Respaldo de Aceptación del Cliente</h4>
                                <span class="text-xs text-surface-500">Carta formal, correo electrónico o CITE institucional</span>
                            </div>
                        </div>
                        <Tag value="Obligatorio" severity="danger" class="text-[10px]" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                Tipo de Respaldo <span class="text-red-500">*</span>
                            </label>
                            <Select
                                v-model="form.tipo_respaldo_id"
                                :options="tiposRespaldo"
                                optionLabel="descripcion"
                                optionValue="id"
                                placeholder="Selecciona el tipo..."
                                class="w-full"
                                :class="{ 'p-invalid': submitted && !form.tipo_respaldo_id }"
                            />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                Archivo del Respaldo <span class="text-red-500">*</span>
                            </label>
                            <div
                                @click="$refs.fileRespaldoRef.click()"
                                class="flex items-center justify-between h-[42px] px-3.5 border rounded-xl bg-surface-0 dark:bg-surface-800/80 hover:bg-surface-100 dark:hover:bg-surface-800 transition-colors cursor-pointer"
                                :class="form.archivo_respaldo ? 'border-emerald-500 text-emerald-700 dark:text-emerald-300' : (submitted && !form.archivo_respaldo ? 'border-red-400' : 'border-surface-300 dark:border-surface-700')"
                            >
                                <div class="flex items-center gap-2 truncate">
                                    <i class="pi" :class="form.archivo_respaldo ? 'pi-check-circle text-emerald-600' : 'pi-paperclip text-surface-500'"></i>
                                    <span class="text-xs font-semibold truncate">
                                        {{ form.archivo_respaldo ? form.archivo_respaldo.name : 'Adjuntar nota, carta o correo (PDF, JPG)' }}
                                    </span>
                                </div>
                                <Button label="Examinar" size="small" text class="!py-0 !px-2 !text-xs !font-bold shrink-0" />
                            </div>
                            <input type="file" ref="fileRespaldoRef" @change="onFileChange($event, 'archivo_respaldo')" class="hidden" accept=".pdf,.jpg,.jpeg,.png" />
                        </div>
                    </div>
                </div>

                <!-- Bloque 1B: Registro de Anticipo -->
                <div class="border border-surface-200 dark:border-surface-800 rounded-xl p-4 sm:p-5 bg-white dark:bg-surface-950/50 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-2.5 border-b border-surface-200 dark:border-surface-800 flex-wrap gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">2</div>
                            <div>
                                <h4 class="text-sm font-bold text-surface-900 dark:text-surface-100 m-0">Registro de Anticipo y Boucher de Depósito</h4>
                                <span class="text-xs text-surface-500">Mínimo 20% (Bs {{ formatCurrency(anticipoReserva) }}) hasta 100% (Bs {{ formatCurrency(subtotalReserva) }})</span>
                            </div>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-surface-100 dark:bg-surface-800 text-surface-700 dark:text-surface-300 border border-surface-200 dark:border-surface-700">
                            Cta. Cte. Fiscal N° 10000041434220
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                        <!-- Uploader boucher con preview -->
                        <div class="md:col-span-4 flex flex-col gap-1.5">
                            <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                Imagen del Boucher <span class="text-red-500">*</span>
                            </label>
                            <div
                                @click="$refs.fileBoucherRef.click()"
                                class="relative h-[156px] rounded-xl border-2 border-dashed flex flex-col items-center justify-center p-3 text-center cursor-pointer transition-all overflow-hidden bg-surface-50 dark:bg-surface-900/50"
                                :class="boucherPreviewUrl ? 'border-emerald-500/60' : (submitted && !form.archivo_boucher ? 'border-red-400' : 'border-surface-300 dark:border-surface-700 hover:border-primary')"
                            >
                                <img v-if="boucherPreviewUrl && !esPdfFile(form.archivo_boucher)" :src="boucherPreviewUrl" alt="Preview boucher" class="w-full h-full object-contain rounded-lg" />
                                <div v-else-if="form.archivo_boucher" class="flex flex-col items-center gap-1.5">
                                    <i class="pi pi-file-pdf text-3xl text-emerald-600"></i>
                                    <span class="text-xs font-bold text-surface-700 dark:text-surface-200 truncate max-w-[180px]">{{ form.archivo_boucher.name }}</span>
                                    <span class="text-[11px] text-emerald-600 font-semibold">Click para cambiar</span>
                                </div>
                                <div v-else class="flex flex-col items-center gap-1.5">
                                    <div class="w-10 h-10 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 flex items-center justify-center">
                                        <i class="pi pi-cloud-upload text-lg"></i>
                                    </div>
                                    <span class="text-xs font-bold text-surface-700 dark:text-surface-200">Subir boucher</span>
                                    <span class="text-[11px] text-surface-400">JPG, PNG o PDF del depósito</span>
                                </div>
                            </div>
                            <input type="file" ref="fileBoucherRef" @change="onFileChange($event, 'archivo_boucher')" class="hidden" accept=".jpg,.jpeg,.png,.pdf" />
                        </div>

                        <!-- Campos del depósito -->
                        <div class="md:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                    N° Comprobante <span class="text-red-500">*</span>
                                </label>
                                <InputText
                                    v-model.trim="form.nro_comprobante"
                                    placeholder="Ej: 203768"
                                    fluid
                                    :class="{ 'p-invalid': submitted && !form.nro_comprobante }"
                                />
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                    Banco / Institución <span class="text-red-500">*</span>
                                </label>
                                <Select
                                    v-model="form.banco_id"
                                    :options="bancos"
                                    optionLabel="nombre"
                                    optionValue="id"
                                    placeholder="Selecciona banco..."
                                    fluid
                                    :class="{ 'p-invalid': submitted && !form.banco_id }"
                                />
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                    Fecha de Depósito <span class="text-red-500">*</span>
                                </label>
                                <DatePicker v-model="form.fecha_deposito" dateFormat="dd/mm/yy" showIcon fluid />
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <div class="flex items-center justify-between">
                                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                        Monto Depositado (Bs) <span class="text-red-500">*</span>
                                    </label>
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300">
                                        {{ porcentajePagado }}% cubierto
                                    </span>
                                </div>
                                <div class="flex items-stretch rounded-xl overflow-hidden border border-surface-300 dark:border-surface-700 bg-surface-0 dark:bg-surface-900">
                                    <span class="bg-surface-100 dark:bg-surface-800 text-surface-600 dark:text-surface-300 px-3 flex items-center text-xs font-bold border-r border-surface-300 dark:border-surface-700">Bs</span>
                                    <InputNumber v-model="form.monto_deposito" class="flex-1 !border-none" :unstyled="true"
                                        inputClass="w-full px-3 py-2 border-none font-bold text-sm text-surface-900 dark:text-surface-0 focus:outline-none bg-transparent"
                                        mode="decimal" :minFractionDigits="2" :maxFractionDigits="2" :min="0" placeholder="0.00" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PASO 2: DOCUMENTOS LEGALES SEGÚN NATURALEZA JURÍDICA -->
            <div v-else-if="pasoActual === 2" class="border border-surface-200 dark:border-surface-800 rounded-xl p-4 sm:p-5 bg-white dark:bg-surface-950/50 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-surface-200 dark:border-surface-800 flex-wrap gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 flex items-center justify-center">
                            <i class="pi pi-folder-open text-base"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-surface-900 dark:text-surface-100 m-0">Documentación Legal del Cliente</h4>
                            <span class="text-xs text-surface-500">{{ docsLegalesData.titulo_requisitos || 'Requisitos según naturaleza jurídica' }}</span>
                        </div>
                    </div>
                    <Tag :value="docsLegalesData.naturaleza_juridica || 'General'" severity="info" class="text-xs" />
                </div>

                <div v-if="cargandoLegales" class="py-8 flex flex-col items-center gap-2 text-surface-500">
                    <i class="pi pi-spin pi-spinner text-2xl text-primary"></i>
                    <span class="text-xs">Cargando requisitos legales del cliente...</span>
                </div>

                <div v-else class="space-y-2.5">
                    <div
                        v-for="(reqTexto, idx) in docsLegalesData.requisitos"
                        :key="idx"
                        class="p-3.5 rounded-xl border transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                        :class="buscarDocSubido(reqTexto)
                            ? 'border-emerald-300 dark:border-emerald-800 bg-emerald-50/40 dark:bg-emerald-950/20'
                            : 'border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-900/40'"
                    >
                        <div class="flex items-start gap-2.5 min-w-0 flex-1">
                            <span class="w-6 h-6 rounded-full bg-surface-200 dark:bg-surface-800 text-surface-700 dark:text-surface-200 text-[11px] font-bold flex items-center justify-center shrink-0 mt-0.5">
                                {{ getRomano(idx) }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-surface-800 dark:text-surface-100 m-0 leading-snug">{{ reqTexto }}</p>
                                <span v-if="buscarDocSubido(reqTexto)" class="text-[11px] text-emerald-600 font-semibold flex items-center gap-1 mt-1">
                                    <i class="pi pi-check-circle text-[11px]"></i> Archivo cargado en expediente
                                </span>
                                <span v-else class="text-[11px] text-surface-400 mt-1 block">Pendiente de carga (PDF o imagen)</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <a
                                v-if="buscarDocSubido(reqTexto)"
                                :href="getStorageUrl(buscarDocSubido(reqTexto).archivo_path)"
                                target="_blank"
                                class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold no-underline flex items-center gap-1"
                            >
                                <i class="pi pi-eye text-xs"></i> Ver
                            </a>
                            <Button
                                :label="buscarDocSubido(reqTexto) ? 'Reemplazar' : 'Subir Archivo'"
                                :icon="buscarDocSubido(reqTexto) ? 'pi pi-refresh' : 'pi pi-upload'"
                                :severity="buscarDocSubido(reqTexto) ? 'secondary' : 'primary'"
                                :outlined="Boolean(buscarDocSubido(reqTexto))"
                                size="small"
                                :loading="subiendoLegalIdx === idx"
                                class="text-xs font-semibold"
                                @click="triggerUploadLegal(idx)"
                            />
                            <Button
                                v-if="buscarDocSubido(reqTexto)"
                                icon="pi pi-trash"
                                severity="danger"
                                text
                                size="small"
                                title="Eliminar archivo"
                                @click="eliminarLegal(buscarDocSubido(reqTexto).id)"
                            />
                        </div>
                    </div>
                    <input type="file" ref="fileLegalRef" class="hidden" accept=".pdf,.jpg,.jpeg,.png" @change="onUploadLegalSelected" />
                </div>
            </div>

            <!-- PASO 3: PAGO DE GARANTÍA 20% (OPCIONAL EN ESTA ETAPA) -->
            <div v-else-if="pasoActual === 3" class="border border-surface-200 dark:border-surface-800 rounded-xl p-4 sm:p-5 bg-white dark:bg-surface-950/50 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-surface-200 dark:border-surface-800 flex-wrap gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-600 flex items-center justify-center">
                            <i class="pi pi-shield text-base"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-surface-900 dark:text-surface-100 m-0">Pago de Garantía (20% — Bs {{ formatCurrency(garantiaReserva) }})</h4>
                            <span class="text-xs text-surface-500">Este registro es opcional en esta etapa si el cliente aún no depositó la garantía.</span>
                        </div>
                    </div>
                    <Tag value="Opcional" severity="warn" class="text-xs" />
                </div>

                <div class="flex items-center justify-between p-3.5 rounded-xl bg-surface-50 dark:bg-surface-900/60 border border-surface-200 dark:border-surface-700">
                    <div>
                        <span class="text-xs font-bold text-surface-800 dark:text-surface-100 block">¿Registrar pago de garantía ahora?</span>
                        <span class="text-[11px] text-surface-500">Activa esta opción si el cliente ya adjuntó el boucher de garantía junto con el anticipo.</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <Checkbox v-model="form.incluir_garantia" binary inputId="incluir_garantia_chk" />
                        <label for="incluir_garantia_chk" class="text-xs font-bold text-surface-700 dark:text-surface-200 cursor-pointer">
                            Incluir garantía
                        </label>
                    </div>
                </div>

                <div v-if="form.incluir_garantia" class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start pt-2">
                    <div class="md:col-span-4 flex flex-col gap-1.5">
                        <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                            Boucher de Garantía <span class="text-red-500">*</span>
                        </label>
                        <div
                            @click="$refs.fileGarantiaRef.click()"
                            class="relative h-[156px] rounded-xl border-2 border-dashed flex flex-col items-center justify-center p-3 text-center cursor-pointer transition-all overflow-hidden bg-surface-50 dark:bg-surface-900/50"
                            :class="garantiaPreviewUrl ? 'border-sky-500/60' : 'border-surface-300 dark:border-surface-700 hover:border-primary'"
                        >
                            <img v-if="garantiaPreviewUrl && !esPdfFile(form.garantia_boucher)" :src="garantiaPreviewUrl" alt="Preview garantía" class="w-full h-full object-contain rounded-lg" />
                            <div v-else-if="form.garantia_boucher" class="flex flex-col items-center gap-1.5">
                                <i class="pi pi-file-pdf text-3xl text-sky-600"></i>
                                <span class="text-xs font-bold text-surface-700 dark:text-surface-200 truncate max-w-[180px]">{{ form.garantia_boucher.name }}</span>
                            </div>
                            <div v-else class="flex flex-col items-center gap-1.5">
                                <div class="w-10 h-10 rounded-full bg-sky-50 dark:bg-sky-950/40 text-sky-600 flex items-center justify-center">
                                    <i class="pi pi-cloud-upload text-lg"></i>
                                </div>
                                <span class="text-xs font-bold text-surface-700 dark:text-surface-200">Subir boucher garantía</span>
                                <span class="text-[11px] text-surface-400">JPG, PNG o PDF</span>
                            </div>
                        </div>
                        <input type="file" ref="fileGarantiaRef" @change="onFileChange($event, 'garantia_boucher')" class="hidden" accept=".jpg,.jpeg,.png,.pdf" />
                    </div>

                    <div class="md:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                N° Comprobante Garantía <span class="text-red-500">*</span>
                            </label>
                            <InputText v-model.trim="form.garantia_comprobante" placeholder="Ej: 779612857" fluid />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                Banco / Institución <span class="text-red-500">*</span>
                            </label>
                            <Select v-model="form.garantia_banco_id" :options="bancos" optionLabel="nombre" optionValue="id" placeholder="Selecciona banco..." fluid />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                Fecha de Depósito <span class="text-red-500">*</span>
                            </label>
                            <DatePicker v-model="form.garantia_fecha" dateFormat="dd/mm/yy" showIcon fluid />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                                Monto Garantía (Bs) <span class="text-red-500">*</span>
                            </label>
                            <div class="flex items-stretch rounded-xl overflow-hidden border border-surface-300 dark:border-surface-700 bg-surface-0 dark:bg-surface-900">
                                <span class="bg-surface-100 dark:bg-surface-800 text-surface-600 dark:text-surface-300 px-3 flex items-center text-xs font-bold border-r border-surface-300 dark:border-surface-700">Bs</span>
                                <InputNumber v-model="form.garantia_monto" class="flex-1 !border-none" :unstyled="true"
                                    inputClass="w-full px-3 py-2 border-none font-bold text-sm text-surface-900 dark:text-surface-0 focus:outline-none bg-transparent"
                                    mode="decimal" :minFractionDigits="2" :maxFractionDigits="2" :min="0" placeholder="0.00" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PASO 4: REUNIÓN OPERATIVA (ART. 41) + ACTA PDF + CONFIRMACIÓN -->
            <div v-else-if="pasoActual === 4" class="border border-surface-200 dark:border-surface-800 rounded-xl p-4 sm:p-5 bg-white dark:bg-surface-950/50 shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-surface-200 dark:border-surface-800">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                            <i class="pi pi-users text-base"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-surface-900 dark:text-surface-100 m-0">Reunión Operativa (Art. 41)</h4>
                            <span class="text-xs text-surface-500">Coordinación de montaje, técnica, logística y acta</span>
                        </div>
                    </div>
                    <Tag value="Obligatorio" severity="danger" class="text-[10px]" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                            Fecha <span class="text-red-500">*</span>
                        </label>
                        <DatePicker v-model="form.reunion_fecha" dateFormat="dd/mm/yy" showIcon fluid />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                            Hora <span class="text-red-500">*</span>
                        </label>
                        <InputText v-model.trim="form.reunion_hora" placeholder="10:00" fluid />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                            Modalidad <span class="text-red-500">*</span>
                        </label>
                        <Select v-model="form.modalidad_id" :options="modalidades" optionLabel="nombre" optionValue="id" placeholder="Modalidad..." fluid />
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                        Observaciones de Coordinación
                    </label>
                    <Textarea v-model.trim="form.observaciones_reunion" rows="3" placeholder="Aspectos técnicos y logísticos a coordinar..." fluid />
                </div>

                <!-- Subida de Acta de Reunión en PDF -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">
                        Acta de Reunión (PDF)
                    </label>
                    <div
                        @click="$refs.fileActaRef.click()"
                        class="flex items-center justify-between h-[44px] px-3.5 border rounded-xl bg-surface-50 dark:bg-surface-900/50 hover:bg-surface-100 dark:hover:bg-surface-800 transition-colors cursor-pointer"
                        :class="form.archivo_acta ? 'border-emerald-500 text-emerald-700 dark:text-emerald-300' : 'border-surface-300 dark:border-surface-700'"
                    >
                        <div class="flex items-center gap-2 truncate">
                            <i class="pi" :class="form.archivo_acta ? 'pi-file-pdf text-emerald-600' : 'pi-upload text-surface-500'"></i>
                            <span class="text-xs font-semibold truncate">
                                {{ form.archivo_acta ? form.archivo_acta.name : 'Adjuntar Acta de Reunión Operativa en formato PDF (opcional al confirmar)' }}
                            </span>
                        </div>
                        <Button label="Examinar PDF" size="small" text class="!py-0 !px-2 !text-xs !font-bold shrink-0" />
                    </div>
                    <input type="file" ref="fileActaRef" @change="onFileChange($event, 'archivo_acta')" class="hidden" accept="application/pdf,.pdf" />
                </div>
            </div>
        </div>

        <!-- FOOTER FIJO CON NAVEGACIÓN Y BOTÓN FINAL -->
        <div class="shrink-0 px-6 py-3.5 border-t border-surface-200 dark:border-surface-800 bg-white dark:bg-surface-950 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs text-surface-600 dark:text-surface-400 flex items-center gap-3 flex-wrap">
                <span>Anticipo: <strong class="text-surface-900 dark:text-white">Bs {{ formatCurrency(form.monto_deposito || anticipoReserva) }}</strong></span>
                <span v-if="form.incluir_garantia" class="text-sky-600 font-semibold">+ Garantía: Bs {{ formatCurrency(form.garantia_monto || garantiaReserva) }}</span>
                <span class="text-indigo-600 font-semibold">· Legales: {{ docsLegalesData.subidos.length }}/{{ docsLegalesData.requisitos.length }}</span>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                <Button label="Cancelar" icon="pi pi-times" severity="secondary" text @click="$emit('update:visible', false)" class="text-xs font-bold" />
                <Button v-if="pasoActual > 1" label="Anterior" icon="pi pi-arrow-left" severity="secondary" outlined size="small" @click="pasoActual--" class="text-xs font-semibold" />
                <Button v-if="pasoActual < 4" label="Siguiente" icon="pi pi-arrow-right" iconPos="right" severity="info" outlined size="small" @click="pasoActual++" class="text-xs font-semibold" />
                <Button
                    label="Confirmar Reserva — Cerrar Venta"
                    icon="pi pi-check-circle"
                    severity="primary"
                    class="!py-2 !px-4 font-bold shadow-sm rounded-xl text-xs"
                    :loading="saving"
                    @click="confirmarReservaSubmit"
                />
            </div>
        </div>
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, computed, watch, onUnmounted } from 'vue';
import { useToast } from 'primevue/usetoast';
import cotizacionServices from '@/services/cotizacion.services';
import pagoServices from '@/services/pago.services';
import reunionServices from '@/services/reunion.services';
import documentoServices from '@/services/documento.services';
const getStorageUrl = (path) => {
    if (!path) return '';
    if (path.startsWith('http') || path.startsWith('blob:')) return path;
    const defaultOrigin = typeof window !== 'undefined' && window.location
        ? `http://${window.location.hostname}:8081`
        : 'http://localhost:8081';
    const baseUrl = import.meta.env.VITE_API_URL
        ? import.meta.env.VITE_API_URL.replace(/\/api\/?$/, '')
        : defaultOrigin;
    return `${baseUrl}/storage/${path}`;
};

const props = defineProps({
    visible: { type: Boolean, default: false },
    cotizacion: { type: Object, default: null },
    bancos: { type: Array, default: () => [] },
    tiposRespaldo: { type: Array, default: () => [] },
    modalidades: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:visible', 'confirmed']);
const toast = useToast();

const pasoActual = ref(1);
const submitted = ref(false);
const saving = ref(false);
const cargandoLegales = ref(false);
const subiendoLegalIdx = ref(null);
const uploadLegalTargetIdx = ref(null);
const fileLegalRef = ref(null);
const boucherPreviewUrl = ref(null);
const garantiaPreviewUrl = ref(null);

const docsLegalesData = reactive({
    naturaleza_juridica_id: null,
    naturaleza_juridica: '',
    titulo_requisitos: '',
    requisitos: [],
    subidos: [],
});

const form = reactive({
    tipo_respaldo_id: null,
    archivo_respaldo: null,
    archivo_boucher: null,
    nro_comprobante: '',
    banco_id: null,
    fecha_deposito: new Date(),
    monto_deposito: 0,
    incluir_garantia: false,
    garantia_boucher: null,
    garantia_comprobante: '',
    garantia_banco_id: null,
    garantia_fecha: new Date(),
    garantia_monto: 0,
    reunion_fecha: new Date(),
    reunion_hora: '10:00',
    modalidad_id: null,
    observaciones_reunion: '',
    archivo_acta: null,
});

const subtotalReserva = computed(() => Number(props.cotizacion?.monto_total || 0));
const anticipoReserva = computed(() => Number((subtotalReserva.value * 0.2).toFixed(2)));
const garantiaReserva = computed(() => Number((subtotalReserva.value * 0.2).toFixed(2)));
const saldoReserva = computed(() => Number(Math.max(0, subtotalReserva.value - Number(form.monto_deposito || anticipoReserva.value)).toFixed(2)));
const porcentajePagado = computed(() => {
    if (subtotalReserva.value <= 0) return 0;
    return Math.min(100, Math.round((Number(form.monto_deposito || 0) / subtotalReserva.value) * 100));
});
const porcentajeSaldoReserva = computed(() => Math.max(0, 100 - porcentajePagado.value));

const fechaLimitePago = computed(() => {
    if (!props.cotizacion?.fecha_ini) return null;
    const clean = String(props.cotizacion.fecha_ini).split('T')[0];
    const d = new Date(clean + 'T12:00:00');
    d.setDate(d.getDate() - 10);
    return d;
});

const nombreClienteResumen = computed(() => {
    const cli = props.cotizacion?.clientes?.[0];
    return cli?.nombre || 'Cliente';
});

const paso1Completo = computed(() => Boolean(
    form.tipo_respaldo_id && form.archivo_respaldo && form.archivo_boucher && form.nro_comprobante && form.banco_id
));
const paso2Completo = computed(() => docsLegalesData.requisitos.length > 0 && docsLegalesData.subidos.length >= docsLegalesData.requisitos.length);
const paso3Completo = computed(() => form.incluir_garantia && Boolean(form.garantia_boucher && form.garantia_comprobante && form.garantia_banco_id));
const paso4Completo = computed(() => Boolean(form.reunion_fecha && form.modalidad_id));

const pasosConfig = computed(() => [
    { num: 1, titulo: 'Respaldo y Anticipo', subtitulo: 'Obligatorio', opcional: false, completo: paso1Completo.value },
    { num: 2, titulo: 'Documentos Legales', subtitulo: `${docsLegalesData.subidos.length}/${docsLegalesData.requisitos.length} cargados`, opcional: false, completo: paso2Completo.value },
    { num: 3, titulo: 'Garantía 20%', subtitulo: form.incluir_garantia ? 'Incluida' : 'Opcional', opcional: true, completo: paso3Completo.value },
    { num: 4, titulo: 'Reunión Operativa', subtitulo: 'Obligatorio + Acta', opcional: false, completo: paso4Completo.value },
]);

const cargarDocumentosLegales = async () => {
    if (!props.cotizacion?.id) return;
    try {
        cargandoLegales.value = true;
        const res = await documentoServices.getDocumentosLegales(props.cotizacion.id);
        docsLegalesData.naturaleza_juridica_id = res.data.naturaleza_juridica_id || null;
        docsLegalesData.naturaleza_juridica = res.data.naturaleza_juridica || '';
        docsLegalesData.titulo_requisitos = res.data.titulo_requisitos || '';
        docsLegalesData.requisitos = res.data.requisitos || [];
        docsLegalesData.subidos = res.data.subidos || [];
    } catch (e) {
        console.error('Error al cargar documentos legales', e);
    } finally {
        cargandoLegales.value = false;
    }
};

watch(
    () => props.visible,
    (val) => {
        if (val) {
            pasoActual.value = 1;
            submitted.value = false;
            form.monto_deposito = anticipoReserva.value;
            form.garantia_monto = garantiaReserva.value;
            form.banco_id = props.bancos?.[0]?.id || null;
            form.garantia_banco_id = props.bancos?.[0]?.id || null;
            form.tipo_respaldo_id = props.tiposRespaldo?.[0]?.id || null;
            form.modalidad_id = props.modalidades?.[0]?.id || null;
            form.incluir_garantia = false;
            cargarDocumentosLegales();
        }
    },
    { immediate: true }
);

onUnmounted(() => {
    if (boucherPreviewUrl.value) URL.revokeObjectURL(boucherPreviewUrl.value);
    if (garantiaPreviewUrl.value) URL.revokeObjectURL(garantiaPreviewUrl.value);
});

const esPdfFile = (file) => Boolean(file && (file.type === 'application/pdf' || file.name?.toLowerCase().endsWith('.pdf')));

const onFileChange = (event, field) => {
    const file = event.target.files?.[0];
    if (!file) return;
    form[field] = file;
    if (field === 'archivo_boucher') {
        if (boucherPreviewUrl.value) URL.revokeObjectURL(boucherPreviewUrl.value);
        boucherPreviewUrl.value = URL.createObjectURL(file);
    }
    if (field === 'garantia_boucher') {
        if (garantiaPreviewUrl.value) URL.revokeObjectURL(garantiaPreviewUrl.value);
        garantiaPreviewUrl.value = URL.createObjectURL(file);
    }
};

const buscarDocSubido = (reqTexto) => {
    return docsLegalesData.subidos.find(d => d.requisito_nombre === reqTexto) || null;
};

const triggerUploadLegal = (idx) => {
    uploadLegalTargetIdx.value = idx;
    fileLegalRef.value.value = '';
    fileLegalRef.value.click();
};

const onUploadLegalSelected = async (event) => {
    const file = event.target.files?.[0];
    const idx = uploadLegalTargetIdx.value;
    if (!file || idx === null || !props.cotizacion?.id) return;

    const reqNombre = docsLegalesData.requisitos[idx];
    const fd = new FormData();
    fd.append('requisito_nombre', reqNombre);
    if (docsLegalesData.naturaleza_juridica_id) {
        fd.append('naturaleza_juridica_id', docsLegalesData.naturaleza_juridica_id);
    }
    fd.append('archivo', file);

    try {
        subiendoLegalIdx.value = idx;
        await documentoServices.subirDocumentoLegal(props.cotizacion.id, fd);
        await cargarDocumentosLegales();
        toast.add({ severity: 'success', summary: 'Documento Cargado', detail: 'Requisito legal guardado correctamente.', life: 3000 });
    } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: e.response?.data?.message || 'No se pudo subir el archivo.', life: 4000 });
    } finally {
        subiendoLegalIdx.value = null;
    }
};

const eliminarLegal = async (docId) => {
    if (!props.cotizacion?.id || !docId) return;
    try {
        await documentoServices.eliminarDocumentoLegal(props.cotizacion.id, docId);
        await cargarDocumentosLegales();
    } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar el documento.', life: 3000 });
    }
};

const formatDateYMD = (d) => {
    if (!d) return '';
    if (typeof d === 'string') return d.split('T')[0];
    if (d instanceof Date) {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }
    return '';
};

const confirmarReservaSubmit = async () => {
    submitted.value = true;

    if (!paso1Completo.value) {
        pasoActual.value = 1;
        toast.add({ severity: 'warn', summary: 'Paso 1 Incompleto', detail: 'Complete el respaldo de aceptación y los datos del anticipo.', life: 4000 });
        return;
    }
    if (!paso4Completo.value) {
        pasoActual.value = 4;
        toast.add({ severity: 'warn', summary: 'Paso 4 Incompleto', detail: 'Complete la fecha y modalidad de la Reunión Operativa.', life: 4000 });
        return;
    }
    if (form.incluir_garantia && !paso3Completo.value) {
        pasoActual.value = 3;
        toast.add({ severity: 'warn', summary: 'Paso 3 Incompleto', detail: 'Complete los datos del boucher de garantía o desactive la opción.', life: 4000 });
        return;
    }

    try {
        saving.value = true;

        // 1. Registrar Anticipo
        const fdPago = new FormData();
        fdPago.append('tipo_pago', 'ANTICIPO');
        fdPago.append('banco_id', form.banco_id);
        fdPago.append('nro_comprobante', form.nro_comprobante);
        fdPago.append('monto_pagado', form.monto_deposito);
        fdPago.append('fecha_deposito', formatDateYMD(form.fecha_deposito));
        fdPago.append('boucher', form.archivo_boucher);
        await pagoServices.registrarPago(props.cotizacion.id, fdPago);

        // 2. Registrar Garantía opcional
        if (form.incluir_garantia) {
            const fdGar = new FormData();
            fdGar.append('tipo_pago', 'GARANTIA');
            fdGar.append('banco_id', form.garantia_banco_id);
            fdGar.append('nro_comprobante', form.garantia_comprobante);
            fdGar.append('monto_pagado', form.garantia_monto);
            fdGar.append('fecha_deposito', formatDateYMD(form.garantia_fecha));
            fdGar.append('boucher', form.garantia_boucher);
            await pagoServices.registrarPago(props.cotizacion.id, fdGar);
        }

        // 3. Subir Respaldo
        const fdResp = new FormData();
        fdResp.append('id_tipo_respaldo', form.tipo_respaldo_id);
        fdResp.append('archivo', form.archivo_respaldo);
        await cotizacionServices.subirRespaldo(props.cotizacion.id, fdResp);

        // 4. Registrar Reunión Operativa + Acta PDF si se adjuntó
        const resReunion = await reunionServices.guardar(props.cotizacion.id, {
            fecha: formatDateYMD(form.reunion_fecha),
            hora: form.reunion_hora || '10:00',
            modalidad_id: form.modalidad_id,
            observaciones: form.observaciones_reunion || '',
        });
        const reunionId = resReunion.data?.reunion?.id || resReunion.data?.id;
        if (form.archivo_acta && reunionId) {
            const fdActa = new FormData();
            fdActa.append('archivo', form.archivo_acta);
            await reunionServices.subirActa(reunionId, fdActa);
        }

        // 5. Confirmar Reserva y avanzar a Paso 2
        await cotizacionServices.confirmarReserva(props.cotizacion.id, {
            jefe_ucfchm: 'Sergio N. Rivera Céspedes',
            observaciones: form.observaciones_reunion || '',
        });
        await cotizacionServices.actualizar(props.cotizacion.id, { paso: 2 });

        toast.add({
            severity: 'success',
            summary: '¡Reserva Confirmada!',
            detail: 'Anticipo, documentos y reunión operativa registrados con éxito.',
            life: 4000,
        });
        emit('confirmed');
        emit('update:visible', false);
    } catch (e) {
        console.error(e);
        const errMsg = e.response?.data?.error || e.response?.data?.message || 'No se pudo completar la confirmación de reserva.';
        toast.add({ severity: 'error', summary: 'Error', detail: errMsg, life: 5000 });
    } finally {
        saving.value = false;
    }
};

const getRomano = (idx) => ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'][idx] || String(idx + 1);
const formatCurrency = (val) => Number(val || 0).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const formatDateShort = (d) => {
    if (!d) return '-';
    const dt = d instanceof Date ? d : new Date(d);
    return isNaN(dt) ? '-' : dt.toLocaleDateString('es-BO', { day: '2-digit', month: '2-digit', year: '2-digit' });
};
</script>
