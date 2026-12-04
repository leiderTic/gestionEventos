<template>
    <div
        class="mb-6 p-4 rounded-xl bg-surface-50 dark:bg-surface-900/60 border border-surface-200 dark:border-surface-800 space-y-3">
        <div class="flex items-center justify-between">
            <div
                class="flex items-center gap-2 text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                <i class="pi pi-paperclip text-primary"></i>
                <span>Documentos Base de la Cotización</span>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- Tarjeta 1: Solicitud de Arrendamiento -->
            <div class="p-3.5 rounded-xl bg-white dark:bg-surface-800 border border-surface-200 dark:border-surface-700 shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm">
                <!-- Encabezado de la Tarjeta -->
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                            <i class="pi pi-file-edit text-base"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                Solicitud de Arrendamiento
                            </p>
                            <p class="text-xs text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                Borrador y requerimientos del cliente
                            </p>
                        </div>
                    </div>
                    <Tag
                        :value="cotizacion?.solicitud_arrendamiento_path ? 'Adjunto' : 'Pendiente'"
                        :severity="cotizacion?.solicitud_arrendamiento_path ? 'success' : 'warn'"
                        class="text-xs px-2 py-0.5 shrink-0"
                    />
                </div>

                <!-- Previsualización Nativa o Zona Vacía -->
                <div v-if="cotizacion?.solicitud_arrendamiento_path" class="relative group rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                    <iframe
                        :src="getStorageUrl(cotizacion.solicitud_arrendamiento_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                        class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                        loading="lazy"
                    />
                    <div
                        class="absolute inset-0 cursor-pointer"
                        title="Click para ver documento en pantalla completa"
                        @click="$emit('ver-pdf', { titulo: 'Solicitud de Arrendamiento', subtitulo: 'Formulario del cliente con requerimientos y borrador del evento', path: cotizacion.solicitud_arrendamiento_path })"
                    />
                    <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                        <span class="text-xs text-white font-bold truncate max-w-[50%]">
                            Solicitud de Arrendamiento
                        </span>
                        <span class="text-xs text-emerald-300 font-bold flex items-center gap-1 shrink-0">
                            <i class="pi pi-search-plus text-xs" /> Click en la imagen para ampliar
                        </span>
                    </div>
                </div>

                <div v-else class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-dashed border-surface-300 dark:border-surface-700 bg-surface-0/50 dark:bg-surface-800/40 p-3 text-center gap-2">
                    <i class="pi pi-file-pdf text-2xl text-surface-400"></i>
                    <span class="text-xs font-semibold text-surface-500">Documento no adjunto</span>
                    <Button v-if="canEditar" label="Adjuntar PDF" icon="pi pi-upload" size="small" text class="!text-xs font-bold text-primary" @click="$emit('abrir-documentos-base', 'solicitud')" />
                </div>

                <!-- Botonera de Acciones (3 botones) -->
                <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                    <Button
                        v-if="cotizacion?.solicitud_arrendamiento_path"
                        label="Ver PDF"
                        icon="pi pi-eye"
                        severity="secondary"
                        outlined
                        class="!py-1.5 !px-3 text-xs font-semibold flex-1"
                        title="Visualizar documento en pantalla completa"
                        @click="$emit('ver-pdf', { titulo: 'Solicitud de Arrendamiento', subtitulo: 'Formulario del cliente con requerimientos y borrador del evento', path: cotizacion.solicitud_arrendamiento_path })"
                    />
                    <Button
                        v-if="canEditar && !cotizacion?.solicitud_arrendamiento_path"
                        label="Subir PDF"
                        icon="pi pi-upload"
                        severity="primary"
                        class="!py-1.5 !px-3 text-xs font-bold flex-1"
                        title="Subir archivo PDF de Solicitud de Arrendamiento"
                        @click="$emit('abrir-documentos-base', 'solicitud')"
                    />
                    <Button
                        v-else-if="canEditar"
                        label="Actualizar"
                        icon="pi pi-upload"
                        severity="secondary"
                        outlined
                        class="!py-1.5 !px-3 text-xs font-semibold flex-1"
                        title="Reemplazar archivo PDF adjunto"
                        @click="$emit('abrir-documentos-base', 'solicitud')"
                    />
                    <a
                        v-if="cotizacion?.solicitud_arrendamiento_path"
                        :href="getStorageUrl(cotizacion.solicitud_arrendamiento_path)"
                        target="_blank"
                        download
                        class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold shrink-0 flex items-center justify-center no-underline"
                        title="Descargar archivo PDF"
                    >
                        <i class="pi pi-download text-xs" />
                    </a>
                </div>
            </div>

            <!-- Tarjeta 2: Verificación de Habilitación -->
            <div class="p-3.5 rounded-xl bg-white dark:bg-surface-800 border border-surface-200 dark:border-surface-700 shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm">
                <!-- Encabezado de la Tarjeta -->
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div
                            :class="[
                                'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                                verifEstaFirmada
                                    ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400'
                                    : 'bg-teal-50 dark:bg-teal-950/40 text-teal-600 dark:text-teal-400'
                            ]"
                        >
                            <i :class="['text-base', verifEstaFirmada ? 'pi pi-lock' : 'pi pi-shield']" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                Verificación de Habilitación
                            </p>
                            <p class="text-xs text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                Certificación administrativa
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <Tag
                            v-if="cotizacion?.verificacion_habilitacion?.resultado"
                            :value="cotizacion.verificacion_habilitacion.resultado"
                            :severity="cotizacion.verificacion_habilitacion.resultado === 'HABILITADO' ? 'success' : (cotizacion.verificacion_habilitacion.resultado === 'INHABILITADO' ? 'danger' : 'warn')"
                            class="text-[10px] px-2 py-0.5"
                        />
                        <Tag
                            v-if="verifEstaFirmada"
                            value="Firmado"
                            severity="success"
                            icon="pi pi-check-circle"
                            class="text-[10px] px-2 py-0.5"
                        />
                        <Tag
                            v-else-if="cotizacion?.verificacion_habilitacion"
                            value="Pendiente Firma"
                            severity="warn"
                            class="text-[10px] px-2 py-0.5"
                        />
                        <Tag
                            v-else
                            value="Pendiente"
                            severity="warn"
                            class="text-xs px-2 py-0.5"
                        />
                    </div>
                </div>

                <!-- Alerta si el resultado bloquea avance a Reserva -->
                <div
                    v-if="cotizacion?.verificacion_habilitacion && cotizacion.verificacion_habilitacion.resultado !== 'HABILITADO'"
                    class="px-2.5 py-2 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-[11px] flex items-start gap-2"
                >
                    <i class="pi pi-exclamation-triangle mt-0.5 shrink-0"></i>
                    <span>Resultado <b>{{ cotizacion.verificacion_habilitacion.resultado }}</b>: paso a Reserva bloqueado hasta obtener habilitación.</span>
                </div>

                <!-- 1) SI YA ESTÁ FIRMADO: Miniatura del PDF firmado (SIN acceso al formulario) -->
                <div
                    v-if="verifEstaFirmada && verifPdfPath"
                    class="relative group rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]"
                >
                    <iframe
                        :src="getStorageUrl(verifPdfPath) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                        class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                        loading="lazy"
                    />
                    <div
                        class="absolute inset-0 cursor-pointer"
                        title="Click para ver documento firmado en pantalla completa"
                        @click="$emit('ver-pdf', { titulo: 'Verificación de Habilitación (FIRMADO)', subtitulo: 'Certificación administrativa firmada y bloqueada', path: verifPdfPath })"
                    />
                    <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                        <span class="text-xs text-white font-bold truncate max-w-[50%]">
                            Verificación Firmada
                        </span>
                        <span class="text-xs text-emerald-300 font-bold flex items-center gap-1 shrink-0">
                            <i class="pi pi-search-plus text-xs" /> Click para ampliar
                        </span>
                    </div>
                </div>

                <!-- 2) SI EL FORMULARIO FUE LLENADO (PENDIENTE DE FIRMA): Miniatura real del PDF generado -->
                <div
                    v-else-if="cotizacion?.verificacion_habilitacion"
                    class="relative group rounded-xl overflow-hidden border-2 border-sky-400/40 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]"
                >
                    <iframe
                        v-if="verifPreviewBlobUrl"
                        :src="verifPreviewBlobUrl + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                        class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                    />
                    <div
                        v-else
                        class="flex flex-col items-center justify-center w-full h-[150px] text-center gap-1.5 bg-sky-50/30 dark:bg-sky-950/20"
                    >
                        <i :class="cargandoMiniaturaVerif ? 'pi pi-spin pi-spinner text-sky-500' : 'pi pi-file-pdf text-sky-500'" class="text-2xl"></i>
                        <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">
                            {{ cargandoMiniaturaVerif ? 'Generando vista previa...' : `Formulario registrado (${cotizacion.verificacion_habilitacion.resultado})` }}
                        </span>
                    </div>
                    <div
                        v-if="docVerificacionHabilitacion"
                        class="absolute inset-0 cursor-pointer"
                        title="Click para ver documento en pantalla completa"
                        @click="verPdfSinFirmar(docVerificacionHabilitacion, 'Verificación de Habilitación (Sin Firmar)')"
                    />
                    <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                        <span class="text-xs text-white font-bold truncate max-w-[55%]">
                            Pendiente de firma
                        </span>
                        <span class="text-xs text-sky-300 font-bold flex items-center gap-1 shrink-0">
                            <i class="pi pi-search-plus text-xs" /> Click para ampliar
                        </span>
                    </div>
                </div>

                <!-- 3) SI NO HAY FORMULARIO NI PDF -->
                <div v-else class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-dashed border-surface-300 dark:border-surface-700 bg-surface-0/50 dark:bg-surface-800/40 p-3 text-center gap-1.5">
                    <i class="pi pi-file-edit text-2xl text-primary/70"></i>
                    <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Formulario pendiente de llenado</span>
                    <span class="text-[11px] text-surface-400">Complete la plantilla para generar y subir el documento firmado</span>
                </div>

                <!-- Botonera de Acciones (unificada para los 3 documentos con plantilla) -->
                <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                    <template v-if="verifEstaFirmada && verifPdfPath">
                        <Button
                            label="Ver Firmado"
                            icon="pi pi-verified"
                            severity="success"
                            class="!py-1.5 !px-3 text-xs font-semibold flex-1 shadow-xs"
                            @click="$emit('ver-pdf', { titulo: 'Verificación de Habilitación (FIRMADO)', subtitulo: 'Certificación administrativa firmada y bloqueada', path: verifPdfPath })"
                        />
                        <Button
                            v-if="docVerificacionHabilitacion"
                            label="Original"
                            icon="pi pi-eye"
                            severity="secondary"
                            outlined
                            :loading="cargandoPdfId === docVerificacionHabilitacion.id"
                            class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0"
                            title="Ver documento original sin firmar"
                            @click="verPdfSinFirmar(docVerificacionHabilitacion, 'Verificación de Habilitación (Original Sin Firmar)')"
                        />
                        <a
                            :href="getStorageUrl(verifPdfPath)"
                            target="_blank"
                            download
                            class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold shrink-0 flex items-center justify-center no-underline"
                            title="Descargar PDF firmado"
                        >
                            <i class="pi pi-download text-xs" />
                        </a>
                    </template>

                    <template v-else-if="cotizacion?.verificacion_habilitacion">
                        <Button
                            v-if="docVerificacionHabilitacion"
                            label="Ver / Imprimir"
                            icon="pi pi-print"
                            severity="secondary"
                            outlined
                            :loading="cargandoPdfId === docVerificacionHabilitacion.id"
                            class="!py-1.5 !px-2.5 text-xs font-semibold flex-1"
                            title="Ver documento completo sin firmar"
                            @click="verPdfSinFirmar(docVerificacionHabilitacion, 'Verificación de Habilitación (Sin Firmar)')"
                        />
                        <Button
                            v-if="canEditar && docVerificacionHabilitacion"
                            label="Subir Firmado"
                            icon="pi pi-upload"
                            severity="success"
                            outlined
                            class="!py-1.5 !px-2.5 text-xs font-semibold flex-1"
                            title="Subir PDF escaneado con firmas (bloquea edición)"
                            @click="$emit('abrir-subir-firmado', { tipo: 'verificacion-habilitacion', doc: docVerificacionHabilitacion })"
                        />
                        <Button
                            v-else-if="canEditar"
                            label="Subir Firmado"
                            icon="pi pi-upload"
                            severity="success"
                            outlined
                            class="!py-1.5 !px-2.5 text-xs font-semibold flex-1"
                            title="Subir PDF escaneado con firmas (bloquea edición)"
                            @click="$emit('abrir-documentos-base', 'habilitacion')"
                        />
                        <Button
                            icon="pi pi-download"
                            severity="secondary"
                            outlined
                            :loading="descargandoDocId === (docVerificacionHabilitacion?.id || 'verif')"
                            class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0"
                            title="Descargar PDF sin firmar"
                            @click="descargarPdfVerificacion"
                        />
                        <Button
                            v-if="canEditar"
                            icon="pi pi-pencil"
                            severity="secondary"
                            text
                            class="!py-1.5 !px-2 text-xs shrink-0"
                            title="Editar documento"
                            @click="$emit('abrir-verificacion-habilitacion')"
                        />
                    </template>

                    <template v-else>
                        <Button
                            v-if="canEditar"
                            label="Generar Documento"
                            icon="pi pi-file-edit"
                            severity="primary"
                            class="!py-1.5 !px-3 text-xs font-bold flex-1"
                            title="Completar formulario y generar documento"
                            @click="$emit('abrir-verificacion-habilitacion')"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- NOTAS INSTITUCIONALES DE RESPUESTA (ARRENDAMIENTO Y SERVICIOS ADICIONALES) -->
        <div class="space-y-2.5 xl:border-l xl:border-surface-200 dark:xl:border-surface-700 xl:pl-4">
            <div class="flex items-center gap-2 text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                <i class="pi pi-file-edit text-sky-600"></i>
                <span>Notas Institucionales de Respuesta (CITE)</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- 1. RESPUESTA A SOLICITUD DE COTIZACIÓN POR ARRENDAMIENTO -->
                <div
                    v-if="docRespuestaArrendamiento"
                    class="p-3.5 rounded-xl bg-white dark:bg-surface-800 border border-sky-200 dark:border-sky-800/60 shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm"
                >
                    <!-- Encabezado de la Tarjeta -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div
                                :class="[
                                    'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                                    esFirmado(docRespuestaArrendamiento)
                                        ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400'
                                        : 'bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400'
                                ]"
                            >
                                <i :class="['text-base', esFirmado(docRespuestaArrendamiento) ? 'pi pi-lock' : 'pi pi-file-pdf']" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                    Respuesta Arrendamiento
                                </p>
                                <p class="text-[11px] text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                    CITE: <b class="text-sky-700 dark:text-sky-300">{{ docRespuestaArrendamiento.cite }}</b> · {{ formatDateShort(docRespuestaArrendamiento.fecha) }}
                                </p>
                            </div>
                        </div>
                        <Tag
                            v-if="esFirmado(docRespuestaArrendamiento)"
                            value="Firmado"
                            severity="success"
                            icon="pi pi-check-circle"
                            class="text-xs px-2 py-0.5 shrink-0"
                        />
                        <Tag
                            v-else
                            value="Pendiente Firma"
                            severity="warn"
                            class="text-xs px-2 py-0.5 shrink-0"
                        />
                    </div>

                    <!-- Previsualización Nativa del PDF Firmado o Zona Pendiente -->
                    <div
                        v-if="esFirmado(docRespuestaArrendamiento) && docRespuestaArrendamiento.pdf_firmado_path"
                        class="relative group rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]"
                    >
                        <iframe
                            :src="getStorageUrl(docRespuestaArrendamiento.pdf_firmado_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                            class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                            loading="lazy"
                        />
                        <div
                            class="absolute inset-0 cursor-pointer"
                            title="Click para ver documento firmado en pantalla completa"
                            @click="$emit('ver-pdf', {
                                titulo: 'Respuesta Arrendamiento (FIRMADO)',
                                subtitulo: 'CITE: ' + (docRespuestaArrendamiento.cite || 'S/N'),
                                path: docRespuestaArrendamiento.pdf_firmado_path
                            })"
                        />
                        <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                            <span class="text-xs text-white font-bold truncate max-w-[50%]">
                                CITE: {{ docRespuestaArrendamiento.cite }}
                            </span>
                            <span class="text-xs text-emerald-300 font-bold flex items-center gap-1 shrink-0">
                                <i class="pi pi-search-plus text-xs" /> Click en la imagen para ampliar
                            </span>
                        </div>
                    </div>

                    <div
                        v-else
                        class="relative group rounded-xl overflow-hidden border-2 border-sky-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]"
                    >
                        <iframe
                            v-if="respArrPreviewBlobUrl"
                            :src="respArrPreviewBlobUrl + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                            class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                            loading="lazy"
                        />
                        <div v-else class="flex flex-col items-center justify-center w-full h-[150px] p-3 text-center gap-2">
                            <i :class="cargandoMiniaturaArr ? 'pi pi-spin pi-spinner text-sky-500' : 'pi pi-file-pdf text-sky-500'" class="text-2xl"></i>
                            <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">
                                {{ cargandoMiniaturaArr ? 'Generando vista previa...' : 'Documento oficial emitido (CITE: ' + docRespuestaArrendamiento.cite + ')' }}
                            </span>
                        </div>
                        <div
                            class="absolute inset-0 cursor-pointer"
                            title="Click para ver documento sin firmar en pantalla completa"
                            @click="verPdfSinFirmar(docRespuestaArrendamiento, 'Respuesta a Solicitud de Cotización por Arrendamiento')"
                        />
                        <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                            <span class="text-xs text-white font-bold truncate max-w-[55%]">
                                CITE: {{ docRespuestaArrendamiento.cite }} · Pendiente firma
                            </span>
                            <span class="text-xs text-sky-300 font-bold flex items-center gap-1 shrink-0">
                                <i class="pi pi-search-plus text-xs" /> Click para ampliar
                            </span>
                        </div>
                    </div>

                    <!-- Botonera de Acciones -->
                    <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                        <template v-if="esFirmado(docRespuestaArrendamiento)">
                            <Button
                                label="Ver Firmado"
                                icon="pi pi-verified"
                                severity="success"
                                class="!py-1.5 !px-3 text-xs font-semibold flex-1 shadow-xs"
                                @click="$emit('ver-pdf', {
                                    titulo: 'Respuesta Arrendamiento (FIRMADO)',
                                    subtitulo: 'CITE: ' + (docRespuestaArrendamiento.cite || 'S/N'),
                                    path: docRespuestaArrendamiento.pdf_firmado_path
                                })"
                            />
                            <Button
                                label="Original"
                                icon="pi pi-eye"
                                severity="secondary"
                                outlined
                                :loading="cargandoPdfId === docRespuestaArrendamiento.id"
                                class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0"
                                title="Ver documento original sin firmar"
                                @click="verPdfSinFirmar(docRespuestaArrendamiento, 'Respuesta Arrendamiento (Original Sin Firmar)')"
                            />
                            <a
                                v-if="docRespuestaArrendamiento.pdf_firmado_path"
                                :href="getStorageUrl(docRespuestaArrendamiento.pdf_firmado_path)"
                                target="_blank"
                                download
                                class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold shrink-0 flex items-center justify-center no-underline"
                                title="Descargar PDF firmado"
                            >
                                <i class="pi pi-download text-xs" />
                            </a>
                        </template>

                        <template v-else>
                            <Button
                                label="Ver / Imprimir"
                                icon="pi pi-print"
                                severity="secondary"
                                outlined
                                :loading="cargandoPdfId === docRespuestaArrendamiento.id"
                                class="!py-1.5 !px-2.5 text-xs font-semibold flex-1"
                                title="Ver documento completo sin firmar"
                                @click="verPdfSinFirmar(docRespuestaArrendamiento, 'Respuesta a Solicitud de Cotización por Arrendamiento')"
                            />
                            <Button
                                v-if="canEditar"
                                label="Subir Firmado"
                                icon="pi pi-upload"
                                severity="success"
                                outlined
                                class="!py-1.5 !px-2.5 text-xs font-semibold flex-1"
                                title="Subir PDF escaneado con firmas (bloquea edición)"
                                @click="$emit('abrir-subir-firmado', { tipo: 'respuesta-arrendamiento', doc: docRespuestaArrendamiento })"
                            />
                            <Button
                                icon="pi pi-download"
                                severity="secondary"
                                outlined
                                :loading="descargandoDocId === docRespuestaArrendamiento.id"
                                class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0"
                                title="Descargar PDF sin firmar"
                                @click="descargarPdfSinFirmar(docRespuestaArrendamiento, 'Respuesta_Arrendamiento')"
                            />
                            <Button
                                v-if="canEditar"
                                icon="pi pi-pencil"
                                severity="secondary"
                                text
                                class="!py-1.5 !px-2 text-xs shrink-0"
                                title="Editar documento"
                                @click="$emit('abrir-respuesta-arrendamiento')"
                            />
                        </template>
                    </div>
                </div>

                <!-- Caso: Pendiente de generar docRespuestaArrendamiento -->
                <div
                    v-else
                    class="p-3.5 rounded-xl bg-white dark:bg-surface-800 border border-dashed border-surface-300 dark:border-surface-700 shadow-xs flex flex-col justify-between gap-3"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <i class="pi pi-exclamation-circle text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                    Respuesta Arrendamiento
                                </p>
                                <p class="text-[11px] text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                    Nota oficial CITE pendiente
                                </p>
                            </div>
                        </div>
                        <Tag value="Pendiente" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                    </div>

                    <div class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-dashed border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-800/40 p-3 text-center gap-2">
                        <i class="pi pi-file-edit text-2xl text-amber-500"></i>
                        <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Nota oficial CITE pendiente de emisión</span>
                        <span class="text-[11px] text-surface-400">Requerida para confirmar la reserva</span>
                    </div>

                    <div v-if="canEditar" class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                        <Button
                            label="Generar Documento"
                            icon="pi pi-file-edit"
                            severity="primary"
                            class="!py-1.5 !px-3 text-xs font-bold flex-1"
                            @click="$emit('abrir-respuesta-arrendamiento')"
                        />
                    </div>
                </div>

                <!-- 2. RESPUESTA A SOLICITUD DE COTIZACIÓN SERVICIOS ADICIONALES -->
                <div
                    v-if="docRespuestaServicios"
                    class="p-3.5 rounded-xl bg-white dark:bg-surface-800 border border-indigo-200 dark:border-indigo-800/60 shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm"
                >
                    <!-- Encabezado de la Tarjeta -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div
                                :class="[
                                    'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                                    esFirmado(docRespuestaServicios)
                                        ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400'
                                        : 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400'
                                ]"
                            >
                                <i :class="['text-base', esFirmado(docRespuestaServicios) ? 'pi pi-lock' : 'pi pi-file-pdf']" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                    Respuesta Servicios Adicionales
                                </p>
                                <p class="text-[11px] text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                    CITE: <b class="text-indigo-700 dark:text-indigo-300">{{ docRespuestaServicios.cite }}</b> · {{ formatDateShort(docRespuestaServicios.fecha) }}
                                </p>
                            </div>
                        </div>
                        <Tag
                            v-if="esFirmado(docRespuestaServicios)"
                            value="Firmado"
                            severity="success"
                            icon="pi pi-check-circle"
                            class="text-xs px-2 py-0.5 shrink-0"
                        />
                        <Tag
                            v-else
                            value="Pendiente Firma"
                            severity="warn"
                            class="text-xs px-2 py-0.5 shrink-0"
                        />
                    </div>

                    <!-- Previsualización Nativa del PDF Firmado o Zona Pendiente -->
                    <div
                        v-if="esFirmado(docRespuestaServicios) && docRespuestaServicios.pdf_firmado_path"
                        class="relative group rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]"
                    >
                        <iframe
                            :src="getStorageUrl(docRespuestaServicios.pdf_firmado_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                            class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                            loading="lazy"
                        />
                        <div
                            class="absolute inset-0 cursor-pointer"
                            title="Click para ver documento firmado en pantalla completa"
                            @click="$emit('ver-pdf', {
                                titulo: 'Respuesta Servicios Adicionales (FIRMADO)',
                                subtitulo: 'CITE: ' + (docRespuestaServicios.cite || 'S/N'),
                                path: docRespuestaServicios.pdf_firmado_path
                            })"
                        />
                        <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                            <span class="text-xs text-white font-bold truncate max-w-[50%]">
                                CITE: {{ docRespuestaServicios.cite }}
                            </span>
                            <span class="text-xs text-emerald-300 font-bold flex items-center gap-1 shrink-0">
                                <i class="pi pi-search-plus text-xs" /> Click en la imagen para ampliar
                            </span>
                        </div>
                    </div>

                    <div
                        v-else
                        class="relative group rounded-xl overflow-hidden border-2 border-indigo-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]"
                    >
                        <iframe
                            v-if="respServPreviewBlobUrl"
                            :src="respServPreviewBlobUrl + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                            class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                            loading="lazy"
                        />
                        <div v-else class="flex flex-col items-center justify-center w-full h-[150px] p-3 text-center gap-2">
                            <i :class="cargandoMiniaturaServ ? 'pi pi-spin pi-spinner text-indigo-500' : 'pi pi-file-pdf text-indigo-500'" class="text-2xl"></i>
                            <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">
                                {{ cargandoMiniaturaServ ? 'Generando vista previa...' : 'Documento oficial emitido (CITE: ' + docRespuestaServicios.cite + ')' }}
                            </span>
                        </div>
                        <div
                            class="absolute inset-0 cursor-pointer"
                            title="Click para ver documento sin firmar en pantalla completa"
                            @click="verPdfSinFirmar(docRespuestaServicios, 'Respuesta a Solicitud de Cotización Servicios Adicionales')"
                        />
                        <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                            <span class="text-xs text-white font-bold truncate max-w-[55%]">
                                CITE: {{ docRespuestaServicios.cite }} · Pendiente firma
                            </span>
                            <span class="text-xs text-indigo-300 font-bold flex items-center gap-1 shrink-0">
                                <i class="pi pi-search-plus text-xs" /> Click para ampliar
                            </span>
                        </div>
                    </div>

                    <!-- Botonera de Acciones -->
                    <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                        <template v-if="esFirmado(docRespuestaServicios)">
                            <Button
                                label="Ver Firmado"
                                icon="pi pi-verified"
                                severity="success"
                                class="!py-1.5 !px-3 text-xs font-semibold flex-1 shadow-xs"
                                @click="$emit('ver-pdf', {
                                    titulo: 'Respuesta Servicios Adicionales (FIRMADO)',
                                    subtitulo: 'CITE: ' + (docRespuestaServicios.cite || 'S/N'),
                                    path: docRespuestaServicios.pdf_firmado_path
                                })"
                            />
                            <Button
                                label="Original"
                                icon="pi pi-eye"
                                severity="secondary"
                                outlined
                                :loading="cargandoPdfId === docRespuestaServicios.id"
                                class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0"
                                title="Ver documento original sin firmar"
                                @click="verPdfSinFirmar(docRespuestaServicios, 'Respuesta Servicios Adicionales (Original Sin Firmar)')"
                            />
                            <a
                                v-if="docRespuestaServicios.pdf_firmado_path"
                                :href="getStorageUrl(docRespuestaServicios.pdf_firmado_path)"
                                target="_blank"
                                download
                                class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold shrink-0 flex items-center justify-center no-underline"
                                title="Descargar PDF firmado"
                            >
                                <i class="pi pi-download text-xs" />
                            </a>
                        </template>

                        <template v-else>
                            <Button
                                label="Ver / Imprimir"
                                icon="pi pi-print"
                                severity="secondary"
                                outlined
                                :loading="cargandoPdfId === docRespuestaServicios.id"
                                class="!py-1.5 !px-2.5 text-xs font-semibold flex-1"
                                title="Ver documento completo sin firmar"
                                @click="verPdfSinFirmar(docRespuestaServicios, 'Respuesta a Solicitud de Cotización Servicios Adicionales')"
                            />
                            <Button
                                v-if="canEditar"
                                label="Subir Firmado"
                                icon="pi pi-upload"
                                severity="success"
                                outlined
                                class="!py-1.5 !px-2.5 text-xs font-semibold flex-1"
                                title="Subir PDF escaneado con firmas (bloquea edición)"
                                @click="$emit('abrir-subir-firmado', { tipo: 'respuesta-servicios-adicionales', doc: docRespuestaServicios })"
                            />
                            <Button
                                icon="pi pi-download"
                                severity="secondary"
                                outlined
                                :loading="descargandoDocId === docRespuestaServicios.id"
                                class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0"
                                title="Descargar PDF sin firmar"
                                @click="descargarPdfSinFirmar(docRespuestaServicios, 'Respuesta_Servicios_Adicionales')"
                            />
                            <Button
                                v-if="canEditar"
                                icon="pi pi-pencil"
                                severity="secondary"
                                text
                                class="!py-1.5 !px-2 text-xs shrink-0"
                                title="Editar documento"
                                @click="$emit('abrir-respuesta-servicios')"
                            />
                        </template>
                    </div>
                </div>

                <!-- Caso: Pendiente de generar docRespuestaServicios y cotización tiene servicios -->
                <div
                    v-else-if="tieneServicios"
                    class="p-3.5 rounded-xl bg-white dark:bg-surface-800 border border-dashed border-surface-300 dark:border-surface-700 shadow-xs flex flex-col justify-between gap-3"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                <i class="pi pi-file-plus text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                    Respuesta Servicios Adicionales
                                </p>
                                <p class="text-[11px] text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                    Nota oficial CITE pendiente
                                </p>
                            </div>
                        </div>
                        <Tag value="Pendiente" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                    </div>

                    <div class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-dashed border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-800/40 p-3 text-center gap-2">
                        <i class="pi pi-file-plus text-2xl text-indigo-500"></i>
                        <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Nota oficial CITE pendiente de emisión</span>
                        <span class="text-[11px] text-surface-400">Requerida para confirmar servicios</span>
                    </div>

                    <div v-if="canEditar" class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                        <Button
                            label="Generar Documento"
                            icon="pi pi-file-edit"
                            severity="primary"
                            class="!py-1.5 !px-3 text-xs font-bold flex-1"
                            @click="$emit('abrir-respuesta-servicios')"
                        />
                    </div>
                </div>
            </div>
        </div>

        </div>

        <!-- COMPROBANTES Y RESPALDOS DE CONFIRMACIÓN DE RESERVA (PASO 2) -->
        <div v-if="pagoInicial || pagoGarantia || respaldoInicial || docEmisionFactura"
            class="pt-3 border-t border-surface-200 dark:border-surface-700 space-y-2.5">
            <div
                class="flex items-center gap-2 text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                <i class="pi pi-verified text-emerald-600"></i>
                <span>Respaldo y Comprobante de Confirmación de Reserva</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                <!-- 1. Boucher del Depósito (Imagen con PrimeVue Image preview) -->
                <div v-if="pagoInicial"
                    class="p-3.5 rounded-xl bg-white dark:bg-surface-800 border border-emerald-200 dark:border-emerald-800/60 shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div
                                class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <i class="pi pi-wallet text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                    Boucher de Depósito ({{ porcentajePagoInicial }}%)
                                </p>
                                <p class="text-[11px] text-surface-500 dark:text-surface-400 m-0 truncate mt-0.5">
                                    {{ pagoInicial.banco?.nombre || 'Banco' }} · N° {{ pagoInicial.nro_comprobante }} ·
                                    <b class="text-emerald-600 dark:text-emerald-400">Bs {{ formatMoney(pagoInicial.monto_pagado) }}</b>
                                </p>
                            </div>
                        </div>
                        <Tag
                            :value="pagoInicial.estado === 'verificado' ? 'Validado' : (pagoInicial.estado === 'rechazado' ? 'Rechazado' : 'Por Validar (UAF)')"
                            :severity="pagoInicial.estado === 'verificado' ? 'success' : (pagoInicial.estado === 'rechazado' ? 'danger' : 'warn')"
                            :icon="pagoInicial.estado === 'verificado' ? 'pi pi-check-circle' : (pagoInicial.estado === 'rechazado' ? 'pi pi-times-circle' : 'pi pi-clock')"
                            class="text-xs px-2 py-0.5 shrink-0"
                        />
                    </div>

                    <!-- Miniatura interactiva idéntica al modal de confirmación -->
                    <div v-if="pagoInicial.boucher_path"
                        class="relative group rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-50 dark:bg-surface-900 shadow-xs h-[150px]">
                        <Image :src="getStorageUrl(pagoInicial.boucher_path)" preview
                            class="w-full h-[150px] object-cover block"
                            imageClass="w-full h-[150px] object-cover rounded-xl cursor-pointer" />
                        <div
                            class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                            <span class="text-xs text-white font-bold truncate">
                                Depósito: {{ formatDateShort(pagoInicial.fecha_deposito) }}
                            </span>
                            <span class="text-xs text-emerald-300 font-bold flex items-center gap-1 shrink-0">
                                <i class="pi pi-search-plus text-xs"></i> Click en la imagen para ampliar
                            </span>
                        </div>
                    </div>

                    <!-- Auditoría de validación UAF -->
                    <div
                        v-if="pagoInicial.estado === 'verificado' && (pagoInicial.verificado_por || pagoInicial.fecha_verificacion)"
                        class="text-[11px] text-emerald-700 dark:text-emerald-300 bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/50 rounded-lg px-2.5 py-1 flex items-center gap-1.5"
                    >
                        <i class="pi pi-verified text-xs shrink-0"></i>
                        <span class="truncate">
                            Validado por <b>{{ pagoInicial.verificado_por?.name || 'UAF' }}</b>
                            <template v-if="pagoInicial.fecha_verificacion"> · {{ formatDateTime(pagoInicial.fecha_verificacion) }}</template>
                        </span>
                    </div>

                    <!-- Botonera de acciones -->
                    <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                        <Button
                            v-if="cotizacion?.paso >= 2 && pagoInicial.estado === 'pendiente' && puedeValidarPago"
                            label="Validar Voucher (UAF)"
                            icon="pi pi-check"
                            severity="success"
                            :loading="validandoPago"
                            class="!py-1.5 !px-3 text-xs font-semibold flex-1 shadow-xs"
                            title="Aprobar y verificar comprobante bancario en Tesorería"
                            @click="validarPago(pagoInicial, 'Anticipo')"
                        />
                        <Button
                            v-else-if="cotizacion?.paso === 2 && pagoInicial.estado === 'verificado' && puedeValidarPago"
                            label="Desvalidar"
                            icon="pi pi-undo"
                            severity="warning"
                            outlined
                            :loading="validandoPago"
                            class="!py-1.5 !px-2.5 text-xs font-semibold flex-1"
                            title="Revertir validación del boucher antes de devolver a Comercial"
                            @click="desvalidarPago(pagoInicial, 'Anticipo')"
                        />
                        <a
                            v-if="pagoInicial.boucher_path"
                            :href="getStorageUrl(pagoInicial.boucher_path)"
                            target="_blank"
                            download
                            :class="[
                                'p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold flex items-center justify-center no-underline',
                                cotizacion?.paso >= 2 && pagoInicial.estado === 'pendiente' && puedeValidarPago ? 'shrink-0' : 'w-full gap-1.5'
                            ]"
                            title="Descargar comprobante de depósito"
                        >
                            <i class="pi pi-download text-xs" />
                            <span v-if="!(cotizacion?.paso >= 2) || pagoInicial.estado !== 'pendiente' || !puedeValidarPago">Descargar Boucher</span>
                        </a>
                    </div>
                </div>

                <!-- 2. Respaldo de Aceptación del Cliente (PDF o Imagen) -->
                <div v-if="respaldoInicial"
                    class="p-3.5 rounded-xl bg-white dark:bg-surface-800 border border-purple-200 dark:border-purple-800/60 shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div
                                class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                                <i :class="['text-base', esImagen(respaldoInicial.archivo_path) ? 'pi pi-image' : 'pi pi-file-pdf']"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                    Respaldo de Aceptación del Cliente
                                </p>
                                <p class="text-[11px] text-surface-500 dark:text-surface-400 m-0 truncate mt-0.5">
                                    Tipo: <b class="text-surface-700 dark:text-surface-200">{{ respaldoInicial.tipo_respaldo?.descripcion || respaldoInicial.tipoRespaldo?.descripcion || 'Respaldo Oficial' }}</b>
                                </p>
                            </div>
                        </div>
                        <Tag
                            :value="esImagen(respaldoInicial.archivo_path) ? 'Imagen' : 'PDF'"
                            severity="info"
                            class="text-xs px-2 py-0.5 shrink-0"
                        />
                    </div>

                    <!-- Si el respaldo subido es una imagen: usar visor <Image preview /> -->
                    <div v-if="esImagen(respaldoInicial.archivo_path)"
                        class="relative group rounded-xl overflow-hidden border-2 border-purple-500/30 bg-surface-50 dark:bg-surface-900 shadow-xs h-[150px]">
                        <Image :src="getStorageUrl(respaldoInicial.archivo_path)" preview
                            class="w-full h-[150px] object-cover block"
                            imageClass="w-full h-[150px] object-cover rounded-xl cursor-pointer" />
                        <div
                            class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                            <span class="text-xs text-white font-bold truncate max-w-[50%]">
                                {{ respaldoInicial.tipo_respaldo?.descripcion || 'Respaldo de aceptación' }}
                            </span>
                            <span class="text-xs text-purple-300 font-bold flex items-center gap-1 shrink-0">
                                <i class="pi pi-search-plus text-xs"></i> Click en la imagen para ampliar
                            </span>
                        </div>
                    </div>

                    <!-- Si el respaldo subido es un PDF: previsualización nativa idéntica con iframe -->
                    <div v-else
                        class="relative group rounded-xl overflow-hidden border-2 border-purple-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                        <iframe
                            :src="getStorageUrl(respaldoInicial.archivo_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                            class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                            loading="lazy"
                        />
                        <div
                            class="absolute inset-0 cursor-pointer"
                            title="Click para ver documento de respaldo en pantalla completa"
                            @click="$emit('ver-pdf', {
                                titulo: 'Respaldo de Aceptación del Cliente',
                                subtitulo: 'Tipo: ' + (respaldoInicial.tipo_respaldo?.descripcion || respaldoInicial.tipoRespaldo?.descripcion || 'Respaldo Oficial'),
                                path: respaldoInicial.archivo_path
                            })"
                        />
                        <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                            <span class="text-xs text-white font-bold truncate max-w-[50%]">
                                {{ respaldoInicial.tipo_respaldo?.descripcion || respaldoInicial.tipoRespaldo?.descripcion || 'Respaldo PDF' }}
                            </span>
                            <span class="text-xs text-purple-300 font-bold flex items-center gap-1 shrink-0">
                                <i class="pi pi-search-plus text-xs" /> Click en la imagen para ampliar
                            </span>
                        </div>
                    </div>

                    <!-- Botonera de acciones -->
                    <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                        <Button
                            label="Ver Respaldo PDF"
                            icon="pi pi-eye"
                            severity="secondary"
                            outlined
                            class="!py-1.5 !px-3 text-xs font-semibold flex-1"
                            @click="$emit('ver-pdf', {
                                titulo: 'Respaldo de Aceptación del Cliente',
                                subtitulo: 'Tipo: ' + (respaldoInicial.tipo_respaldo?.descripcion || respaldoInicial.tipoRespaldo?.descripcion || 'Respaldo Oficial'),
                                path: respaldoInicial.archivo_path
                            })"
                        />
                        <a
                            :href="getStorageUrl(respaldoInicial.archivo_path)"
                            target="_blank"
                            download
                            class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold shrink-0 flex items-center justify-center no-underline"
                            title="Descargar archivo de respaldo"
                        >
                            <i class="pi pi-download text-xs" />
                        </a>
                    </div>
                </div>

                <!-- 3. Boucher 2: Garantía (si fue registrada) -->
                <div v-if="pagoGarantia"
                    class="p-3.5 rounded-xl bg-white dark:bg-surface-800 border border-sky-200 dark:border-sky-800/60 shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                <i class="pi pi-shield text-base"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                    Boucher Garantía (20%)
                                </p>
                                <p class="text-[11px] text-surface-500 dark:text-surface-400 m-0 truncate mt-0.5">
                                    {{ pagoGarantia.banco?.nombre || 'Banco' }} · N° {{ pagoGarantia.nro_comprobante }} ·
                                    <b class="text-sky-600 dark:text-sky-400">Bs {{ formatMoney(pagoGarantia.monto_pagado) }}</b>
                                </p>
                            </div>
                        </div>
                        <Tag
                            :value="pagoGarantia.estado === 'verificado' ? 'Validado' : (pagoGarantia.estado === 'rechazado' ? 'Rechazado' : 'Por Validar')"
                            :severity="pagoGarantia.estado === 'verificado' ? 'success' : (pagoGarantia.estado === 'rechazado' ? 'danger' : 'warn')"
                            class="text-[10px] px-2 py-0.5 shrink-0"
                        />
                    </div>
                    <div v-if="pagoGarantia.boucher_path"
                        class="relative group rounded-xl overflow-hidden border-2 border-sky-500/30 bg-surface-50 dark:bg-surface-900 shadow-xs h-[150px]">
                        <Image :src="getStorageUrl(pagoGarantia.boucher_path)" preview
                            class="w-full h-[150px] object-cover block"
                            imageClass="w-full h-[150px] object-cover rounded-xl cursor-pointer" />
                        <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                            <span class="text-xs text-white font-bold truncate max-w-[50%]">Comp. {{ pagoGarantia.nro_comprobante }}</span>
                            <span class="text-xs text-sky-300 font-bold flex items-center gap-1 shrink-0">
                                <i class="pi pi-search-plus text-xs"></i> Ampliar
                            </span>
                        </div>
                    </div>
                    <!-- Auditoría de validación UAF -->
                    <div
                        v-if="pagoGarantia.estado === 'verificado' && (pagoGarantia.verificado_por || pagoGarantia.fecha_verificacion)"
                        class="text-[11px] text-emerald-700 dark:text-emerald-300 bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/50 rounded-lg px-2.5 py-1 flex items-center gap-1.5"
                    >
                        <i class="pi pi-verified text-xs shrink-0"></i>
                        <span class="truncate">
                            Validado por <b>{{ pagoGarantia.verificado_por?.name || 'UAF' }}</b>
                            <template v-if="pagoGarantia.fecha_verificacion"> · {{ formatDateTime(pagoGarantia.fecha_verificacion) }}</template>
                        </span>
                    </div>

                    <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                        <Button
                            v-if="cotizacion?.paso >= 2 && pagoGarantia.estado === 'pendiente' && puedeValidarPago"
                            label="Validar Voucher (UAF)"
                            icon="pi pi-check"
                            severity="success"
                            :loading="validandoPago"
                            class="!py-1.5 !px-3 text-xs font-semibold flex-1 shadow-xs"
                            title="Aprobar y verificar comprobante de garantía en Tesorería"
                            @click="validarPago(pagoGarantia, 'Garantía 20%')"
                        />
                        <Button
                            v-else-if="cotizacion?.paso === 2 && pagoGarantia.estado === 'verificado' && puedeValidarPago"
                            label="Desvalidar"
                            icon="pi pi-undo"
                            severity="warning"
                            outlined
                            :loading="validandoPago"
                            class="!py-1.5 !px-2.5 text-xs font-semibold flex-1"
                            title="Revertir validación del boucher antes de devolver a Comercial"
                            @click="desvalidarPago(pagoGarantia, 'Garantía 20%')"
                        />
                        <a
                            v-if="pagoGarantia.boucher_path"
                            :href="getStorageUrl(pagoGarantia.boucher_path)"
                            target="_blank"
                            download
                            :class="[
                                'p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-3 text-xs font-semibold flex items-center justify-center gap-1.5 no-underline',
                                cotizacion?.paso >= 2 && pagoGarantia.estado === 'pendiente' && puedeValidarPago ? 'shrink-0' : 'flex-1'
                            ]"
                        >
                            <i class="pi pi-download text-xs" />
                            <span v-if="!(cotizacion?.paso >= 2) || pagoGarantia.estado !== 'pendiente' || !puedeValidarPago">Descargar Boucher</span>
                        </a>
                    </div>
                </div>

                <!-- 4. Nota Interna: Remisión de Depósito y Emisión de Factura -->
                <div
                    class="p-3.5 rounded-xl bg-white dark:bg-surface-800 border shadow-xs flex flex-col justify-between gap-3 transition-all hover:shadow-sm"
                    :class="docEmisionFactura ? 'border-amber-200 dark:border-amber-800/60' : 'border-dashed border-surface-300 dark:border-surface-700'"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div
                                :class="[
                                    'w-8 h-8 rounded-lg flex items-center justify-center shrink-0',
                                    esFirmado(docEmisionFactura)
                                        ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400'
                                        : 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400'
                                ]"
                            >
                                <i :class="['text-base', esFirmado(docEmisionFactura) ? 'pi pi-lock' : 'pi pi-receipt']" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-surface-900 dark:text-surface-0 truncate m-0">
                                    Emisión de Factura (NI)
                                </p>
                                <p class="text-[11px] text-surface-500 dark:text-surface-400 truncate m-0 mt-0.5">
                                    <template v-if="docEmisionFactura">
                                        CITE: <b class="text-amber-700 dark:text-amber-300">{{ docEmisionFactura.cite }}</b> · {{ formatDateShort(docEmisionFactura.fecha) }}
                                    </template>
                                    <template v-else>Nota Interna a UAF</template>
                                </p>
                            </div>
                        </div>
                        <Tag v-if="esFirmado(docEmisionFactura)" value="Firmado" severity="success" icon="pi pi-check-circle" class="text-xs px-2 py-0.5 shrink-0" />
                        <Tag v-else-if="docEmisionFactura" value="Pendiente Firma" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                        <Tag v-else value="Pendiente" severity="warn" class="text-xs px-2 py-0.5 shrink-0" />
                    </div>

                    <!-- Miniatura PDF Firmado -->
                    <div v-if="esFirmado(docEmisionFactura) && docEmisionFactura?.pdf_firmado_path"
                        class="relative group rounded-xl overflow-hidden border-2 border-emerald-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                        <iframe
                            :src="getStorageUrl(docEmisionFactura.pdf_firmado_path) + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                            class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                            loading="lazy"
                        />
                        <div class="absolute inset-0 cursor-pointer" title="Click para ampliar"
                            @click="$emit('ver-pdf', { titulo: 'Emisión de Factura (FIRMADO)', subtitulo: 'CITE: ' + (docEmisionFactura.cite || 'S/N'), path: docEmisionFactura.pdf_firmado_path })" />
                        <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                            <span class="text-xs text-white font-bold truncate max-w-[55%]">CITE: {{ docEmisionFactura.cite }}</span>
                            <span class="text-xs text-emerald-300 font-bold flex items-center gap-1 shrink-0"><i class="pi pi-search-plus text-xs" /> Ampliar</span>
                        </div>
                    </div>

                    <!-- Miniatura PDF Sin Firmar -->
                    <div v-else-if="docEmisionFactura"
                        class="relative group rounded-xl overflow-hidden border-2 border-amber-500/30 bg-surface-100 dark:bg-surface-800 shadow-xs h-[150px]">
                        <iframe
                            v-if="facturaPreviewBlobUrl"
                            :src="facturaPreviewBlobUrl + '#toolbar=0&navpanes=0&scrollbar=0&view=FitH'"
                            class="w-full h-[150px] border-0 pointer-events-none select-none bg-white"
                            loading="lazy"
                        />
                        <div v-else class="flex flex-col items-center justify-center w-full h-[150px] p-3 text-center gap-2">
                            <i :class="cargandoMiniaturaFactura ? 'pi pi-spin pi-spinner text-amber-500' : 'pi pi-file-pdf text-amber-500'" class="text-2xl"></i>
                            <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">
                                {{ cargandoMiniaturaFactura ? 'Generando vista previa...' : 'CITE: ' + docEmisionFactura.cite }}
                            </span>
                        </div>
                        <div class="absolute inset-0 cursor-pointer" title="Click para ver sin firmar"
                            @click="verPdfSinFirmar(docEmisionFactura, 'Nota Interna - Emisión de Factura')" />
                        <div class="absolute bottom-0 inset-x-0 bg-black/60 px-3 py-1.5 flex items-center justify-between backdrop-blur-xs pointer-events-none">
                            <span class="text-xs text-white font-bold truncate max-w-[55%]">CITE: {{ docEmisionFactura.cite }} · Pendiente firma</span>
                            <span class="text-xs text-amber-300 font-bold flex items-center gap-1 shrink-0"><i class="pi pi-search-plus text-xs" /> Ampliar</span>
                        </div>
                    </div>

                    <!-- Estado Pendiente -->
                    <div v-else class="flex flex-col items-center justify-center w-full h-[150px] rounded-xl border-2 border-dashed border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-800/40 p-3 text-center gap-1.5">
                        <i class="pi pi-file-edit text-2xl text-amber-500"></i>
                        <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Nota Interna UAF pendiente</span>
                        <span class="text-[11px] text-surface-400">Generar con los bouchers registrados</span>
                    </div>

                    <!-- Botonera unificada -->
                    <div class="flex items-center gap-2 pt-1 border-t border-surface-100 dark:border-surface-700/60">
                        <template v-if="esFirmado(docEmisionFactura)">
                            <Button label="Ver Firmado" icon="pi pi-verified" severity="success" class="!py-1.5 !px-3 text-xs font-semibold flex-1"
                                @click="$emit('ver-pdf', { titulo: 'Emisión de Factura (FIRMADO)', subtitulo: 'CITE: ' + (docEmisionFactura.cite || 'S/N'), path: docEmisionFactura.pdf_firmado_path })" />
                            <Button label="Original" icon="pi pi-eye" severity="secondary" outlined :loading="cargandoPdfId === docEmisionFactura.id"
                                class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0" @click="verPdfSinFirmar(docEmisionFactura, 'Emisión de Factura (Original Sin Firmar)')" />
                            <a :href="getStorageUrl(docEmisionFactura.pdf_firmado_path)" target="_blank" download
                                class="p-button p-component p-button-sm p-button-outlined p-button-secondary !py-1.5 !px-2.5 text-xs font-semibold shrink-0 flex items-center justify-center no-underline" title="Descargar PDF firmado">
                                <i class="pi pi-download text-xs" />
                            </a>
                        </template>
                        <template v-else-if="docEmisionFactura">
                            <Button label="Ver / Imprimir" icon="pi pi-print" severity="secondary" outlined :loading="cargandoPdfId === docEmisionFactura.id"
                                class="!py-1.5 !px-2.5 text-xs font-semibold flex-1" @click="verPdfSinFirmar(docEmisionFactura, 'Nota Interna - Emisión de Factura')" />
                            <Button v-if="canEditarPaso2" label="Subir Firmado" icon="pi pi-upload" severity="success" outlined
                                class="!py-1.5 !px-2.5 text-xs font-semibold flex-1" @click="$emit('abrir-subir-firmado', { tipo: 'emision-factura', doc: docEmisionFactura })" />
                            <Button icon="pi pi-download" severity="secondary" outlined :loading="descargandoDocId === docEmisionFactura.id"
                                class="!py-1.5 !px-2.5 text-xs font-semibold shrink-0" title="Descargar PDF sin firmar"
                                @click="descargarPdfSinFirmar(docEmisionFactura, 'Emision_Factura')" />
                            <Button v-if="canEditarPaso2" icon="pi pi-pencil" severity="secondary" text class="!py-1.5 !px-2 text-xs shrink-0" title="Editar documento"
                                @click="$emit('abrir-emision-factura')" />
                        </template>
                        <template v-else>
                            <Button v-if="canEditarPaso2" label="Generar Documento" icon="pi pi-file-edit" severity="primary"
                                class="!py-1.5 !px-3 text-xs font-bold flex-1" @click="$emit('abrir-emision-factura')" />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useAuthStore } from '@/stores/auth';
import Swal from 'sweetalert2/dist/sweetalert2.esm.all.js';
import documentoServices from '@/services/documento.services';
import plantillaDocumentoServices from '@/services/plantillaDocumento.services';
import pagoServices from '@/services/pago.services';

const props = defineProps({
    cotizacion: {
        type: Object,
        default: null
    },
    docVerificacionHabilitacion: {
        type: Object,
        default: null
    },
    docRespuestaArrendamiento: {
        type: Object,
        default: null
    },
    docRespuestaServicios: {
        type: Object,
        default: null
    },
    docEmisionFactura: {
        type: Object,
        default: null
    },
    canEditar: {
        type: Boolean,
        default: true
    },
    canEditarPaso2: {
        type: Boolean,
        default: true
    }
});

const emit = defineEmits([
    'abrir-documentos-base',
    'abrir-respuesta-arrendamiento',
    'abrir-respuesta-servicios',
    'abrir-emision-factura',
    'abrir-subir-firmado',
    'ver-pdf',
    'pago-actualizado'
]);

const toast = useToast();
const authStore = useAuthStore();
const cargandoPdfId = ref(null);
const validandoPago = ref(false);

const puedeValidarPago = computed(() => {
    return authStore.can(['uaf.subir_c21_factura', 'uaf.ver_con_boucher', 'cotizaciones.editar', 'admin']) ||
        authStore.user?.roles?.some(r => r.name === 'Tecnico UAF' || r.name === 'Administrador') ||
        authStore.user?.es_admin;
});

const formatDateTime = (val) => {
    if (!val) return '';
    const d = new Date(val);
    if (isNaN(d.getTime())) return String(val);
    return d.toLocaleDateString('es-BO', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const validarPago = async (pago, etiqueta = 'Depósito') => {
    if (!pago?.id) return;

    const confirm = await Swal.fire({
        title: `¿Validar boucher de ${etiqueta}?`,
        html: `Comprobante <b>N° ${pago.nro_comprobante || '-'}</b> por <b>Bs ${formatMoney(pago.monto_pagado)}</b>.<br/>Se registrará tu usuario y fecha de validación en UAF.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Sí, validar boucher',
        cancelButtonText: 'Cancelar'
    });
    if (!confirm.isConfirmed) return;

    try {
        validandoPago.value = true;
        const res = await pagoServices.verificar(pago.id, { estado: 'verificado' });
        if (res.data?.pago) {
            Object.assign(pago, res.data.pago);
        } else {
            pago.estado = 'verificado';
        }
        toast.add({
            severity: 'success',
            summary: 'Depósito Validado',
            detail: 'El voucher ha sido verificado correctamente en Tesorería / UAF.',
            life: 4000
        });
        emit('pago-actualizado');
    } catch (e) {
        console.error('Error al verificar pago:', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: e.response?.data?.message || 'No se pudo verificar el depósito.',
            life: 4000
        });
    } finally {
        validandoPago.value = false;
    }
};

const desvalidarPago = async (pago, etiqueta = 'Depósito') => {
    if (!pago?.id) return;

    const confirm = await Swal.fire({
        title: `¿Revertir validación de ${etiqueta}?`,
        html: `El comprobante <b>N° ${pago.nro_comprobante || '-'}</b> volverá a estado <b>Pendiente</b> antes de devolver a Comercial.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#f59e0b',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Sí, desvalidar',
        cancelButtonText: 'Cancelar'
    });
    if (!confirm.isConfirmed) return;

    try {
        validandoPago.value = true;
        const res = await pagoServices.verificar(pago.id, { estado: 'pendiente' });
        if (res.data?.pago) {
            Object.assign(pago, res.data.pago);
        } else {
            pago.estado = 'pendiente';
        }
        toast.add({
            severity: 'info',
            summary: 'Validación Revertida',
            detail: 'El voucher volvió a estado pendiente.',
            life: 3500
        });
        emit('pago-actualizado');
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: e.response?.data?.message || 'No se pudo revertir la validación.',
            life: 4000
        });
    } finally {
        validandoPago.value = false;
    }
};

const tieneServicios = computed(() => {
    return Array.isArray(props.cotizacion?.servicios) && props.cotizacion.servicios.length > 0;
});

const pagoInicial = computed(() => {
    if (!Array.isArray(props.cotizacion?.pagos) || props.cotizacion.pagos.length === 0) return null;
    return props.cotizacion.pagos.find(p => String(p.tipo_pago || '').toUpperCase() !== 'GARANTIA') || props.cotizacion.pagos[0];
});

const pagoGarantia = computed(() => {
    if (!Array.isArray(props.cotizacion?.pagos) || props.cotizacion.pagos.length === 0) return null;
    return props.cotizacion.pagos.find(p => String(p.tipo_pago || '').toUpperCase() === 'GARANTIA') || null;
});

const porcentajePagoInicial = computed(() => {
    if (!pagoInicial.value || !props.cotizacion?.monto_total) return 20;
    const total = Number(props.cotizacion.monto_total);
    if (total <= 0) return 20;
    return Number(((Number(pagoInicial.value.monto_pagado || 0) / total) * 100).toFixed(2));
});

const respaldoInicial = computed(() => {
    if (!Array.isArray(props.cotizacion?.respaldos) || props.cotizacion.respaldos.length === 0) return null;
    return props.cotizacion.respaldos[props.cotizacion.respaldos.length - 1];
});

const getStorageUrl = (path) => {
    if (!path) return '';
    if (path.startsWith('http') || path.startsWith('blob:')) return path;
    const defaultOrigin = typeof window !== 'undefined' && window.location
        ? `http://${window.location.hostname}:8081`
        : 'http://localhost:8081';
    const baseUrl = import.meta.env.VITE_API_URL
        ? import.meta.env.VITE_API_URL.replace(/\/api\/?$/, '')
        : defaultOrigin;
    return `${baseUrl}/storage/${path.replace(/^\/+/, '')}`;
};

const esImagen = (path) => {
    if (!path) return false;
    return /\.(jpg|jpeg|png|webp|gif)$/i.test(path);
};

const formatMoney = (val) => {
    const num = Number(val || 0);
    return num.toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};


const descargandoVerifPdf = ref(false);
const verifPreviewBlobUrl = ref(null);
const respArrPreviewBlobUrl = ref(null);
const cargandoMiniaturaArr = ref(false);
const respServPreviewBlobUrl = ref(null);
const cargandoMiniaturaServ = ref(false);
const facturaPreviewBlobUrl = ref(null);
const cargandoMiniaturaFactura = ref(false);
const cargandoMiniaturaVerif = ref(false);

const verifPdfPath = computed(() => {
    return props.docVerificacionHabilitacion?.pdf_firmado_path || props.cotizacion?.verificacion_habilitacion_path || null;
});

const verifEstaFirmada = computed(() => {
    if (
        props.docVerificacionHabilitacion?.pdf_firmado_path ||
        props.docVerificacionHabilitacion?.bloqueado ||
        props.cotizacion?.verificacion_habilitacion?.bloqueado
    ) {
        return true;
    }
    if (!props.cotizacion?.verificacion_habilitacion && props.cotizacion?.verificacion_habilitacion_path) {
        return true;
    }
    return false;
});

const cargarMiniaturaVerif = async () => {
    if (verifEstaFirmada.value || !props.cotizacion?.id || !props.docVerificacionHabilitacion?.id) {
        return;
    }
    try {
        cargandoMiniaturaVerif.value = true;
        const res = await documentoServices.getDocumentoPdf(props.cotizacion.id, props.docVerificacionHabilitacion.id);
        const blob = new Blob([res.data], { type: 'application/pdf' });
        if (verifPreviewBlobUrl.value) {
            URL.revokeObjectURL(verifPreviewBlobUrl.value);
        }
        verifPreviewBlobUrl.value = URL.createObjectURL(blob);
    } catch (e) {
        console.warn('No se pudo cargar la miniatura de verificación:', e);
    } finally {
        cargandoMiniaturaVerif.value = false;
    }
};

watch(
    () => [props.cotizacion?.id, props.docVerificacionHabilitacion?.id, props.docVerificacionHabilitacion?.updated_at, verifEstaFirmada.value],
    () => {
        if (!verifEstaFirmada.value && props.docVerificacionHabilitacion?.id) {
            cargarMiniaturaVerif();
        }
    },
    { immediate: true }
);

const esFirmado = (doc) => {
    return !!(doc && (doc.bloqueado || doc.pdf_firmado_path));
};

const cargarMiniaturaDocumento = async (doc, targetUrlRef, loadingRef) => {
    if (!props.cotizacion?.id || !doc?.id || esFirmado(doc)) return;
    try {
        loadingRef.value = true;
        const res = await documentoServices.getDocumentoPdf(props.cotizacion.id, doc.id);
        const blob = new Blob([res.data], { type: 'application/pdf' });
        if (targetUrlRef.value) URL.revokeObjectURL(targetUrlRef.value);
        targetUrlRef.value = URL.createObjectURL(blob);
    } catch (e) {
        console.warn('No se pudo cargar la miniatura del documento:', e);
    } finally {
        loadingRef.value = false;
    }
};

watch(
    () => [props.cotizacion?.id, props.docRespuestaArrendamiento?.id, props.docRespuestaArrendamiento?.updated_at, esFirmado(props.docRespuestaArrendamiento)],
    () => {
        if (props.docRespuestaArrendamiento?.id && !esFirmado(props.docRespuestaArrendamiento)) {
            cargarMiniaturaDocumento(props.docRespuestaArrendamiento, respArrPreviewBlobUrl, cargandoMiniaturaArr);
        }
    },
    { immediate: true }
);

watch(
    () => [props.cotizacion?.id, props.docRespuestaServicios?.id, props.docRespuestaServicios?.updated_at, esFirmado(props.docRespuestaServicios)],
    () => {
        if (props.docRespuestaServicios?.id && !esFirmado(props.docRespuestaServicios)) {
            cargarMiniaturaDocumento(props.docRespuestaServicios, respServPreviewBlobUrl, cargandoMiniaturaServ);
        }
    },
    { immediate: true }
);

watch(
    () => [props.cotizacion?.id, props.docEmisionFactura?.id, props.docEmisionFactura?.updated_at, esFirmado(props.docEmisionFactura)],
    () => {
        if (props.docEmisionFactura?.id && !esFirmado(props.docEmisionFactura)) {
            cargarMiniaturaDocumento(props.docEmisionFactura, facturaPreviewBlobUrl, cargandoMiniaturaFactura);
        }
    },
    { immediate: true }
);

onUnmounted(() => {
    if (verifPreviewBlobUrl.value) URL.revokeObjectURL(verifPreviewBlobUrl.value);
    if (respArrPreviewBlobUrl.value) URL.revokeObjectURL(respArrPreviewBlobUrl.value);
    if (respServPreviewBlobUrl.value) URL.revokeObjectURL(respServPreviewBlobUrl.value);
    if (facturaPreviewBlobUrl.value) URL.revokeObjectURL(facturaPreviewBlobUrl.value);
});

const descargandoDocId = ref(null);

const descargarPdfSinFirmar = async (doc, prefijo) => {
    if (!props.cotizacion?.id || !doc?.id) return;
    const codigo = props.cotizacion?.codigo || props.cotizacion?.id || 'CFCHM';
    const nombreArchivo = `${prefijo}_${codigo}`.replace(/[^a-zA-Z0-9_-]/g, '_');

    try {
        descargandoDocId.value = doc.id;
        const htmlCanvas = doc?.snapshot_datos?.html_canvas;
        const res = htmlCanvas
            ? await plantillaDocumentoServices.htmlAPdf({ html: htmlCanvas, titulo: nombreArchivo })
            : await documentoServices.getDocumentoPdf(props.cotizacion.id, doc.id);

        const blob = new Blob([res.data], { type: 'application/pdf' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${nombreArchivo}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => window.URL.revokeObjectURL(url), 1000);
    } catch (e) {
        console.error('Error al descargar PDF sin firmar', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudo descargar el PDF del documento.',
            life: 4000
        });
    } finally {
        descargandoDocId.value = null;
    }
};

const descargarPdfVerificacion = async () => {
    const htmlCanvas = props.docVerificacionHabilitacion?.snapshot_datos?.html_canvas;
    const titulo = `Verificacion_Habilitacion_${props.cotizacion?.codigo || props.cotizacion?.id || 'CFCHM'}`;

    try {
        descargandoVerifPdf.value = true;
        let res;
        if (htmlCanvas) {
            res = await plantillaDocumentoServices.htmlAPdf({ html: htmlCanvas, titulo });
        } else if (props.docVerificacionHabilitacion?.id && props.cotizacion?.id) {
            res = await documentoServices.getDocumentoPdf(props.cotizacion.id, props.docVerificacionHabilitacion.id);
        } else {
            emit('abrir-verificacion-habilitacion');
            return;
        }
        const blob = new Blob([res.data], { type: 'application/pdf' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `${titulo.replace(/[^a-zA-Z0-9_-]/g, '_')}.pdf`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => window.URL.revokeObjectURL(url), 1000);
    } catch (e) {
        console.error('Error al descargar PDF de verificación', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudo descargar el PDF de verificación.',
            life: 4000
        });
    } finally {
        descargandoVerifPdf.value = false;
    }
};



const verPdfSinFirmar = async (doc, titulo) => {
    if (!props.cotizacion?.id || !doc?.id) return;
    try {
        cargandoPdfId.value = doc.id;
        const res = await documentoServices.getDocumentoPdf(props.cotizacion.id, doc.id);
        const blob = new Blob([res.data], { type: 'application/pdf' });
        const blobUrl = URL.createObjectURL(blob);
        emit('ver-pdf', {
            titulo,
            subtitulo: `CITE: ${doc.cite || 'S/N'} (Generado dinámicamente sin firmar)`,
            path: blobUrl
        });
    } catch (e) {
        console.error('Error al generar PDF sin firmar', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudo generar el PDF del documento.',
            life: 4000
        });
    } finally {
        cargandoPdfId.value = null;
    }
};

const formatDateShort = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    if (isNaN(d)) return dateStr;
    return d.toLocaleDateString('es-BO', { day: '2-digit', month: 'short', year: 'numeric' });
};
</script>



