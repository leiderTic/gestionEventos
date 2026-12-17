<template>
    <div class="px-2 md:px-4 pb-10" v-if="!loading && cotizacion">
        <!-- Navegación Superior -->
        <div class="flex items-center justify-between mb-4 mt-1">
            <router-link :to="{ name: 'cotizacion' }" class="no-underline">
                <Button
                    label="Volver a cotizaciones"
                    icon="pi pi-arrow-left"
                    text
                    size="small"
                    severity="secondary"
                    class="!text-xs font-semibold !px-2 hover:!text-primary"
                />
            </router-link>

            <!-- Acceso al Flujo de Aprobación Completo (14 Pasos) -->
            <Button
                severity="primary"
                outlined
                size="small"
                class="!text-xs font-bold shadow-2xs hover:shadow-xs transition-all cursor-pointer"
                @click="drawerVisible = true"
                title="Abrir Flujo de Aprobación Institucional"
            >
                <div class="flex items-center gap-2">
                    <i class="pi pi-list-check text-xs text-primary" />
                    <span>Flujo de Aprobación</span>
                    <span class="bg-primary/10 text-primary text-[10px] font-black px-1.5 py-0.5 rounded-full border border-primary/20">
                        Etapa {{ obtenerEstado(cotizacion).orden }}/{{ estadosStore.total }}
                    </span>
                </div>
            </Button>
        </div>

        <div class="w-full space-y-6">
                <!-- TARJETA PRINCIPAL DEL EXPEDIENTE -->
                <div class="bg-surface-0 dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-800 shadow-xs p-6 md:p-7 relative">
                    <!-- ENCABEZADO INSTITUCIONAL -->
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4 pb-5 border-b border-surface-200 dark:border-surface-800">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span class="px-2.5 py-0.5 rounded text-xs font-bold tracking-wider bg-surface-100 dark:bg-surface-800 text-surface-800 dark:text-surface-200 border border-surface-200 dark:border-surface-700">
                                    {{ cotizacion.codigo }}
                                </span>
                                <span class="text-xs text-surface-400">·</span>
                                <span class="text-xs text-surface-600 dark:text-surface-400 font-medium">
                                    Emitida el {{ formatDateShort(cotizacion.created_at || cotizacion.fecha_ini) }}
                                </span>
                                <span class="text-xs text-surface-400">·</span>
                                <span class="text-xs text-surface-600 dark:text-surface-400 font-medium flex items-center gap-1.5">
                                    <i class="pi pi-user text-xs text-surface-400"></i>
                                    {{ cotizacion.user?.name || 'Sistema' }}
                                </span>
                            </div>

                            <h1 class="text-2xl sm:text-3xl font-bold text-surface-900 dark:text-surface-0 m-0 leading-tight">
                                {{ getInstitucionNombre() }}
                            </h1>

                            <p class="text-sm text-surface-600 dark:text-surface-300 m-0 mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1">
                                <span><strong class="font-semibold text-surface-800 dark:text-surface-100">Titular:</strong> {{ getContactoNombre() }}</span>
                                <span v-if="getContactoTelefono()" class="text-surface-400">·</span>
                                <span v-if="getContactoTelefono()" class="flex items-center gap-1.5">
                                    <i class="pi pi-phone text-xs text-surface-400"></i>
                                    {{ getContactoTelefono() }}
                                </span>
                                <span v-if="getContactoEmail()" class="text-surface-400">·</span>
                                <span v-if="getContactoEmail()" class="flex items-center gap-1.5">
                                    <i class="pi pi-envelope text-xs text-surface-400"></i>
                                    {{ getContactoEmail() }}
                                </span>
                            </p>
                        </div>

                        <!-- Estado y Etapa Oficial -->
                        <div class="flex flex-col md:items-end justify-start gap-1 flex-shrink-0">
                            <Tag
                                :severity="obtenerEstado(cotizacion).severity"
                                :value="obtenerEstado(cotizacion).label"
                                class="!text-xs font-bold !px-3 !py-1"
                            />
                            <span class="text-xs text-surface-600 dark:text-surface-400 font-semibold mt-0.5">
                                {{ obtenerEstado(cotizacion).descripcion }}
                            </span>
                        </div>
                    </div>

                    <!-- BARRA DE ACCIONES EJECUTIVAS -->
                    <div class="py-4 flex flex-wrap items-center justify-between gap-3 border-b border-surface-200 dark:border-surface-800">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-surface-600 dark:text-surface-400 uppercase tracking-wider">
                                Acciones del Expediente
                            </span>
                            <Tag
                                v-if="esSoloLectura"
                                value="Supervisión · Solo Lectura"
                                severity="secondary"
                                icon="pi pi-eye"
                                class="text-[11px] px-2 py-0.5 font-bold"
                            />
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <!-- Acciones del estado Cotización -->
                            <template v-if="enEstado(cotizacion, ESTADO.COTIZACION)">
                                <Button
                                    label="Reimprimir PDF"
                                    icon="pi pi-print"
                                    size="small"
                                    severity="secondary"
                                    outlined
                                    class="font-semibold"
                                    @click="reimprimirCotizacion"
                                    :loading="printing"
                                />
                                <Button
                                    v-if="puedeGestionar"
                                    label="Gestionar Cotización"
                                    icon="pi pi-pencil"
                                    size="small"
                                    severity="secondary"
                                    outlined
                                    class="font-semibold"
                                    @click="abrirModalEdicion"
                                />
                                <span
                                    v-if="puedeConfirmarReserva"
                                    v-tooltip.bottom="tooltipConfirmarReserva"
                                    class="inline-block"
                                >
                                    <Button
                                        :label="(cotizacion.reserva || (cotizacion.pagos && cotizacion.pagos.length > 0)) ? 'Editar Reserva / Bouchers' : 'Registrar Anticipo y Reserva'"
                                        :icon="(cotizacion.reserva || (cotizacion.pagos && cotizacion.pagos.length > 0)) ? 'pi pi-pencil' : 'pi pi-check-circle'"
                                        size="small"
                                        :severity="(cotizacion.reserva || (cotizacion.pagos && cotizacion.pagos.length > 0)) ? 'secondary' : 'primary'"
                                        :outlined="Boolean(cotizacion.reserva || (cotizacion.pagos && cotizacion.pagos.length > 0))"
                                        class="font-bold shadow-xs"
                                        :disabled="!tieneDocumentosCompletosParaReserva"
                                        @click="abrirModalReserva"
                                    />
                                </span>
                                <span
                                    v-if="puedeConfirmarReserva"
                                    v-tooltip.bottom="tooltipFinalizarPaso1"
                                    class="inline-block"
                                >
                                    <Button
                                        label="Confirmar y Enviar a UAF"
                                        icon="pi pi-send"
                                        size="small"
                                        severity="success"
                                        class="font-bold shadow-xs"
                                        :disabled="!puedeFinalizarPaso1"
                                        :loading="finalizandoPaso1"
                                        @click="finalizarPaso1"
                                    />
                                </span>
                            </template>

                            <!-- Acciones para Paso >= 2 (Reserva confirmada en adelante) -->
                            <template v-else>
                                <Button
                                    v-if="puedeGestionar"
                                    label="Fechas de Ocupación"
                                    icon="pi pi-calendar"
                                    size="small"
                                    severity="secondary"
                                    outlined
                                    class="font-semibold"
                                    @click="abrirModalEdicion"
                                />
                                <Button
                                    label="Reimprimir"
                                    icon="pi pi-print"
                                    size="small"
                                    severity="secondary"
                                    outlined
                                    class="font-semibold"
                                    @click="reimprimirCotizacion"
                                    :loading="printing"
                                />
                                <Button
                                    label="Ficha de Reserva"
                                    icon="pi pi-id-card"
                                    size="small"
                                    severity="secondary"
                                    outlined
                                    class="font-semibold"
                                    @click="abrirFichaReserva"
                                />
                            </template>
                        </div>
                    </div>

                    <!-- FICHA BENTO DE METADATOS DEL EVENTO -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 py-5">
                        <div class="p-3.5 rounded-lg border border-surface-200 dark:border-surface-800 bg-surface-50/60 dark:bg-surface-800/40">
                            <span class="text-xs font-bold text-surface-600 dark:text-surface-400 uppercase tracking-wider block mb-1.5">
                                Tipo de Evento
                            </span>
                            <span class="font-bold text-surface-900 dark:text-surface-0 text-sm flex items-center gap-1.5 truncate">
                                <i class="pi pi-tag text-xs text-primary"></i>
                                {{ cotizacion.evento?.descripcion || 'No definido' }}
                            </span>
                        </div>

                        <div class="p-3.5 rounded-lg border border-surface-200 dark:border-surface-800 bg-surface-50/60 dark:bg-surface-800/40">
                            <span class="text-xs font-bold text-surface-600 dark:text-surface-400 uppercase tracking-wider block mb-1.5">
                                Período y Duración
                            </span>
                            <span class="font-bold text-surface-900 dark:text-surface-0 text-sm flex items-center gap-1.5 truncate">
                                <i class="pi pi-calendar text-xs text-primary"></i>
                                {{ formatDateShort(cotizacion.fecha_ini) }} – {{ formatDateShort(cotizacion.fecha_fin) }}
                            </span>
                            <span class="text-xs text-surface-600 dark:text-surface-400 font-medium mt-1 block">
                                {{ totalDias }} día(s) programado(s)
                            </span>
                        </div>

                        <div class="p-3.5 rounded-lg border border-surface-200 dark:border-surface-800 bg-surface-50/60 dark:bg-surface-800/40">
                            <span class="text-xs font-bold text-surface-600 dark:text-surface-400 uppercase tracking-wider block mb-1.5">
                                Espacios Cotizados
                            </span>
                            <span class="font-bold text-surface-900 dark:text-surface-0 text-sm flex items-center gap-1.5 truncate" :title="getEspaciosList()">
                                <i class="pi pi-building text-xs text-primary"></i>
                                {{ getEspaciosList() || 'Sin espacios' }}
                            </span>
                        </div>

                        <div class="p-3.5 rounded-lg border border-surface-200 dark:border-surface-800 bg-surface-50/60 dark:bg-surface-800/40">
                            <span class="text-xs font-bold text-surface-600 dark:text-surface-400 uppercase tracking-wider block mb-1.5">
                                Nombre del Evento
                            </span>
                            <span class="font-bold text-surface-900 dark:text-surface-0 text-sm block truncate" :title="cotizacion.nombre_evento || cotizacion.descripcion">
                                {{ cotizacion.nombre_evento || cotizacion.descripcion || 'Sin nombre asignado' }}
                            </span>
                            <span v-if="cotizacion.descripcion" class="text-xs text-surface-500 line-clamp-1 mt-0.5" :title="cotizacion.descripcion">
                                {{ cotizacion.descripcion }}
                            </span>
                        </div>
                    </div>

                    <!-- FASES DE OCUPACIÓN: premontaje, montaje, desmontaje y postmontaje -->
                    <div v-if="fasesExpediente.length" class="grid grid-cols-2 lg:grid-cols-4 gap-3 pb-5 -mt-2">
                        <div v-for="f in fasesExpediente" :key="f.id"
                            class="px-3.5 py-2.5 rounded-lg border border-dashed border-surface-300 dark:border-surface-700">
                            <span class="text-xs font-bold text-surface-600 dark:text-surface-400 uppercase tracking-wider block">{{ f.fase?.nombre }}</span>
                            <span class="text-sm font-semibold text-surface-900 dark:text-surface-0">
                                {{ formatDateShort(f.fecha_inicio) }}<template v-if="f.fecha_fin !== f.fecha_inicio"> – {{ formatDateShort(f.fecha_fin) }}</template>
                            </span>
                        </div>
                    </div>

                    <!-- DOCUMENTOS BASE Y NOTAS INSTITUCIONALES (PASO 1) -->
                    <SeccionDocumentosPaso1
                        :cotizacion="cotizacion"
                        :docVerificacionHabilitacion="docVerificacionHabilitacion"
                        :docRespuestaArrendamiento="docRespuestaArrendamiento"
                        :docRespuestaServicios="docRespuestaServicios"
                        :docEmisionFactura="docEmisionFactura"
                        :canEditar="puedeEditar"
                        :canEditarPaso2="puedeEditar"
                        @abrir-documentos-base="abrirModalDocumentosBase"
                        @abrir-verificacion-habilitacion="abrirModalVerificacion"
                        @abrir-respuesta-arrendamiento="abrirModalDocumento('respuesta-arrendamiento')"
                        @abrir-respuesta-servicios="abrirModalDocumento('respuesta-servicios-adicionales')"
                        @abrir-emision-factura="abrirModalEmisionFactura"
                        @abrir-subir-firmado="abrirModalSubirFirmado"
                        @ver-pdf="({ titulo, subtitulo, path }) => abrirVisorPdf(titulo, subtitulo, path)"
                        @pago-actualizado="fetchCotizacion"
                    />

                    <!-- SECCIÓN INDEPENDIENTE DE DOCUMENTOS FINANCIEROS UAF (C31 Y FACTURA) -->
                    <SeccionDocumentosUaf
                        :cotizacion="cotizacion"
                        :etapa="ESTADO.VERIFICACION_UAF"
                        @updated="fetchCotizacion"
                        @ver-pdf="({ titulo, subtitulo, path }) => abrirVisorPdf(titulo, subtitulo, path)"
                    />

                    <!-- PREPARACIÓN DEL EVENTO: ACTA DE REUNIÓN OPERATIVA -->
                    <SeccionActaReunion
                        :cotizacion="cotizacion"
                        :docActa="docActaReunion"
                        :canEditar="puedeEditarActa"
                        @abrir-acta="abrirActa"
                        @abrir-subir-firmado="abrirModalSubirFirmado"
                        @ver-pdf="({ titulo, subtitulo, path }) => abrirVisorPdf(titulo, subtitulo, path)"
                    />

                    <!-- EN ESPERA: SALDO, GARANTÍA Y SU EMISIÓN DE FACTURA (UAF los valida en Liquidación) -->
                    <SeccionEnEspera
                        :cotizacion="cotizacion"
                        :canEditar="puedeGestionarEnEspera"
                        :puedeValidar="puedeValidarLiquidacion"
                        @updated="fetchCotizacion"
                        @registrar-deposito="showModalDeposito = true"
                        @abrir-emision-factura="abrirModalEmisionFactura"
                        @abrir-subir-firmado="abrirModalSubirFirmado"
                        @ver-pdf="({ titulo, subtitulo, path }) => abrirVisorPdf(titulo, subtitulo, path)"
                    />

                    <!-- LIQUIDACIÓN: SEGUNDO C31 Y FACTURA DE UAF -->
                    <SeccionDocumentosUaf
                        :cotizacion="cotizacion"
                        :etapa="ESTADO.LIQUIDACION"
                        @updated="fetchCotizacion"
                        @ver-pdf="({ titulo, subtitulo, path }) => abrirVisorPdf(titulo, subtitulo, path)"
                    />

                    <!-- INFORME DE INICIO (se entrega en Word) -->
                    <SeccionInformeInicio
                        :cotizacion="cotizacion"
                        :docInforme="docInformeInicio"
                        :canEditar="puedeEditarInforme"
                        @abrir-informe="showModalInforme = true"
                        @abrir-subir-firmado="abrirModalSubirFirmado"
                        @ver-pdf="({ titulo, subtitulo, path }) => abrirVisorPdf(titulo, subtitulo, path)"
                        @updated="fetchCotizacion"
                    />

                    <!-- REVISIÓN LEGAL: CONTRATO ADMINISTRATIVO DE ARRENDAMIENTO -->
                    <SeccionRevisionLegal
                        :cotizacion="cotizacion"
                        @abrir-contrato="showModalContrato = true"
                        @ver-pdf="({ titulo, subtitulo, path }) => abrirVisorPdf(titulo, subtitulo, path)"
                        @updated="fetchCotizacion"
                    />

                    <!-- MONTAJE Y DESMONTAJE: documentos finales en orden -->
                    <SeccionMontajeDesmontaje
                        :cotizacion="cotizacion"
                        @abrir-documento="(documento) => { documentoMontaje = documento; showModalMontaje = true; }"
                        @abrir-subir-firmado="abrirModalSubirFirmado"
                        @abrir-acta="(datos) => { actaAmbientes = datos; showModalActaAmbientes = true; }"
                        @ver-pdf="({ titulo, subtitulo, path }) => abrirVisorPdf(titulo, subtitulo, path)"
                    />

                    <!-- DESGLOSE CONTABLE + DOCUMENTACIÓN LEGAL DEL CLIENTE (2 COLUMNAS BALANCEADAS) -->
                    <div class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                        <div class="lg:col-span-5 rounded-xl border border-surface-200 dark:border-surface-800 bg-surface-0 dark:bg-surface-900 p-4">
                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-surface-200 dark:border-surface-800 text-xs font-bold text-surface-600 dark:text-surface-400 uppercase tracking-wider">
                            <span>Concepto / Arrendamiento</span>
                            <span>Monto Total</span>
                        </div>

                        <!-- Filas de Espacios -->
                        <template v-if="cotizacion.tarifas && cotizacion.tarifas.length > 0">
                            <div
                                v-for="(tarifa, index) in cotizacion.tarifas"
                                :key="'t-' + index"
                                class="flex items-center justify-between py-2.5 border-b border-surface-100 dark:border-surface-800/80"
                            >
                                <div class="min-w-0 pr-4">
                                    <p class="font-bold text-surface-900 dark:text-surface-0 text-sm m-0 leading-snug flex items-center gap-1.5">
                                        <i class="pi pi-building text-xs text-primary"></i>
                                        <span>{{ tarifa.espacio?.nombre || 'Espacio' }}</span>
                                    </p>
                                    <p class="text-xs text-surface-600 dark:text-surface-400 font-medium m-0 mt-0.5">
                                        {{ tarifa.pivot?.dias || 0 }} día(s) × Bs {{ formatCurrency(tarifa.pivot?.precio_aplicado || 0) }}
                                        <span class="text-surface-400">({{ tarifa.evento?.descripcion || tarifa.tipo_tarifa?.nombre || 'Tarifa Oficial' }})</span>
                                    </p>
                                </div>
                                <span class="font-bold text-surface-900 dark:text-surface-0 text-sm whitespace-nowrap">
                                    Bs {{ formatCurrency(Number(tarifa.pivot?.dias || 0) * Number(tarifa.pivot?.precio_aplicado || 0)) }}
                                </span>
                            </div>
                        </template>

                        <!-- Filas de Servicios Adicionales -->
                        <template v-if="cotizacion.servicios && cotizacion.servicios.length > 0">
                            <div
                                v-for="(servicio, index) in cotizacion.servicios"
                                :key="'s-' + index"
                                class="flex items-center justify-between py-2.5 border-b border-surface-100 dark:border-surface-800/80"
                            >
                                <div class="min-w-0 pr-4">
                                    <p class="font-bold text-surface-900 dark:text-surface-0 text-sm m-0 leading-snug flex items-center gap-1.5">
                                        <i class="pi pi-box text-xs text-primary"></i>
                                        <span>{{ servicio.nombre }}</span>
                                    </p>
                                    <p class="text-xs text-surface-600 dark:text-surface-400 font-medium m-0 mt-0.5">
                                        {{ servicio.pivot?.cantidad || 1 }} {{ servicio.unidad || 'unidad(es)' }} × Bs {{ formatCurrency(servicio.pivot?.precio_aplicado || 0) }}
                                        <span v-if="servicio.pivot?.dias">× {{ servicio.pivot.dias }} día(s)</span>
                                    </p>
                                </div>
                                <span class="font-bold text-surface-900 dark:text-surface-0 text-sm whitespace-nowrap">
                                    Bs {{ formatCurrency(Number(servicio.pivot?.cantidad || 1) * Number(servicio.pivot?.precio_aplicado || 0) * Number(servicio.pivot?.dias || 1)) }}
                                </span>
                            </div>
                        </template>

                        <div v-if="(!cotizacion.tarifas || cotizacion.tarifas.length === 0) && (!cotizacion.servicios || cotizacion.servicios.length === 0)" class="py-4 text-center text-sm text-surface-500">
                            No se registran ítems cotizados.
                        </div>

                    <!-- RESUMEN FINANCIERO Y TOTAL INSTITUCIONAL -->
                    <div class="mt-6 p-4 rounded-xl bg-surface-50 dark:bg-surface-800/50 border border-surface-200 dark:border-surface-700 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                        <div class="text-xs text-surface-600 dark:text-surface-400 space-y-0.5 font-medium">
                            <p class="m-0">Todos los precios incluyen impuestos de ley vigentes (IVA / IT).</p>
                            <p class="m-0 text-xs text-surface-500">Validez sujeta a confirmación de reserva y suscripción de contrato.</p>
                        </div>

                        <div class="flex items-baseline gap-3 self-end md:self-center shrink-0">
                            <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">
                                Total Cotización
                            </span>
                            <span class="text-xl font-black text-surface-900 dark:text-surface-0 whitespace-nowrap">
                                Bs {{ formatCurrency(cotizacion.monto_total) }}
                            </span>
                        </div>
                    </div>
                        </div>

                        <!-- COLUMNA DERECHA: DOCUMENTACIÓN LEGAL REQUERIDA SEGÚN NATURALEZA JURÍDICA -->
                        <div class="lg:col-span-7 rounded-xl border border-surface-200 dark:border-surface-800 bg-surface-0 dark:bg-surface-900 p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-surface-200 dark:border-surface-800 flex-wrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                        <i class="pi pi-folder-open text-sm"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-bold text-surface-900 dark:text-surface-0 uppercase tracking-wider m-0">
                                            Documentación Legal del Cliente
                                        </h4>
                                        <p class="text-[11px] text-surface-500 m-0 mt-0.5">
                                            {{ docsLegalesData.solicitante_tipo === 'INSTITUCION' ? 'Institución:' : 'Persona:' }}
                                            <strong class="text-surface-700 dark:text-surface-200">{{ docsLegalesData.solicitante_nombre || '-' }}</strong>
                                            · {{ docsLegalesData.titulo_requisitos || 'Requisitos según naturaleza jurídica' }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <Tag :value="docsLegalesData.naturaleza_juridica || 'General'" severity="info" class="text-[11px]" />
                                    <Tag
                                        :value="`${docsLegalesData.subidos.length}/${docsLegalesData.requisitos.length}`"
                                        :severity="docsLegalesData.requisitos.length > 0 && docsLegalesData.subidos.length >= docsLegalesData.requisitos.length ? 'success' : 'warn'"
                                        class="text-[11px]"
                                    />
                                </div>
                            </div>

                            <div v-if="cargandoLegales" class="py-6 text-center text-xs text-surface-500">
                                <i class="pi pi-spin pi-spinner mr-1"></i> Cargando requisitos legales...
                            </div>

                            <div v-else class="space-y-2">
                                <div
                                    v-for="(reqItem, idx) in docsLegalesData.requisitos"
                                    :key="'card-' + (reqItem.id || idx)"
                                    class="p-2.5 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                                    :class="buscarDocLegalSubido(reqItem)
                                        ? 'border-emerald-300 dark:border-emerald-800 bg-emerald-50/40 dark:bg-emerald-950/20'
                                        : 'border-surface-200 dark:border-surface-700 bg-surface-50/50 dark:bg-surface-900/40'"
                                >
                                    <div class="flex items-start gap-2 min-w-0 flex-1">
                                        <span class="text-xs font-bold text-primary shrink-0 mt-0.5">{{ getRomano(idx) }}.</span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-surface-800 dark:text-surface-100 m-0 leading-snug">
                                                {{ reqItem.descripcion || reqItem }}
                                                <span v-if="reqItem.obligatorio === false" class="ml-1 text-[10px] font-bold text-amber-600">(Opcional)</span>
                                            </p>
                                            <span v-if="buscarDocLegalSubido(reqItem)" class="text-[11px] text-emerald-600 font-semibold block mt-0.5 truncate">
                                                <i class="pi pi-check-circle text-[10px]"></i>
                                                {{ buscarDocLegalSubido(reqItem).nombre_archivo_original || 'Archivo cargado' }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <Button
                                            v-if="buscarDocLegalSubido(reqItem)"
                                            icon="pi pi-eye"
                                            severity="secondary"
                                            outlined
                                            size="small"
                                            class="!py-1 !px-2 text-xs font-semibold"
                                            title="Ver archivo en visor modal"
                                            @click="abrirVisorPdf(
                                                typeof reqItem === 'object' ? (reqItem.nombre || reqItem.descripcion || 'Documento Legal') : 'Documento Legal',
                                                buscarDocLegalSubido(reqItem).nombre_archivo_original || 'Respaldo Legal del Cliente',
                                                buscarDocLegalSubido(reqItem).archivo_path
                                            )"
                                        />
                                        <Button
                                            v-if="puedeEditar && (!buscarDocLegalSubido(reqItem) || esPropietarioDocLegal(buscarDocLegalSubido(reqItem)))"
                                            :label="buscarDocLegalSubido(reqItem) ? 'Cambiar' : 'Subir PDF'"
                                            :icon="buscarDocLegalSubido(reqItem) ? 'pi pi-refresh' : 'pi pi-upload'"
                                            :severity="buscarDocLegalSubido(reqItem) ? 'secondary' : 'primary'"
                                            :outlined="Boolean(buscarDocLegalSubido(reqItem))"
                                            size="small"
                                            :loading="subiendoLegalIdx === idx"
                                            class="!py-1 !px-2.5 text-xs font-semibold"
                                            @click="triggerUploadLegal(idx)"
                                        />
                                        <Button
                                            v-if="puedeEditar && esPropietarioDocLegal(buscarDocLegalSubido(reqItem))"
                                            icon="pi pi-trash"
                                            severity="danger"
                                            text
                                            size="small"
                                            class="!py-1 !px-1.5"
                                            title="Eliminar archivo"
                                            @click="eliminarDocLegal(buscarDocLegalSubido(reqItem).id)"
                                        />
                                    </div>
                                </div>
                                <input type="file" ref="fileLegalInput" class="hidden" accept=".pdf,.jpg,.jpeg,.png" @change="onUploadLegalSelected" />
                            </div>
                        </div>
                    </div>

                    <!-- ESTADO DE PAGOS (desde Verificación UAF o con pagos registrados) -->
                    <div
                        v-if="alcanzoEstado(cotizacion, ESTADO.VERIFICACION_UAF) || (cotizacion.pagos && cotizacion.pagos.length > 0)"
                        class="mt-6 p-5 rounded-xl border border-surface-200 dark:border-surface-700 bg-surface-50/30 dark:bg-surface-800/20"
                    >
                        <div class="flex items-center gap-2 text-xs font-bold text-surface-700 dark:text-surface-300 mb-3 uppercase tracking-wider">
                            <i class="pi pi-credit-card text-primary"></i>
                            <span>Estado de Liquidación y Pagos</span>
                        </div>

                        <!-- Obligación desde el estado Acta: precio completo y garantía -->
                        <Message
                            v-if="resumenFinanciero.pagos_obligatorios && !resumenFinanciero.completo"
                            severity="warn"
                            icon="pi pi-exclamation-triangle"
                            class="mb-3"
                        >
                            Desde esta etapa los pagos son obligatorios: falta
                            <strong v-if="tipoPrecio.pendiente > 0">saldo Bs {{ formatCurrency(tipoPrecio.pendiente) }}</strong>
                            <span v-if="tipoPrecio.pendiente > 0 && tipoGarantia.pendiente > 0"> y </span>
                            <strong v-if="tipoGarantia.pendiente > 0">garantía Bs {{ formatCurrency(tipoGarantia.pendiente) }}</strong>
                            (límite {{ formatDateShort(fechaLimitePago) }}).
                        </Message>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <!-- Precio pagado (anticipo + saldo) -->
                            <div class="p-3.5 rounded-lg bg-surface-0 dark:bg-surface-800 border border-surface-200 dark:border-surface-700">
                                <span class="text-xs font-semibold text-surface-600 dark:text-surface-400 uppercase tracking-tight block">Precio registrado</span>
                                <p class="text-lg font-bold text-emerald-600 dark:text-emerald-400 m-0 mt-1 leading-tight">
                                    Bs {{ formatCurrency(tipoPrecio.registrado) }}
                                </p>
                                <span class="text-xs text-surface-500 mt-1 block">
                                    Validado por UAF: Bs {{ formatCurrency(tipoPrecio.verificado) }}
                                </span>
                            </div>

                            <!-- Saldo del precio -->
                            <div class="p-3.5 rounded-lg bg-surface-0 dark:bg-surface-800 border border-surface-200 dark:border-surface-700">
                                <span class="text-xs font-semibold text-surface-600 dark:text-surface-400 uppercase tracking-tight block">Saldo pendiente</span>
                                <p class="text-lg font-bold m-0 mt-1 leading-tight" :class="tipoPrecio.pendiente > 0 ? 'text-surface-900 dark:text-surface-0' : 'text-emerald-600 dark:text-emerald-400'">
                                    Bs {{ formatCurrency(tipoPrecio.pendiente) }}
                                </p>
                                <span class="text-xs text-surface-500 mt-1 block">
                                    {{ tipoPrecio.pendiente > 0 ? `Límite: ${formatDateShort(fechaLimitePago)}` : 'Precio cubierto' }}
                                </span>
                            </div>

                            <!-- Garantía (depósito independiente) -->
                            <div class="p-3.5 rounded-lg bg-surface-0 dark:bg-surface-800 border border-dashed border-surface-300 dark:border-surface-600">
                                <span class="text-xs font-semibold text-surface-600 dark:text-surface-400 uppercase tracking-tight block">Garantía {{ pctGarantia }}% · depósito aparte</span>
                                <p class="text-lg font-bold text-amber-600 dark:text-amber-400 m-0 mt-1 leading-tight">
                                    Bs {{ formatCurrency(tipoGarantia.registrado) }}
                                    <span class="text-sm font-semibold text-surface-500">/ {{ formatCurrency(tipoGarantia.monto_requerido) }}</span>
                                </p>
                                <span class="text-xs text-surface-500 mt-1 block">
                                    {{ tipoGarantia.pendiente > 0 ? `Falta Bs ${formatCurrency(tipoGarantia.pendiente)} · límite ${formatDateShort(fechaLimiteGarantia)}` : 'Garantía cubierta' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BITÁCORA COMERCIAL -->
                <BitacoraComercial
                    :gestiones="cotizacion.bitacoras_comerciales || []"
                    :saving="savingCrm"
                    :canEditar="puedeRegistrarBitacoraComercial"
                    @guardar="guardarGestionCrm"
                />

                <!-- HISTORIAL DE AUDITORÍA (Cambios en la cotización) -->
                <div
                    v-if="cotizacion.historial && cotizacion.historial.length > 0"
                    class="bg-surface-0 dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-800 shadow-xs p-6"
                >
                    <div class="flex items-center gap-2.5 pb-3.5 mb-4 border-b border-surface-200 dark:border-surface-800">
                        <i class="pi pi-history text-primary"></i>
                        <h3 class="text-sm font-bold text-surface-900 dark:text-surface-0 m-0">
                            Auditoría de Modificaciones
                        </h3>
                        <span class="text-xs bg-surface-100 dark:bg-surface-800 text-surface-600 dark:text-surface-400 px-2.5 py-0.5 rounded-full font-semibold ml-auto">
                            {{ cotizacion.historial.length }} registro(s)
                        </span>
                    </div>

                    <div class="space-y-3">
                        <div
                            v-for="(item, index) in cotizacion.historial"
                            :key="index"
                            class="p-3.5 rounded-lg border border-surface-200 dark:border-surface-700 bg-surface-50/40 dark:bg-surface-800/30 text-xs"
                        >
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="font-bold text-surface-900 dark:text-surface-0">
                                    {{ item.user?.name || 'Usuario' }}
                                </span>
                                <span class="text-[11px] text-surface-500 font-mono">
                                    {{ formatDateTime(item.created_at) }}
                                </span>
                            </div>
                            <p class="text-surface-600 dark:text-surface-300 m-0 italic">
                                "{{ item.motivo }}"
                            </p>
                        </div>
                    </div>
                </div>
            </div>

        <!-- Sidebar Drawer: Flujo de Aprobación Institucional (14 Pasos) -->
        <Drawer v-model:visible="drawerVisible" position="right" style="width: 28rem"
            class="p-0 border-l border-surface-200 dark:border-surface-800"
            :pt="{
                header: { class: 'bg-surface-900 text-surface-0 border-b border-surface-800 py-3.5 px-5' },
                content: { class: 'p-0 dark:bg-surface-900 overflow-y-auto' },
                closeButton: { class: 'text-surface-400 hover:text-surface-0 hover:bg-surface-800', style: 'right: 1.5rem; position: absolute;' }
            }">
            <template #header>
                <div class="flex items-center gap-3">
                    <div class="bg-primary/20 text-primary-300 p-2 rounded-lg flex items-center justify-center">
                        <i class="pi pi-list-check text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold m-0 leading-tight text-surface-0">Flujo de Aprobación</h2>
                        <span class="text-xs text-surface-400 font-medium">
                            {{ cotizacion.codigo }} · 14 Etapas Institucionales
                        </span>
                    </div>
                </div>
            </template>

            <div class="p-4 sm:p-5">
                <DetalleFlujoAprobacion :approvalCards="approvalCards" :inDrawer="true" />
            </div>
        </Drawer>
    </div>

    <!-- Loader -->
    <div v-else class="flex flex-col items-center justify-center py-20 h-[60vh]">
        <i class="pi pi-spinner pi-spin text-primary text-4xl mb-4"></i>
        <p class="text-surface-500 text-sm font-medium">Cargando...</p>
    </div>

    <!-- ================================================================ -->
    <!-- MODAL: Gestionar Cotización (Edición Completa)                  -->
    <!-- ================================================================ -->
    <Dialog v-model:visible="showModalEdicion" :style="{ width: '50vw', maxWidth: '750px' }"
        :breakpoints="{ '1199px': '70vw', '575px': '95vw' }" modal :closable="false" :dismissableMask="false"
        class="p-0 overflow-hidden shadow-2xl"
        :pt="{ mask: { style: 'backdrop-filter: blur(6px); background: rgba(0,0,0,0.55)' } }">

        <!-- HEADER DEL MODAL -->
        <template #header>
            <div class="flex flex-col w-full">
                <div
                    class="flex items-center justify-between w-full bg-surface-900 text-surface-0 p-3.5 pl-5 border-b border-surface-800">
                    <div class="flex items-center gap-2.5">
                        <div class="border border-surface-700 p-1.5 rounded-lg flex items-center justify-center bg-surface-800">
                            <i class="pi pi-pencil text-base text-primary"></i>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-bold text-sm leading-none">GESTIONAR COTIZACIÓN</span>
                            <span class="text-xs text-surface-400 uppercase tracking-widest mt-0.5">
                                {{ formEdit.codigo || cotizacion?.codigo || 'COT-000' }} •
                                <span class="text-surface-0 font-bold">{{ obtenerEstado(cotizacion).label }}</span>
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Button icon="pi pi-times" text rounded @click="cerrarModalEdicion"
                            class="!text-surface-400 hover:!text-surface-0 hover:bg-surface-800 w-8 h-8" />
                    </div>
                </div>
                <!-- Banner Alerta -->
                <div
                    class="px-5 py-2.5 bg-amber-50 dark:bg-amber-950/30 border-b border-amber-200 dark:border-amber-800/40">
                    <div class="flex items-start gap-2 text-amber-800 dark:text-amber-300">
                        <i class="pi pi-exclamation-triangle mt-0.5 text-sm flex-shrink-0"></i>
                        <div class="text-xs font-medium">
                            <template v-if="motivoCierre">
                                <strong>Los datos de la cotización ya no se editan</strong> porque {{ motivoCierre }}.
                                Solo puede cambiar las fechas de ocupación, hasta generar el Acta.
                            </template>
                            <template v-else><strong>Editable hasta subir o generar el primer documento.</strong> Después solo se editan las fechas de ocupación.</template>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- BODY DEL MODAL -->
        <div class="p-5 space-y-6 bg-surface-50/50 dark:bg-surface-900">

            <!-- SECCIÓN 1: DATOS DEL EVENTO -->
            <div>
                <div class="flex items-center gap-2 mb-4 pl-3 border-l-4 border-primary py-1">
                    <i class="pi pi-calendar text-primary text-base"></i>
                    <span class="font-bold text-base text-primary">Datos del Evento</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-2">
                        <label class="font-semibold text-sm text-surface-900 dark:text-surface-0">Tipo de Evento <i v-if="motivoCierre" v-tooltip.top="textoCierre" class="pi pi-lock text-xs text-surface-400 ml-1" /></label>
                        <Dropdown v-model="formEdit.tipo_evento_id" :options="tiposEvento" optionLabel="descripcion"
                            optionValue="id" placeholder="Seleccionar tipo de evento" class="w-full"
                            :disabled="!!motivoCierre" />
                    </div>
                    <div class="flex flex-col gap-2">
                        <label class="font-semibold text-sm text-surface-900 dark:text-surface-0">Nombre del Evento * <i v-if="motivoCierre" v-tooltip.top="textoCierre" class="pi pi-lock text-xs text-surface-400 ml-1" /></label>
                        <InputText v-model="formEdit.nombre_evento" :disabled="!!motivoCierre" placeholder="Ej. Feria Internacional del Libro 2026" class="w-full" maxlength="150" />
                    </div>
                    <div class="flex flex-col gap-2 md:col-span-2">
                        <label class="font-semibold text-sm text-surface-900 dark:text-surface-0">Descripción / Observaciones Técnicas <i v-if="motivoCierre" v-tooltip.top="textoCierre" class="pi pi-lock text-xs text-surface-400 ml-1" /></label>
                        <InputText v-model="formEdit.descripcion" :disabled="!!motivoCierre" placeholder="Notas de montaje, requerimientos..." class="w-full" maxlength="1000" />
                    </div>
                    <div class="flex flex-col gap-2">
                        <label class="font-semibold text-sm text-surface-900 dark:text-surface-0">Fecha Inicio <i v-if="motivoCierre" v-tooltip.top="textoCierre" class="pi pi-lock text-xs text-surface-400 ml-1" /></label>
                        <DatePicker v-model="formEdit.fecha_ini" :disabled="!!motivoCierre" showIcon fluid placeholder="dd/mm/aaaa" />
                    </div>
                    <div class="flex flex-col gap-2">
                        <label class="font-semibold text-sm text-surface-900 dark:text-surface-0">Fecha Fin <i v-if="motivoCierre" v-tooltip.top="textoCierre" class="pi pi-lock text-xs text-surface-400 ml-1" /></label>
                        <DatePicker v-model="formEdit.fecha_fin" :disabled="!!motivoCierre" showIcon fluid placeholder="dd/mm/aaaa"
                            :minDate="formEdit.fecha_ini" />
                    </div>
                </div>
                <!-- Premontaje, montaje, desmontaje y postmontaje -->
                <CampoFasesOcupacion v-model="formEdit.fases" :guardadas="cotizacion?.fases || []" :errores="erroresFasesEdit"
                    class="mt-4" @limpiar-error="limpiarErrorFaseEdit" />
            </div>

            <!-- SECCIÓN 2: ESPACIOS — Configura días por espacio -->
            <div>
                <div class="flex items-center gap-2 mb-4 pl-3 border-l-4 border-primary py-1">
                    <i class="pi pi-building text-primary text-base"></i>
                    <span class="font-bold text-base text-primary">Espacios — Configura días por
                        espacio</span>
                    <i v-if="motivoCierre" v-tooltip.top="textoCierre" class="pi pi-lock text-xs text-surface-400 ml-1" />
                </div>

                <!-- GRID ÚNICO: espacios seleccionados + disponibles -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-start">

                    <!-- Espacios Seleccionados (tarjetas con control de días, estilo Paso 2 activo) -->
                    <template v-for="(esp, idx) in formEdit.espacios" :key="'sel-' + esp.espacio_id">
                        <div
                            class="border rounded-xl overflow-hidden transition-all duration-300 relative flex flex-col border-primary-500 ring-2 ring-primary-500/20 shadow-md bg-primary-50/50 dark:bg-primary-900/10">
                            <!-- Header Tarjeta -->
                            <div class="px-4 pt-4 pb-2">
                                <div class="flex justify-between items-start mb-1 gap-2">
                                    <h3
                                        class="font-bold text-base text-surface-900 dark:text-surface-0 leading-tight flex-1">
                                        <i class="pi pi-check text-primary mr-1 text-sm"></i>
                                        {{ getEspacioNombre(esp.espacio_id) }}
                                    </h3>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <span
                                            class="text-[0.6rem] font-bold uppercase tracking-wider px-2 py-0.5 rounded border whitespace-nowrap"
                                            :style="{ backgroundColor: getBloqueColorRaw(esp.espacio_id) + '10', color: getBloqueColorRaw(esp.espacio_id), borderColor: getBloqueColorRaw(esp.espacio_id) + '40' }">
                                            {{ getBloqueLabel(esp.espacio_id) }}
                                        </span>
                                        <Button v-if="!motivoCierre" icon="pi pi-times" rounded text
                                            class="w-7 h-7 !p-0 text-red-500 hover:bg-red-100"
                                            @click="eliminarEspacioEdicion(idx)" />
                                    </div>
                                </div>
                                <div class="text-xs text-primary font-bold mb-1">
                                    Bs {{ formatCurrency(esp.precio_dia) }}/día
                                </div>
                            </div>
                            <!-- Body: control días -->
                            <div class="px-4 pb-3 border-t border-dashed border-surface pt-3">
                                <div class="flex gap-3">
                                    <div class="w-28 flex-shrink-0">
                                        <label
                                            class="text-[0.6rem] font-bold text-muted-color uppercase mb-1 block">Días
                                            Uso</label>
                                        <InputNumber v-model="esp.dias" :disabled="!!motivoCierre" showButtons :min="1"
                                            inputClass="w-full p-2 text-center font-bold text-sm"
                                            class="w-full !border-surface-200" decrementButtonIcon="pi pi-minus"
                                            incrementButtonIcon="pi pi-plus" />
                                    </div>
                                    <div class="flex-1 overflow-hidden">
                                        <label
                                            class="text-[0.6rem] font-bold text-muted-color uppercase mb-1 block">Tarifa
                                            Aplicada</label>
                                        <div
                                            class="text-xs font-bold text-primary bg-primary-50 dark:bg-primary-900/20 px-2 py-2 rounded border border-primary-200 dark:border-primary-800 truncate">
                                            <i class="pi pi-tag mr-1"></i>
                                            {{ getTarifaEventoLabel(esp.espacio_id) }}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex justify-between items-center mt-2 pt-2 border-t border-surface/50">
                                    <span class="text-xs font-bold text-surface-600 dark:text-surface-400">Total
                                        Espacio</span>
                                    <span class="font-black text-sm text-primary">
                                        Bs {{ formatCurrency((esp.precio_dia || 0) * (esp.dias || 0)) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Solo espacios NO seleccionados que se ofrecen para el tipo de evento (para agregar) -->
                    <div v-for="espacio in (motivoCierre ? [] : espaciosDisponibles.filter(e => !isEspacioInEdit(e.id) && ofreceEventoEdit(e)))"
                        :key="'avail-' + espacio.id"
                        class="border rounded-xl overflow-hidden transition-all duration-300 relative flex flex-col h-full"
                        :class="{
                            'border-red-300 dark:border-red-900/50 bg-red-50/20 dark:bg-red-950/20 opacity-90': espaciosOcupadosEditIds.includes(espacio.id),
                            'bg-surface-0 dark:bg-surface-800 border-surface-200 dark:border-surface-700 shadow-sm hover:shadow-md': !espaciosOcupadosEditIds.includes(espacio.id)
                        }">

                        <!-- Header Tarjeta -->
                        <div class="px-4 pt-4 pb-2">
                            <div class="flex justify-between items-start mb-1 gap-2">
                                <h3
                                    class="font-bold text-base text-surface-900 dark:text-surface-0 leading-tight flex-1">
                                    {{ espacio.nombre }}
                                </h3>
                                <div class="flex items-center gap-1 shrink-0">
                                    <Tag v-if="espaciosOcupadosEditIds.includes(espacio.id)" severity="danger" value="Ocupado" class="text-[0.6rem] !px-1.5 !py-0.5" />
                                    <span
                                        class="text-[0.6rem] font-bold uppercase tracking-wider px-2 py-0.5 rounded border whitespace-nowrap"
                                        :style="{ backgroundColor: getBloqueColorRaw(espacio.id) + '10', color: getBloqueColorRaw(espacio.id), borderColor: getBloqueColorRaw(espacio.id) + '40' }">
                                        {{ getBloqueLabel(espacio.id) }}
                                    </span>
                                </div>
                            </div>
                            <div class="text-xs text-surface-500 dark:text-surface-400 mb-1">
                                <span>{{ espacio.area_m2 || '-' }}m²</span>
                                <span v-if="espacio.aforo"> &bull; {{ espacio.aforo }} pax</span>
                            </div>
                            <div class="font-bold text-primary text-sm">
                                Bs {{ getSpaceMinPriceEdit(espacio.id).toLocaleString() }}/día
                            </div>
                        </div>

                        <!-- Footer Tarjeta -->
                        <div
                            class="mt-auto px-4 pb-4 pt-3 border-t border-surface border-dashed dark:border-surface-700">
                            <!-- BLOQUEADO / OCUPADO -->
                            <div v-if="espaciosOcupadosEditIds.includes(espacio.id)" class="flex flex-col gap-1.5">
                                <div class="text-[0.68rem] text-red-600 dark:text-red-400 font-medium leading-snug p-2 rounded bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900/40">
                                    <i class="pi pi-lock mr-1 font-bold"></i>
                                    {{ getInfoOcupacionEspacioEdit(espacio.id) }}
                                </div>
                                <Button label="No disponible" severity="danger" outlined disabled
                                    class="w-full text-xs font-semibold opacity-60 cursor-not-allowed !py-1.5" />
                            </div>
                            <Button v-else label="+ Agregar" severity="secondary"
                                class="w-full text-sm !bg-surface-100 dark:!bg-surface-800 border-none !text-surface-700 dark:!text-surface-300 hover:!bg-surface-200 dark:hover:!bg-surface-700"
                                @click="toggleEspacioEdicion(espacio)" />
                        </div>
                    </div>

                </div>
            </div>

            <!-- SECCIÓN 3: SERVICIOS ADICIONALES -->
            <div>
                <div class="flex items-center gap-2 mb-4 pl-3 border-l-4 border-primary py-1">
                    <i class="pi pi-briefcase text-primary text-base"></i>
                    <span class="font-bold text-base text-primary">Servicios Adicionales</span>
                    <i v-if="motivoCierre" v-tooltip.top="textoCierre" class="pi pi-lock text-xs text-surface-400 ml-1" />
                </div>

                <!-- Cabecera tabular -->
                <div
                    class="hidden md:grid grid-cols-12 gap-3 px-4 py-2 text-[0.6rem] font-bold text-surface-500 uppercase tracking-widest border-b border-surface-200 mb-1">
                    <div class="col-span-1"></div>
                    <div class="col-span-3">SERVICIO</div>
                    <div class="col-span-3 text-center">CANT.</div>
                    <div class="col-span-2 text-center">DÍAS</div>
                    <div class="col-span-3 text-right">TOTAL</div>
                </div>

                <div v-for="sv in serviciosDisponibles" :key="sv.id"
                    class="grid grid-cols-12 gap-3 items-center px-4 py-3 rounded-xl transition-all mb-1"
                    :class="isServicioInEdit(sv.id)
                        ? 'bg-green-50/50 dark:bg-green-900/10 border border-green-200 dark:border-green-800/30'
                        : 'bg-white dark:bg-surface-800 border border-surface-100 dark:border-surface-700 hover:border-surface-300 dark:hover:border-surface-600'">

                    <!-- Checkbox -->
                    <div class="col-span-1 flex justify-center">
                        <Checkbox :modelValue="isServicioInEdit(sv.id)" binary :disabled="!!motivoCierre"
                            @update:modelValue="toggleServicioEdicion(sv)" />
                    </div>

                    <!-- Nombre -->
                    <div class="col-span-3">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-sm text-surface-900 dark:text-surface-0 block leading-tight">{{ sv.nombre }}</span>
                            <template v-if="serviciosComprometidosEdit[sv.id]">
                                <Tag v-if="serviciosComprometidosEdit[sv.id].stock !== null && serviciosComprometidosEdit[sv.id].stock > 0 && serviciosComprometidosEdit[sv.id].disponible <= 0"
                                    severity="danger"
                                    class="text-[0.6rem] !py-0.5 !px-1.5 font-bold cursor-pointer"
                                    v-tooltip.top="getDetalleCompromisoServicioEdit(sv.id)">
                                    Agotado (0/{{ serviciosComprometidosEdit[sv.id].stock }})
                                </Tag>
                                <Tag v-else-if="serviciosComprometidosEdit[sv.id].total_comprometido > 0"
                                    severity="warn"
                                    class="text-[0.6rem] !py-0.5 !px-1.5 font-bold cursor-pointer"
                                    v-tooltip.top="getDetalleCompromisoServicioEdit(sv.id)">
                                    {{ serviciosComprometidosEdit[sv.id].disponible }} disp. de {{ serviciosComprometidosEdit[sv.id].stock }}
                                </Tag>
                                <Tag v-else-if="serviciosComprometidosEdit[sv.id].stock !== null && serviciosComprometidosEdit[sv.id].stock > 0"
                                    severity="success"
                                    class="text-[0.6rem] !py-0.5 !px-1.5 font-bold cursor-pointer"
                                    v-tooltip.top="getDetalleCompromisoServicioEdit(sv.id)">
                                    {{ serviciosComprometidosEdit[sv.id].stock }} disp.
                                </Tag>
                            </template>
                        </div>
                        <span class="text-[0.65rem] text-surface-400 dark:text-surface-500 italic">Bs {{
                            formatCurrency(sv.precio) }}/{{ sv.unidad }}</span>
                    </div>

                    <!-- Cantidad -->
                    <div class="col-span-3 flex justify-center">
                        <template v-if="isServicioInEdit(sv.id)">
                            <div class="w-full max-w-[100px]">
                                <InputNumber v-model="getServicioEditData(sv.id).cantidad" :disabled="!!motivoCierre" showButtons :min="1"
                                    :max="serviciosComprometidosEdit[sv.id]?.stock ? serviciosComprometidosEdit[sv.id].disponible : undefined"
                                    buttonLayout="stacked" class="w-full"
                                    inputClass="text-center font-bold text-sm w-full" decrementButtonIcon="pi pi-minus"
                                    incrementButtonIcon="pi pi-plus" />
                            </div>
                        </template>
                        <template v-else>
                            <span class="text-surface-300 text-sm block text-center">---</span>
                        </template>
                    </div>

                    <!-- Días -->
                    <div class="col-span-2 flex justify-center">
                        <template v-if="isServicioInEdit(sv.id) && !sv.porEv">
                            <div class="w-full max-w-[100px]">
                                <InputNumber v-model="getServicioEditData(sv.id).dias" :disabled="!!motivoCierre" showButtons :min="1"
                                    buttonLayout="stacked" class="w-full"
                                    inputClass="text-center font-bold text-sm w-full" decrementButtonIcon="pi pi-minus"
                                    incrementButtonIcon="pi pi-plus" />
                            </div>
                        </template>
                        <template v-else-if="isServicioInEdit(sv.id) && sv.porEv">
                            <span class="text-[0.65rem] text-orange-500 font-bold italic block text-center">Por
                                evento</span>
                        </template>
                        <template v-else>
                            <span class="text-surface-300 text-sm block text-center">---</span>
                        </template>
                    </div>

                    <!-- Total -->
                    <div class="col-span-3 text-right pr-2">
                        <template v-if="isServicioInEdit(sv.id)">
                            <span class="font-black text-sm text-primary dark:text-primary-400">
                                Bs {{ formatCurrency(calcularServicioEditSubtotal(sv)) }}
                            </span>
                        </template>
                        <template v-else>
                            <span class="text-surface-300 text-sm">---</span>
                        </template>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN 4: TOTAL Y RESUMEN -->
            <div>
                <div class="text-right mb-2">
                    <span class="text-xs text-surface-500 dark:text-surface-400 font-medium">Subtotal servicios: Bs {{
                        formatCurrency(calcularTotalServiciosEdit) }}</span>
                </div>
                <div class="bg-surface-900 text-surface-0 rounded-xl px-5 py-4 flex justify-between items-center shadow-md border border-surface-800">
                    <div>
                        <span class="text-sm font-bold text-surface-0 uppercase tracking-wider">TOTAL ACTUALIZADO</span>
                        <div class="text-xs text-surface-400 mt-0.5">Incluye espacios y servicios</div>
                    </div>
                    <span class="text-2xl font-black text-surface-0">Bs {{ formatCurrency(calcularTotalEdit) }}</span>
                </div>
            </div>

            <!-- SECCIÓN 5: MOTIVO DEL CAMBIO -->
            <div>
                <div class="flex items-center gap-2 mb-4 pl-3 border-l-4 border-primary py-1">
                    <i class="pi pi-pencil text-primary text-base"></i>
                    <span class="font-bold text-base text-primary">Motivo del Cambio <span
                            class="text-red-500">*</span></span>
                </div>
                <div
                    class="bg-orange-50 dark:bg-orange-900/10 border border-orange-200 dark:border-orange-800/30 rounded-lg p-3 mb-3">
                    <div class="flex items-start gap-2 text-sm text-orange-700 dark:text-orange-300">
                        <i class="pi pi-exclamation-triangle mt-0.5 flex-shrink-0"></i>
                        <span>Este campo es obligatorio. El motivo quedará registrado en el historial del CRM para
                            auditoría.</span>
                    </div>
                </div>
                <Textarea v-model="formEdit.motivo" rows="3" class="w-full"
                    placeholder="Ej: Cliente solicitó cambiar de salón, reducir días y agregar mobiliario adicional..."
                    :class="{ 'border-red-400': !formEdit.motivo && submittedEdit }" />
            </div>

            <!-- SECCIÓN 6: BOTÓN DE ACCIÓN PRINCIPAL -->
            <div class="pt-4 border-t border-surface-200 dark:border-surface-700">
                <Button label="Guardar versión actualizada" icon="pi pi-save" severity="primary"
                    class="w-full !py-3.5 !text-base font-bold shadow-md"
                    @click="guardarVersionEditada" :loading="savingEdit" :disabled="savingEdit" />
            </div>

        </div>
    </Dialog>

    <!-- Modal de Vista Previa PDF (Reprint) -->
    <Dialog v-model:visible="showPdfPreview" modal :showHeader="false"
        class="!p-0 !border-none !overflow-hidden max-w-[1200px]" :style="{ width: '90vw' }"
        :contentStyle="{ padding: '0' }">

        <template #default>
            <!-- Header Modal PDF -->
            <div
                class="bg-surface-900 text-surface-0 px-6 py-4 flex flex-col md:flex-row justify-between items-center gap-4 border-b border-surface-800">
                <div class="flex items-center gap-3">
                    <div class="bg-primary/20 text-primary-300 p-2 rounded-lg flex items-center justify-center">
                        <i class="pi pi-file-pdf text-xl"></i>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-bold text-base leading-none">Vista Previa del Documento</span>
                        <span class="text-xs text-surface-400 uppercase tracking-widest mt-1">Reimpresión Oficial</span>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <Button label="Imprimir / PDF" icon="pi pi-print" severity="secondary" @click="printPdfPreview"
                        class="!text-xs font-bold" />
                    <Button label="Guardar PDF" icon="pi pi-download" severity="primary" @click="downloadPdfPreview"
                        class="!text-xs font-bold" />
                    <div class="w-px h-6 bg-surface-700 mx-1"></div>
                    <Button icon="pi pi-times" text rounded @click="showPdfPreview = false"
                        class="!text-surface-400 hover:!text-surface-0 w-8 h-8" />
                </div>
            </div>

            <!-- Visor Iframe -->
            <div class="w-full h-[80vh] bg-surface-200 dark:bg-surface-950 overflow-hidden flex flex-col">
                <div class="flex-1 overflow-auto p-4 md:p-8 flex justify-center bg-surface-200 dark:bg-surface-950">
                    <iframe v-if="pdfUrl" :src="pdfUrl"
                        class="w-full max-w-[1000px] h-full border-none shadow-2xl bg-white rounded-sm"></iframe>
                    <div v-else class="flex-1 flex flex-col items-center justify-center gap-4 py-20">
                        <i class="pi pi-spin pi-spinner text-5xl text-primary"></i>
                        <p class="text-surface-600 dark:text-surface-400 font-medium text-xl">Preparando documento...
                        </p>
                    </div>
                </div>
                <!-- Footer Tip -->
                <div class="p-3 bg-surface-50 dark:bg-surface-900 border-t border-surface-200 dark:border-surface-800 text-center">
                    <span class="text-xs text-surface-600 dark:text-surface-400 flex items-center justify-center gap-2">
                        <i class="pi pi-info-circle text-primary"></i>
                        <span>Usa la opción <strong class="text-primary">Imprimir / PDF</strong>
                            para obtener una copia perfecta.</span>
                    </span>
                </div>
            </div>
        </template>
    </Dialog>

    <!-- Modal de Confirmación de Reserva / Registro de Anticipo -->
    <Dialog v-model:visible="showModalReserva" modal :showHeader="false"
        class="!p-0 !border-0 !rounded-2xl !overflow-hidden shadow-2xl max-w-[920px]"
        :style="{ width: '95vw', maxHeight: '90vh' }"
        :contentStyle="{ padding: '0', display: 'flex', flexDirection: 'column', height: '100%', maxHeight: '90vh', overflow: 'hidden' }">

        <template #default>
            <div class="flex flex-col h-full max-h-[90vh] bg-surface-0 dark:bg-surface-950 overflow-hidden">
                <!-- TOP HEADER: Premium Executive Institutional Bar -->
                <div class="shrink-0 bg-surface-900 dark:bg-surface-950 text-surface-0 px-6 py-4 flex items-center justify-between border-b border-surface-800">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-xl bg-surface-800 border border-surface-700 flex items-center justify-center text-primary shadow-inner shrink-0">
                            <i class="pi pi-check-circle text-2xl text-emerald-400"></i>
                        </div>
                        <div class="flex flex-col">
                            <div class="flex items-center gap-2.5">
                                <span class="font-bold text-base sm:text-lg leading-tight text-white uppercase tracking-wider">
                                    Registro de Anticipo y Respaldo
                                </span>
                                <span class="px-2 py-0.5 rounded text-xs font-bold bg-primary/20 text-emerald-300 border border-primary/30 font-mono">
                                    {{ cotizacion.codigo }}
                                </span>
                            </div>
                            <span class="text-xs text-surface-400 mt-1 flex flex-wrap items-center gap-2 font-medium">
                                <span class="text-surface-200 font-semibold">{{ getInstitucionNombre() }}</span>
                                <span>&bull;</span>
                                <span>{{ cotizacion.evento?.descripcion }}</span>
                                <span>&bull;</span>
                                <span class="text-surface-300 font-semibold">{{ getEspaciosList() }} ({{ totalDias }} días)</span>
                            </span>
                        </div>
                    </div>
                    <Button icon="pi pi-times" text rounded @click="showModalReserva = false"
                        class="!text-surface-400 hover:!text-white hover:bg-surface-800 w-9 h-9 transition-colors shrink-0" />
                </div>

                <!-- SCROLLABLE BODY (Only one clean scrollbar!) -->
                <div class="flex-1 min-h-0 overflow-y-auto p-6 space-y-6 bg-surface-0 dark:bg-surface-950">

                    <!-- RESUMEN FINANCIERO AUTOMÁTICO (Premium Dark Executive Card) -->
                    <div class="bg-surface-900 text-surface-0 rounded-2xl p-5 border border-surface-800 shadow-xl relative overflow-hidden">
                        <div class="absolute -right-16 -top-16 w-56 h-56 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
                        <div class="absolute -left-16 -bottom-16 w-56 h-56 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>

                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-surface-800 relative z-10">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                                    <i class="pi pi-calculator text-sm"></i>
                                </div>
                                <h3 class="uppercase tracking-wider m-0 text-xs font-bold text-surface-100">
                                    Resumen Financiero Oficial &bull; Art. 39 - 41
                                </h3>
                            </div>
                            <span class="text-xs text-surface-400 font-medium">
                                Liquidación automática según arancel
                            </span>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 relative z-10">
                            <!-- Total Cotización -->
                            <div class="bg-white/5 border border-white/10 rounded-xl p-3.5 flex flex-col justify-between text-center">
                                <span class="text-xs text-surface-400 uppercase font-bold tracking-tight">Total Cotización</span>
                                <div class="text-lg sm:text-xl font-black text-white mt-1">
                                    Bs {{ formatCurrency(subtotalReserva) }}
                                </div>
                                <span class="text-xs text-surface-400 mt-1">Subtotal liquidado</span>
                            </div>

                            <!-- Anticipo Mínimo (Destacado) -->
                            <div class="bg-emerald-500/15 border-2 border-emerald-400/40 rounded-xl p-3.5 flex flex-col justify-between text-center relative overflow-hidden">
                                <span class="text-xs text-emerald-300 uppercase font-black tracking-tight">Anticipo Mín. {{ pctAnticipo }}%</span>
                                <div class="text-xl sm:text-2xl font-black text-emerald-400 mt-0.5">
                                    Bs {{ formatCurrency(anticipoReserva) }}
                                </div>
                                <span class="text-xs text-emerald-200/80 mt-1 font-medium">Rango: {{ pctAnticipo }}% a 100%</span>
                            </div>

                            <!-- Saldo Pendiente -->
                            <div class="bg-white/5 border border-white/10 rounded-xl p-3.5 flex flex-col justify-between text-center">
                                <span class="text-xs text-surface-400 uppercase font-bold tracking-tight">Saldo ({{ porcentajeSaldoReserva }}%)</span>
                                <div class="text-lg sm:text-xl font-black text-white mt-1">
                                    Bs {{ formatCurrency(saldoReserva) }}
                                </div>
                                <span class="text-xs text-surface-400 mt-1">Hasta: {{ formatDateShort(fechaLimitePago) }}</span>
                            </div>

                            <!-- Garantía -->
                            <div class="bg-white/5 border border-white/10 rounded-xl p-3.5 flex flex-col justify-between text-center">
                                <span class="text-xs text-surface-400 uppercase font-bold tracking-tight">Garantía {{ pctGarantia }}%</span>
                                <div class="text-lg sm:text-xl font-black text-white mt-1">
                                    Bs {{ formatCurrency(garantiaReserva) }}
                                </div>
                                <span class="text-xs text-surface-400 mt-1">Depósito aparte · Fondo rotativo</span>
                            </div>
                        </div>

                        <!-- Plazo normativo de cumplimiento -->
                        <div class="flex items-center gap-2 mt-4 pt-3 border-t border-surface-800 relative z-10 text-xs text-surface-300">
                            <i class="pi pi-calendar-clock text-amber-400 text-xs"></i>
                            <span>
                                <strong class="text-white">Saldo y garantía hasta:</strong> {{ formatDateShort(fechaLimitePago) }}
                                <span class="text-surface-400 ml-1">· obligatorios al volver de UAF</span>
                            </span>
                        </div>
                    </div>

                    <!-- SECCIÓN 1: RESPALDO DE ACEPTACIÓN -->
                    <div class="border border-surface-200 dark:border-surface-800 rounded-xl p-5 bg-surface-50/50 dark:bg-surface-900/40 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-surface-200 dark:border-surface-800">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                                    1
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-surface-900 dark:text-surface-100 m-0 leading-tight">
                                        Respaldo de Aceptación del Cliente
                                    </h4>
                                    <span class="text-xs text-surface-500 font-medium">Carta formal, correo electrónico o CITE institucional</span>
                                </div>
                            </div>
                            <span class="text-xs text-surface-500 font-medium hidden sm:inline">Paso Obligatorio</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                                    Tipo de Respaldo <span class="text-red-500">*</span>
                                </label>
                                <Select v-model="formReserva.tipo_respaldo_id" :options="tiposRespaldo"
                                    optionLabel="descripcion" optionValue="id" placeholder="Selecciona el tipo..."
                                    class="w-full" :class="{ 'p-invalid': submittedReserva && !formReserva.tipo_respaldo_id }" />
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                                    Archivo del Respaldo <span class="text-red-500">*</span>
                                </label>
                                <div @click="$refs.fileRespaldo.click()"
                                    class="flex items-center justify-between h-[42px] px-3.5 border rounded-xl bg-surface-0 dark:bg-surface-800/80 hover:bg-surface-100 dark:hover:bg-surface-800 transition-colors cursor-pointer"
                                    :class="formReserva.archivo_respaldo ? 'border-primary text-primary' : 'border-surface-300 dark:border-surface-700 text-surface-600 dark:text-surface-400'">
                                    <div class="flex items-center gap-2 truncate">
                                        <i class="pi" :class="formReserva.archivo_respaldo ? 'pi-check-circle text-emerald-600' : 'pi-paperclip'"></i>
                                        <span class="text-xs font-semibold truncate">
                                            {{ formReserva.archivo_respaldo ? formReserva.archivo_respaldo.name : 'Adjuntar nota, carta o correo (PDF, JPG)' }}
                                        </span>
                                    </div>
                                    <Button label="Examinar" size="small" text class="!py-0 !px-2 !text-xs !font-bold shrink-0" />
                                </div>
                                <input type="file" ref="fileRespaldo" @change="onFileSelect($event, 'archivo_respaldo')" class="hidden" accept=".pdf,.jpg,.jpeg,.png" />
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 2: BOUCHER DEL DEPÓSITO -->
                    <div class="border border-surface-200 dark:border-surface-800 rounded-xl p-5 bg-surface-50/50 dark:bg-surface-900/40 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-surface-200 dark:border-surface-800">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                                    2
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-surface-900 dark:text-surface-100 m-0 leading-tight">
                                        Registro de Anticipo y Boucher de Depósito
                                    </h4>
                                    <span class="text-xs text-surface-500 font-medium">Mínimo {{ pctAnticipo }}% (Bs {{ formatCurrency(anticipoReserva) }}) hasta 100% (Bs {{ formatCurrency(subtotalReserva) }})</span>
                                </div>
                            </div>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-surface-100 dark:bg-surface-800 text-surface-700 dark:text-surface-300 border border-surface-200 dark:border-surface-700">
                                {{ textoCuenta(tipoPrecio) }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                            <!-- Upload Boucher -->
                            <div class="md:col-span-4 flex flex-col gap-1.5">
                                <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                                    Imagen del Boucher <span class="text-red-500">*</span>
                                </label>
                                <div v-if="boucherPreviewUrl"
                                    class="relative rounded-xl overflow-hidden border border-surface-200 dark:border-surface-700 bg-surface-0 dark:bg-surface-800 shadow-xs h-[160px] flex items-center justify-center">
                                    <Image :src="boucherPreviewUrl" preview class="w-full h-full object-cover" imageClass="w-full h-full object-cover" />
                                    <div class="absolute bottom-0 inset-x-0 bg-surface-900/80 p-2 flex items-center justify-between backdrop-blur-xs text-white">
                                        <span class="text-xs font-medium truncate px-1">{{ formReserva.archivo_boucher?.name }}</span>
                                        <Button icon="pi pi-refresh" text size="small" class="!p-1 !text-white hover:!text-primary" @click="$refs.fileBoucher.click()" />
                                    </div>
                                </div>
                                <div v-else @click="$refs.fileBoucher.click()"
                                    class="rounded-xl border-2 border-dashed border-surface-300 dark:border-surface-700 hover:border-primary/50 flex flex-col items-center justify-center gap-2 cursor-pointer transition-all h-[160px] bg-surface-0 dark:bg-surface-800/40 hover:bg-primary/5 p-4 text-center">
                                    <div class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center">
                                        <i class="pi pi-cloud-upload text-xl"></i>
                                    </div>
                                    <span class="text-xs font-bold text-surface-800 dark:text-surface-200">Subir imagen boucher</span>
                                    <span class="text-xs text-surface-500 dark:text-surface-400">JPG o PNG del depósito bancario</span>
                                </div>
                                <input type="file" ref="fileBoucher" @change="onFileSelect($event, 'archivo_boucher')" class="hidden" accept=".jpg,.jpeg,.png" />
                            </div>

                            <!-- Campos del depósito -->
                            <div class="md:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                                        Nº Comprobante <span class="text-red-500">*</span>
                                    </label>
                                    <InputText v-model="formReserva.nro_comprobante" placeholder="Ej: 203768" class="w-full" />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                                        Banco / Institución <span class="text-red-500">*</span>
                                    </label>
                                    <Select v-model="formReserva.banco_id" :options="bancos" optionLabel="nombre" optionValue="id"
                                        placeholder="Selecciona banco..." class="w-full" :class="{ 'p-invalid': submittedReserva && !formReserva.banco_id }" />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                                        Fecha de Depósito <span class="text-red-500">*</span>
                                    </label>
                                    <DatePicker v-model="formReserva.fecha_deposito" fluid iconDisplay="input" showIcon placeholder="dd/mm/aaaa" />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <div class="flex items-center justify-between">
                                        <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                                            Monto Depositado (Bs) <span class="text-red-500">*</span>
                                        </label>
                                        <span class="text-xs font-bold px-2 py-0.5 rounded-full"
                                            :class="porcentajePagadoReserva >= 20 && porcentajePagadoReserva <= 100 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-surface-200 text-surface-700'">
                                            {{ porcentajePagadoReserva }}% cubierto
                                        </span>
                                    </div>
                                    <div class="flex items-stretch rounded-xl overflow-hidden border border-surface-300 dark:border-surface-700 focus-within:ring-2 focus-within:ring-primary/20 bg-surface-0 dark:bg-surface-900 transition-all">
                                        <span class="bg-surface-100 dark:bg-surface-800 text-surface-600 dark:text-surface-300 px-3.5 flex items-center text-xs font-bold select-none border-r border-surface-300 dark:border-surface-700">
                                            Bs
                                        </span>
                                        <InputNumber v-model="formReserva.monto_deposito" class="flex-1 !border-none" :unstyled="true"
                                            inputClass="w-full px-3 py-2 border-none font-bold text-base text-surface-900 dark:text-surface-0 focus:outline-none bg-transparent"
                                            mode="decimal" :minFractionDigits="2" :maxFractionDigits="2" placeholder="0.00"
                                            @update:modelValue="verificarMonto" />
                                        <Button label="Verificar" size="small" severity="secondary" class="!rounded-none !border-0 !border-l !border-surface-300 !text-xs !font-bold !px-3"
                                            @click="verificarMonto" />
                                    </div>
                                    <span v-if="verificacionMensaje" class="text-xs font-bold"
                                        :class="verificacionEstado === 'success' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'">
                                        {{ verificacionMensaje }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECCIÓN 2C: PAGO DE GARANTÍA (OPCIONAL EN ESTA ETAPA) -->
                    <div class="border border-surface-200 dark:border-surface-800 rounded-xl p-5 bg-surface-50/50 dark:bg-surface-900/40 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-surface-200 dark:border-surface-800 flex-wrap gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-sky-500/15 text-sky-600 flex items-center justify-center font-bold text-xs">
                                    <i class="pi pi-shield text-xs"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-surface-900 dark:text-surface-100 m-0 leading-tight">
                                        Pago de Garantía ({{ pctGarantia }}% — Bs {{ formatCurrency(garantiaReserva) }})
                                    </h4>
                                    <span class="text-xs text-surface-500 font-medium">Depósito independiente del precio · opcional ahora, obligatorio al volver de UAF</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <Checkbox v-model="formReserva.incluir_garantia" binary inputId="chk_garantia_opt" />
                                <label for="chk_garantia_opt" class="text-xs font-bold text-surface-700 dark:text-surface-200 cursor-pointer">
                                    Registrar garantía ahora
                                </label>
                            </div>
                        </div>

                        <div v-if="formReserva.incluir_garantia" class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                            <div class="md:col-span-4 flex flex-col gap-1.5">
                                <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">
                                    Boucher de Garantía <span class="text-red-500">*</span>
                                </label>
                                <div @click="$refs.fileGarantia.click()"
                                    class="relative flex flex-col items-center justify-center h-[145px] border-2 border-dashed rounded-xl bg-surface-0 dark:bg-surface-900/60 hover:bg-surface-100/50 transition-all cursor-pointer overflow-hidden group"
                                    :class="formReserva.garantia_boucher ? 'border-sky-500' : 'border-surface-300 dark:border-surface-700'">
                                    <template v-if="garantiaPreviewUrl">
                                        <img :src="garantiaPreviewUrl" class="w-full h-full object-contain p-2" />
                                        <div class="absolute inset-x-0 bottom-0 bg-surface-900/80 backdrop-blur-xs text-white text-xs py-1.5 px-3 flex items-center justify-between">
                                            <span class="truncate max-w-[140px]">{{ formReserva.garantia_boucher?.name || 'Boucher cargado' }}</span>
                                            <i class="pi pi-refresh text-xs"></i>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <div class="w-10 h-10 rounded-full bg-sky-500/10 text-sky-600 flex items-center justify-center mb-2">
                                            <i class="pi pi-cloud-upload text-xl"></i>
                                        </div>
                                        <span class="text-xs font-bold text-surface-800 dark:text-surface-200">Subir imagen boucher</span>
                                        <span class="text-xs text-surface-500 dark:text-surface-400">JPG o PNG del depósito bancario</span>
                                    </template>
                                </div>
                                <input type="file" ref="fileGarantia" @change="onFileSelect($event, 'garantia_boucher')" class="hidden" accept=".jpg,.jpeg,.png" />
                            </div>
                            <div class="md:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">Nº Comprobante <span class="text-red-500">*</span></label>
                                    <InputText v-model="formReserva.garantia_comprobante" placeholder="Ej: 779612857" class="w-full" />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">Banco / Institución <span class="text-red-500">*</span></label>
                                    <Select v-model="formReserva.garantia_banco_id" :options="bancos" optionLabel="nombre" optionValue="id" placeholder="Selecciona banco..." class="w-full" />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">Fecha de Depósito <span class="text-red-500">*</span></label>
                                    <DatePicker v-model="formReserva.garantia_fecha" fluid iconDisplay="input" showIcon placeholder="dd/mm/aaaa" />
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wide">Monto Garantía (Bs) <span class="text-red-500">*</span></label>
                                    <div class="flex items-stretch rounded-xl overflow-hidden border border-surface-300 dark:border-surface-700 bg-surface-0 dark:bg-surface-900">
                                        <span class="bg-surface-100 dark:bg-surface-800 text-surface-600 dark:text-surface-300 px-3 flex items-center text-xs font-bold border-r border-surface-300 dark:border-surface-700">Bs</span>
                                        <InputNumber v-model="formReserva.garantia_monto" class="flex-1 !border-none" :unstyled="true"
                                            inputClass="w-full px-3 py-2 border-none font-bold text-base text-surface-900 dark:text-surface-0 focus:outline-none bg-transparent"
                                            mode="decimal" :minFractionDigits="2" :maxFractionDigits="2" placeholder="0.00" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- COMPROMISOS PENDIENTES SUMMARY -->
                    <div class="border border-surface-200 dark:border-surface-800 rounded-xl p-4 bg-surface-50/50 dark:bg-surface-900/40 shadow-xs">
                        <h5 class="m-0 uppercase tracking-wider flex items-center gap-2 mb-3 text-xs font-bold text-surface-800 dark:text-surface-200">
                            <i class="pi pi-briefcase text-xs text-primary"></i>
                            <span>Compromisos normativos que asume el cliente tras la confirmación:</span>
                        </h5>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-surface-700 dark:text-surface-300">
                            <div class="flex items-start gap-3 bg-surface-0 dark:bg-surface-900 p-3 rounded-xl border border-surface-200 dark:border-surface-700">
                                <i class="pi pi-calendar-check text-emerald-600 mt-0.5 text-base shrink-0"></i>
                                <div>
                                    <span class="font-bold text-surface-900 dark:text-surface-100 block">Pago de saldo ({{ porcentajeSaldoReserva }}%): Bs {{ formatCurrency(saldoReserva) }}</span>
                                    <span class="text-surface-500 text-xs block mt-1">Límite: {{ formatDateShort(fechaLimitePago) }} &bull; {{ textoCuenta(tipoPrecio) }}</span>
                                </div>
                            </div>
                            <div class="flex items-start gap-3 bg-surface-0 dark:bg-surface-900 p-3 rounded-xl border border-surface-200 dark:border-surface-700">
                                <i class="pi pi-shield text-emerald-600 mt-0.5 text-base shrink-0"></i>
                                <div>
                                    <span class="font-bold text-surface-900 dark:text-surface-100 block">Pago de garantía {{ pctGarantia }}%: Bs {{ formatCurrency(garantiaReserva) }}</span>
                                    <span class="text-surface-500 text-xs block mt-1">Límite: {{ formatDateShort(fechaLimiteGarantia) }} &bull; {{ textoCuenta(tipoGarantia) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MODAL FOOTER: Fixed at bottom with summary and actions -->
                <div class="shrink-0 px-6 py-4 border-t border-surface-200 dark:border-surface-800 bg-surface-50 dark:bg-surface-900 flex items-center justify-between">
                    <div class="text-xs text-surface-600 dark:text-surface-400 font-medium">
                        Anticipo a registrar: <strong class="text-surface-900 dark:text-surface-0 font-bold">Bs {{ formatCurrency(formReserva.monto_deposito || anticipoReserva) }}</strong>
                    </div>
                    <div class="flex items-center gap-3">
                        <Button label="Cancelar" icon="pi pi-times" severity="secondary" text
                            @click="showModalReserva = false" class="!font-bold text-xs" />
                        <Button label="Guardar Reserva y Continuar" icon="pi pi-check-circle" severity="primary"
                            class="!py-2.5 !px-5 font-bold shadow-sm rounded-xl text-xs"
                            @click="confirmarReserva" :loading="savingReserva" />
                    </div>
                </div>
            </div>
        </template>
    </Dialog>

    <!-- Modal Ficha de Reserva (PDF Oficial) -->
    <Dialog v-model:visible="showModalFichaReserva" modal :showHeader="false"
        class="!p-0 !border-none !overflow-hidden max-w-[1200px]" :style="{ width: '92vw' }"
        :contentStyle="{ padding: '0' }">
        <template #default>
            <!-- Header Modal Institucional -->
            <div class="bg-surface-900 text-surface-0 px-6 py-4 flex flex-col md:flex-row justify-between items-center gap-4 border-b border-surface-800 shadow-md">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-surface-800 border border-surface-700 flex items-center justify-center text-primary shadow-inner">
                        <i class="pi pi-file-pdf text-xl"></i>
                    </div>
                    <div class="flex flex-col">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-base sm:text-lg leading-tight text-surface-0 uppercase tracking-wider">
                                Ficha de Reserva Oficial (Art. 40)
                            </span>
                            <span class="hidden sm:inline-flex items-center text-[10px] font-bold uppercase tracking-wider bg-primary/20 text-primary border border-primary/30 px-2 py-0.5 rounded-md">
                                {{ cotizacion.reserva?.codigo || 'Confirmación' }}
                            </span>
                        </div>
                        <span class="text-xs text-surface-400 uppercase tracking-wider mt-0.5 font-medium flex items-center gap-1.5">
                            <span>EXPEDIENTE: {{ cotizacion.codigo }}</span>
                            <span>&bull;</span>
                            <span class="text-surface-200 font-semibold">{{ getInstitucionNombre() }}</span>
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <Button label="Imprimir Ficha" icon="pi pi-print" severity="secondary" @click="printFichaPdf"
                        :disabled="loadingFichaPdf || !fichaPdfUrl"
                        class="!py-2 !px-4 !font-bold shadow-sm text-xs" />
                    <Button label="Descargar PDF" icon="pi pi-download" severity="primary" @click="downloadFichaPdf"
                        :disabled="loadingFichaPdf || !fichaPdfUrl"
                        class="!py-2 !px-4 !font-bold shadow-sm text-xs" />
                    <div class="w-px h-7 bg-surface-700 mx-1"></div>
                    <Button icon="pi pi-times" text rounded @click="showModalFichaReserva = false"
                        class="!text-surface-300 hover:!text-surface-0 hover:bg-surface-800 w-9 h-9 transition-colors" />
                </div>
            </div>

            <!-- Visor Iframe del PDF Oficial -->
            <div class="w-full h-[80vh] bg-surface-200 dark:bg-surface-950 overflow-hidden flex flex-col">
                <div class="flex-1 overflow-auto p-4 md:p-6 flex justify-center bg-surface-200 dark:bg-surface-950">
                    <iframe v-if="fichaPdfUrl" id="iframe-ficha-reserva" :src="fichaPdfUrl"
                        class="w-full max-w-[1000px] h-full border-none shadow-2xl bg-white rounded-sm"></iframe>
                    <div v-else class="flex-1 flex flex-col items-center justify-center gap-4 py-20">
                        <i class="pi pi-spin pi-spinner text-5xl text-primary"></i>
                        <p class="text-surface-600 dark:text-surface-400 font-medium text-base">
                            Generando Ficha de Reserva oficial en PDF...
                        </p>
                    </div>
                </div>

                <!-- Footer Informativo -->
                <div class="p-3 bg-surface-50 dark:bg-surface-900 border-t border-surface-200 dark:border-surface-800 text-center flex flex-col sm:flex-row items-center justify-between px-6 text-xs text-surface-500">
                    <span>Documento normativo emitido conforme al Art. 40 del Reglamento de Uso de Bienes y Prestación de Servicios UCFCHM.</span>
                    <span class="font-bold text-surface-700 dark:text-surface-300 mt-1 sm:mt-0">Sistema Comercial CFCHM 2026</span>
                </div>
            </div>
        </template>
    </Dialog>

    <ModalActaReunionOperativa
        v-model:visible="showModalActa"
        :cotizacion="cotizacion"
        @saved="fetchCotizacion"
    />

    <ModalInformeInicio
        v-model:visible="showModalInforme"
        :cotizacion="cotizacion"
        @saved="fetchCotizacion"
    />

    <ModalContratoArrendamiento
        v-if="cotizacion"
        v-model:visible="showModalContrato"
        :cotizacion="cotizacion"
        :contrato="cotizacion.documentos?.find((d) => d.codigo_tipo === 'CONTRATO_ARRENDAMIENTO') || null"
        @guardado="fetchCotizacion"
    />

    <ModalDocumentoMontaje
        v-model:visible="showModalMontaje"
        :cotizacion="cotizacion"
        :documento="documentoMontaje"
        @saved="fetchCotizacion"
    />

    <ModalActaAmbientes
        v-if="cotizacion"
        v-model:visible="showModalActaAmbientes"
        :cotizacion="cotizacion"
        :tipo="actaAmbientes.tipo"
        :titulo="actaAmbientes.titulo"
        :documento="actaAmbientes.documento"
        @guardado="fetchCotizacion"
    />

    <!-- MODALES MODULARES DE DOCUMENTOS E IMPRESIÓN EN PÁGINA -->
    <ModalDocumentosBase
        v-model:visible="showModalDocumentosBase"
        :tipo="tipoDocumentoBase"
        :cotizacion="cotizacion"
        @saved="onDocumentosBaseGuardados"
    />

    <ModalVerificacionHabilitacion
            v-model:visible="showModalVerificacion"
            :cotizacion="cotizacion"
            @saved="fetchCotizacion"
        />

        <ModalEmisionFactura
        v-model:visible="showModalEmisionFactura"
        :cotizacion="cotizacion"
        @saved="fetchCotizacion"
    />

    <ModalRegistrarDeposito
        v-model:visible="showModalDeposito"
        :cotizacion="cotizacion"
        @guardado="fetchCotizacion"
    />

    <ModalRespuestaArrendamiento
        v-model:visible="showModalRespuestaArrendamiento"
        :cotizacion="cotizacion"
        :tipoDocumento="tipoDocumentoActivo"
        :docEmitido="tipoDocumentoActivo === 'respuesta-servicios-adicionales' ? docRespuestaServicios : docRespuestaArrendamiento"
        @preview-pdf="({ titulo, subtitulo, url }) => abrirVisorPdf(titulo, subtitulo, url)"
        @saved="fetchCotizacion"
    />

    <ModalSubirDocumentoFirmado
        v-model:visible="showModalSubirFirmado"
        :cotizacion="cotizacion"
        :tipoDocumento="tipoDocumentoFirmadoActivo"
        :documento="docParaFirmarActivo"
        @saved="fetchCotizacion"
    />

    <ModalVisorPdf
        v-model:visible="showModalVisorPdf"
        :titulo="visorPdfTitulo"
        :subtitulo="visorPdfSubtitulo"
        :url="visorPdfUrl"
    />
</template>

<script setup>
import { ref, onMounted, computed, reactive, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import Image from 'primevue/image';
import cotizacionServices from '@/services/cotizacion.services';
import bancoServices from '@/services/banco.services';
import tiporespaldoServices from '@/services/tiporespaldo.services';
import documentoServices from '@/services/documento.services';
import eventoServices from '@/services/evento.services';
import espacioServices from '@/services/espacio.services';
import servicioServices from '@/services/servicio.services';
import tarifaServices from '@/services/tarifa.services';
import SeccionDocumentosPaso1 from '@/components/cotizacion/SeccionDocumentosPaso1.vue';
import SeccionDocumentosUaf from '@/components/cotizacion/SeccionDocumentosUaf.vue';
import SeccionActaReunion from '@/components/cotizacion/SeccionActaReunion.vue';
import SeccionEnEspera from '@/components/cotizacion/SeccionEnEspera.vue';
import ModalRegistrarDeposito from '@/components/cotizacion/ModalRegistrarDeposito.vue';
import DetalleFlujoAprobacion from '@/components/cotizacion/DetalleFlujoAprobacion.vue';
import BitacoraComercial from '@/components/cotizacion/BitacoraComercial.vue';
import bitacoraComercialServices from '@/services/bitacoraComercial.services';
import { obtenerEstado, enEstado, alcanzoEstado, presentacionEstado, pagoAnticipo, pagoGarantia, documentoDeEtapa, ESTADO } from '@/utils/cotizacionProcesos';
import { useEstadosStore } from '@/stores/estados';
import ModalDocumentosBase from '@/components/cotizacion/ModalDocumentosBase.vue';
import ModalRespuestaArrendamiento from '@/components/cotizacion/ModalRespuestaArrendamiento.vue';
import ModalEmisionFactura from '@/components/cotizacion/ModalEmisionFactura.vue';
import ModalActaReunionOperativa from '@/components/cotizacion/ModalActaReunionOperativa.vue';
import SeccionInformeInicio from '@/components/cotizacion/SeccionInformeInicio.vue';
import ModalInformeInicio from '@/components/cotizacion/ModalInformeInicio.vue';
import SeccionRevisionLegal from '@/components/cotizacion/SeccionRevisionLegal.vue';
import ModalContratoArrendamiento from '@/components/cotizacion/ModalContratoArrendamiento.vue';
import SeccionMontajeDesmontaje from '@/components/cotizacion/SeccionMontajeDesmontaje.vue';
import ModalDocumentoMontaje from '@/components/cotizacion/ModalDocumentoMontaje.vue';
import ModalActaAmbientes from '@/components/cotizacion/ModalActaAmbientes.vue';
import ModalVerificacionHabilitacion from '@/components/cotizacion/ModalVerificacionHabilitacion.vue';
import ModalSubirDocumentoFirmado from '@/components/cotizacion/ModalSubirDocumentoFirmado.vue';
import ModalVisorPdf from '@/components/cotizacion/ModalVisorPdf.vue';
import { useConfirmar } from '@/composables/useConfirmar';
import CampoFasesOcupacion from '@/components/cotizacion/CampoFasesOcupacion.vue';
import { fasesPayload, fasesSinMedias, erroresDeFases } from '@/utils/fasesOcupacion';
import { useToast } from 'primevue/usetoast';

const route = useRoute();
const toast = useToast();
const confirmar = useConfirmar();
const authStore = useAuthStore();
const estadosStore = useEstadosStore();
const loading = ref(true);
const cotizacion = ref(null);
const drawerVisible = ref(false);

// Solo el ejecutivo propietario del expediente modifica sus archivos (ningún rol, ni Administrador, edita expedientes ajenos).
const esPropietarioCotizacion = computed(() => {
    return Boolean(cotizacion.value) && Number(cotizacion.value.user_id) === Number(authStore.user?.id);
});

const puedeEditar = computed(() => {
    if (authStore.isJefe) return false;
    return authStore.can('cotizaciones.editar') && enEstado(cotizacion.value, ESTADO.COTIZACION) && esPropietarioCotizacion.value;
});

// Gestionar la cotización: el técnico a cargo, hasta generar el Acta (regla del backend: Cotizacion::puedeEditarFases)
const puedeGestionar = computed(() => !authStore.isJefe && authStore.can('cotizaciones.editar') && !!cotizacion.value?.puede_editar_fases);

// Un documento legal sin propietario registrado pertenece al propietario del expediente.
const esPropietarioDocLegal = (doc) => {
    if (!doc) return false;
    const propietarioId = doc.user_id ?? cotizacion.value?.user_id;
    return Number(propietarioId) === Number(authStore.user?.id);
};

const puedeRegistrarBitacoraComercial = computed(() => {
    if (authStore.isJefe || authStore.roles.includes('Jefe')) return false;
    return authStore.can([
        'cotizaciones.editar',
        'reservas.confirmar',
        'uaf.ver_con_boucher',
        'uaf.subir_c21_factura',
        'legal.revisar',
        'admin'
    ]) || authStore.user?.es_admin;
});

const puedeConfirmarReserva = computed(() => {
    if (authStore.isJefe) return false;
    return authStore.can('reservas.confirmar') && enEstado(cotizacion.value, ESTADO.COTIZACION) && esPropietarioCotizacion.value;
});

// Documentos obligatorios para habilitar el botón de Confirmar Reserva
const documentosPendientesParaReserva = computed(() => {
    if (!cotizacion.value) return [];
    const faltantes = [];

    // 1. Documentos base del expediente
    if (!cotizacion.value.solicitud_arrendamiento_path) {
        faltantes.push('Solicitud de Arrendamiento');
    }
    if (!cotizacion.value.verificacion_habilitacion_path) {
        faltantes.push('Verificación de Habilitación (PDF)');
    }
    const resVerif = cotizacion.value.verificacion_habilitacion?.resultado;
    if (resVerif && !resVerif.permite_avanzar) {
        faltantes.push(`Verificación de Habilitación con resultado ${resVerif.nombre}`);
    }

    // 2. Respuesta a Solicitud de Arrendamiento firmada
    if (!docRespuestaArrendamiento.value || !docRespuestaArrendamiento.value.pdf_firmado_path) {
        faltantes.push('Respuesta Arrendamiento (PDF firmado)');
    }

    // 3. Respuesta a Solicitud de Servicios Adicionales firmada (si tiene servicios)
    const tieneServicios = Array.isArray(cotizacion.value.servicios) && cotizacion.value.servicios.length > 0;
    if (tieneServicios && (!docRespuestaServicios.value || !docRespuestaServicios.value.pdf_firmado_path)) {
        faltantes.push('Respuesta Servicios (PDF firmado)');
    }

    return faltantes;
});

const tieneDocumentosCompletosParaReserva = computed(() => {
    return documentosPendientesParaReserva.value.length === 0;
});

const tooltipConfirmarReserva = computed(() => {
    if (tieneDocumentosCompletosParaReserva.value) {
        return 'Habilitado: Registrar anticipo y respaldo';
    }
    return `Debe subir primero: ${documentosPendientesParaReserva.value.join(', ')}`;
});

const docsLegalesCompletos = computed(() => {
    if (!docsLegalesData.requisitos || docsLegalesData.requisitos.length === 0) return false;
    return docsLegalesData.requisitos.every(req => {
        if (req && typeof req === 'object' && req.obligatorio === false) return true;
        return Boolean(buscarDocLegalSubido(req));
    });
});

const pendientesParaFinalizarPaso1 = computed(() => {
    const faltantes = [...documentosPendientesParaReserva.value];
    if (!docsLegalesCompletos.value) {
        const total = docsLegalesData.requisitos?.length || 0;
        const subidos = docsLegalesData.subidos?.length || 0;
        faltantes.push(`Documentación Legal del Cliente (${subidos}/${total})`);
    }
    const tieneReserva = Boolean(cotizacion.value?.reserva) && (cotizacion.value?.pagos?.length > 0) && (cotizacion.value?.respaldos?.length > 0);
    if (!tieneReserva) {
        faltantes.push('Anticipo y Respaldo');
    }
    if (!docEmisionFactura.value || !docEmisionFactura.value.pdf_firmado_path) {
        faltantes.push('Nota Interna de Emisión de Factura (PDF firmado)');
    }
    return faltantes;
});

const puedeFinalizarPaso1 = computed(() => {
    return pendientesParaFinalizarPaso1.value.length === 0;
});

const tooltipFinalizarPaso1 = computed(() => {
    if (puedeFinalizarPaso1.value) {
        return 'Todo listo: Confirmar expediente y enviar a UAF para validación de bouchers';
    }
    return `Falta completar: ${pendientesParaFinalizarPaso1.value.join(' • ')}`;
});

const finalizandoPaso1 = ref(false);
const finalizarPaso1 = async () => {
    if (!cotizacion.value?.id || !puedeFinalizarPaso1.value) return;
    try {
        finalizandoPaso1.value = true;
        const res = await cotizacionServices.finalizarPaso1(cotizacion.value.id);
        await fetchCotizacion();
        window.dispatchEvent(new CustomEvent('cfchm:refrescar-notificaciones'));
        toast.add({
            severity: 'success',
            summary: 'Paso Completado',
            detail: res.data?.message || 'Expediente enviado a UAF para validación de bouchers.',
            life: 5000
        });
    } catch (e) {
        toast.add({
            severity: 'error',
            summary: 'Requisitos Pendientes',
            detail: e.response?.data?.message || 'No se pudo completar este paso.',
            life: 5000
        });
    } finally {
        finalizandoPaso1.value = false;
    }
};

// El Acta se registra en su estado (Acta) y solo por quien la registró (o el propietario del expediente si aún no existe).
const docActaReunion = computed(() => cotizacion.value?.documentos?.find((d) => d.codigo_tipo === 'ACTA_REUNION_OPERATIVA') || null);
const showModalActa = ref(false);
// El Acta se genera con montaje y desmontaje ya registrados en la cotización (regla del backend: fases_pendientes)
const abrirActa = async () => {
    const pendientes = cotizacion.value?.fases_pendientes || [];
    if (docActaReunion.value || !pendientes.length) {
        showModalActa.value = true;
        return;
    }
    const registrar = await confirmar({
        titulo: 'Faltan fechas para generar el Acta',
        mensaje: `Registre al menos las fechas de ${pendientes.join(' y ')}.`,
        detalle: 'Se llenan en Fechas de Ocupación. Al guardarlas podrá generar el Acta.',
        aceptar: 'Registrar fechas',
        icono: 'pi pi-calendar'
    });
    if (registrar) abrirModalEdicion();
};
const puedeEditarActa = computed(() => {
    if (authStore.isJefe) return false;
    if (!enEstado(cotizacion.value, ESTADO.REUNION_OPERATIVA) || !authStore.can('cotizaciones.editar')) return false;
    const propietarioId = docActaReunion.value?.usuario_id ?? cotizacion.value?.user_id;
    return Number(propietarioId) === Number(authStore.user?.id);
});

// Informe de Inicio: lo registra en su estado quien lo creó (o el propietario del expediente si aún no existe)
const docInformeInicio = computed(() => cotizacion.value?.documentos?.find((d) => d.codigo_tipo === 'INFORME_INICIO') || null);
const showModalInforme = ref(false);
const showModalContrato = ref(false);
// Montaje y desmontaje: documento Word abierto y acta (entrega/devolución) a subir
const showModalMontaje = ref(false);
const documentoMontaje = ref('logistica-evento');
const showModalActaAmbientes = ref(false);
const actaAmbientes = ref({ tipo: 'entrega', titulo: '', documento: null });
const puedeEditarInforme = computed(() => {
    if (authStore.isJefe) return false;
    if (!enEstado(cotizacion.value, ESTADO.INFORME_INICIO) || !authStore.can('cotizaciones.editar')) return false;
    const propietarioId = docInformeInicio.value?.usuario_id ?? cotizacion.value?.user_id;
    return Number(propietarioId) === Number(authStore.user?.id);
});

// En espera: el propietario registra saldo y garantía, emite su nota de factura y envía a Liquidación
const showModalDeposito = ref(false);
const puedeGestionarEnEspera = computed(() =>
    !authStore.isJefe && enEstado(cotizacion.value, ESTADO.EN_ESPERA) && authStore.can('pagos.registrar') && esPropietarioCotizacion.value
);
// Liquidación: UAF valida los depósitos de En espera
const puedeValidarLiquidacion = computed(() => !authStore.isJefe && authStore.can('uaf.subir_c21_factura') && enEstado(cotizacion.value, ESTADO.LIQUIDACION));

const esSoloLectura = computed(() => {
    return authStore.isJefe ||
        authStore.roles.includes('Jefe') ||
        !authStore.can(['cotizaciones.editar', 'reservas.confirmar', 'uaf.subir_c21_factura', 'legal.revisar']);
});

const savingCrm = ref(false);

const guardarGestionCrm = async (gestion) => {
    try {
        savingCrm.value = true;
        const res = await bitacoraComercialServices.guardar(cotizacion.value.id, {
            tipo_interaccion_id: gestion.tipo_interaccion_id,
            fecha: gestion.fecha,
            descripcion: gestion.descripcion,
        });
        if (!cotizacion.value.bitacoras_comerciales) cotizacion.value.bitacoras_comerciales = [];
        cotizacion.value.bitacoras_comerciales.unshift(res.data);
        toast.add({
            severity: 'success',
            summary: 'Interacción Registrada',
            detail: 'Se registró la interacción en la Bitácora Comercial con éxito.',
            life: 3000
        });
    } catch (e) {
        console.error('Error al guardar en Bitácora Comercial:', e);
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudo guardar la interacción comercial en el servidor.',
            life: 4000
        });
    } finally {
        savingCrm.value = false;
    }
};

// ============================================================================
// DATOS AUXILIARES PARA EL MODAL DE EDICIÓN
// ============================================================================
const tiposEvento = ref([]);
const espaciosDisponibles = ref([]);
const serviciosDisponibles = ref([]);
const tarifasPorEspacioEdit = ref({}); // caché de tarifas para el modal
const espaciosOcupadosEditIds = ref([]);
const espaciosOcupacionesEdit = ref([]);
const serviciosComprometidosEdit = ref({});

// Estado del Modal
const showModalEdicion = ref(false);
const savingEdit = ref(false);
const submittedEdit = ref(false);
// Por qué ya solo se editan las fases: primer documento del expediente o etapa siguiente (regla del backend: Cotizacion::documentoQueCierraDatos)
const motivoCierre = computed(() => {
    const documento = cotizacion.value?.documento_cierra_datos;
    if (documento) return `el expediente tiene un documento: ${documento}`;
    return cotizacion.value && !enEstado(cotizacion.value, ESTADO.COTIZACION) ? 'el expediente ya fue enviado al siguiente paso' : null;
});
const textoCierre = computed(() => `Ya no se edita: ${motivoCierre.value}.`);

// Estado para Vista Previa PDF
const showPdfPreview = ref(false);
const pdfUrl = ref(null);

// ============================================================================
// ESTADO PARA MODALES DE DOCUMENTOS (PASO 1) Y VISOR PDF
// ============================================================================
const showModalDocumentosBase = ref(false);
const showModalVerificacion = ref(false);
const tipoDocumentoBase = ref('todos');

const abrirModalDocumentosBase = (tipo = 'todos') => {
    tipoDocumentoBase.value = tipo || 'todos';
    showModalDocumentosBase.value = true;
};
const showModalRespuestaArrendamiento = ref(false);
const tipoDocumentoActivo = ref('respuesta-arrendamiento');
const showModalSubirFirmado = ref(false);
const tipoDocumentoFirmadoActivo = ref('respuesta-arrendamiento');
const docParaFirmarActivo = ref(null);
const showModalVisorPdf = ref(false);
const visorPdfUrl = ref('');
const visorPdfTitulo = ref('');
const visorPdfSubtitulo = ref('');

const abrirModalDocumento = (tipo) => {
    const doc = tipo === 'respuesta-servicios-adicionales' ? docRespuestaServicios.value : docRespuestaArrendamiento.value;
    if (doc && (doc.bloqueado || doc.pdf_firmado_path)) {
        toast.add({
            severity: 'warn',
            summary: 'Documento Bloqueado',
            detail: 'Este documento ya cuenta con su versión firmada adjunta y no puede ser editado.',
            life: 4000
        });
        return;
    }
    tipoDocumentoActivo.value = tipo;
    showModalRespuestaArrendamiento.value = true;
};

const abrirModalSubirFirmado = ({ tipo, doc }) => {
    tipoDocumentoFirmadoActivo.value = tipo;
    docParaFirmarActivo.value = doc;
    showModalSubirFirmado.value = true;
};

const docVerificacionHabilitacion = computed(() => {
    if (!cotizacion.value || !cotizacion.value.documentos) return null;
    return cotizacion.value.documentos.find(d => d.codigo_tipo === 'VERIFICACION_HABILITACION') || null;
});

const showModalEmisionFactura = ref(false);
// Una nota por etapa de cobro: la de Cotización va en los documentos del Paso 1; la de En espera, en su sección
const docEmisionFactura = computed(() => documentoDeEtapa(cotizacion.value, 'EMISION_FACTURA', ESTADO.COTIZACION));
const abrirModalEmisionFactura = () => {
    // El formulario edita la nota de la etapa actual
    const docActual = documentoDeEtapa(cotizacion.value, 'EMISION_FACTURA', cotizacion.value?.estado?.codigo);
    if (docActual && (docActual.bloqueado || docActual.pdf_firmado_path)) {
        toast.add({
            severity: 'info',
            summary: 'Documento Firmado y Bloqueado',
            detail: 'La Nota Interna de Emisión de Factura ya cuenta con respaldo firmado.',
            life: 4000
        });
        return;
    }
    showModalEmisionFactura.value = true;
};

const abrirModalVerificacion = () => {
    const firmado = Boolean(
        docVerificacionHabilitacion.value?.pdf_firmado_path ||
        docVerificacionHabilitacion.value?.bloqueado ||
        cotizacion.value?.verificacion_habilitacion?.bloqueado
    );
    if (firmado) {
        toast.add({
            severity: 'info',
            summary: 'Documento Firmado y Bloqueado',
            detail: 'La Verificación de Habilitación ya cuenta con respaldo firmado y no puede editarse ni reabrirse.',
            life: 4000
        });
        return;
    }
    showModalVerificacion.value = true;
};

const docRespuestaArrendamiento = computed(() => {
    if (!cotizacion.value || !cotizacion.value.documentos) return null;
    return cotizacion.value.documentos.find(d => d.codigo_tipo === 'RESPUESTA_ARRENDAMIENTO') || null;
});

const docRespuestaServicios = computed(() => {
    if (!cotizacion.value || !cotizacion.value.documentos) return null;
    return cotizacion.value.documentos.find(d => d.codigo_tipo === 'RESPUESTA_SERVICIOS_ADICIONALES') || null;
});

const abrirVisorPdf = (titulo, subtitulo, path) => {
    if (!path) return;
    visorPdfTitulo.value = titulo;
    visorPdfSubtitulo.value = subtitulo;
    visorPdfUrl.value = getStorageUrl(path);
    showModalVisorPdf.value = true;
};

const onDocumentosBaseGuardados = (data) => {
    if (!cotizacion.value) return;
    if (data?.solicitud_arrendamiento_path) {
        cotizacion.value.solicitud_arrendamiento_path = data.solicitud_arrendamiento_path;
    }
    if (data?.verificacion_habilitacion_path) {
        cotizacion.value.verificacion_habilitacion_path = data.verificacion_habilitacion_path;
        fetchCotizacion();
    }
};

// ============================================================================
// ESTADO PARA CONFIRMACIÓN DE RESERVA
// ============================================================================
const showModalReserva = ref(false);
const submittedReserva = ref(false);
const savingReserva = ref(false);

const bancos = ref([]);
const tiposRespaldo = ref([]);
const boucherPreviewUrl = ref(null);
const garantiaPreviewUrl = ref(null);
const verificacionMensaje = ref('');
const verificacionEstado = ref(null); // 'success', 'error', null

const formReserva = reactive({
    tipo_respaldo_id: null,
    archivo_respaldo: null,
    archivo_boucher: null,
    nro_comprobante: '',
    banco_id: null,
    fecha_deposito: null,
    monto_deposito: 0,
    incluir_garantia: false,
    garantia_boucher: null,
    garantia_comprobante: '',
    garantia_banco_id: null,
    garantia_fecha: new Date(),
    garantia_monto: 0
});

const cargandoLegales = ref(false);
const subiendoLegalIdx = ref(null);
const uploadLegalTargetIdx = ref(null);
const fileLegalInput = ref(null);
const docsLegalesData = reactive({
    solicitante_tipo: '',
    solicitante_nombre: '',
    naturaleza_juridica_id: null,
    naturaleza_juridica: '',
    titulo_requisitos: '',
    requisitos: [],
    subidos: []
});

const getRomano = (idx) => ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'][idx] || String(idx + 1);
const buscarDocLegalSubido = (reqItem) => {
    if (!reqItem) return null;
    if (typeof reqItem === 'object' && reqItem.id) {
        return docsLegalesData.subidos.find(d => d.requisito_legal_id === reqItem.id)
            || docsLegalesData.subidos.find(d => d.requisito_nombre === reqItem.descripcion)
            || null;
    }
    return docsLegalesData.subidos.find(d => d.requisito_nombre === reqItem) || null;
};
const cargarDocumentosLegales = async () => {
    if (!cotizacion.value?.id) return;
    try {
        cargandoLegales.value = true;
        const res = await documentoServices.getDocumentosLegales(cotizacion.value.id);
        docsLegalesData.solicitante_tipo = res.data.solicitante_tipo || '';
        docsLegalesData.solicitante_nombre = res.data.solicitante_nombre || '';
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
const triggerUploadLegal = (idx) => {
    uploadLegalTargetIdx.value = idx;
    fileLegalInput.value.value = '';
    fileLegalInput.value.click();
};
const onUploadLegalSelected = async (event) => {
    const file = event.target.files?.[0];
    const idx = uploadLegalTargetIdx.value;
    if (!file || idx === null || !cotizacion.value?.id) return;
    const fd = new FormData();
    const reqObj = docsLegalesData.requisitos[idx];
    if (reqObj && typeof reqObj === 'object') {
        if (reqObj.id) fd.append('requisito_legal_id', reqObj.id);
        fd.append('requisito_nombre', reqObj.descripcion || reqObj.nombre || '');
    } else {
        fd.append('requisito_nombre', reqObj || '');
    }
    if (docsLegalesData.naturaleza_juridica_id) fd.append('naturaleza_juridica_id', docsLegalesData.naturaleza_juridica_id);
    fd.append('archivo', file);
    try {
        subiendoLegalIdx.value = idx;
        await documentoServices.subirDocumentoLegal(cotizacion.value.id, fd);
        await cargarDocumentosLegales();
        toast.add({ severity: 'success', summary: 'Documento Cargado', detail: 'Requisito legal guardado correctamente.', life: 3000 });
    } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: e.response?.data?.message || 'No se pudo subir el archivo.', life: 4000 });
    } finally {
        subiendoLegalIdx.value = null;
    }
};
const eliminarDocLegal = async (docId) => {
    if (!cotizacion.value?.id || !docId) return;
    try {
        await documentoServices.eliminarDocumentoLegal(cotizacion.value.id, docId);
        await cargarDocumentosLegales();
    } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo eliminar el archivo.', life: 3000 });
    }
};

const loadCatalogosReserva = async () => {
    try {
        const [resBancos, resTipos] = await Promise.all([
            bancoServices.listar(),
            tiporespaldoServices.listar()
        ]);
        bancos.value = resBancos.data?.data || resBancos.data || [];
        tiposRespaldo.value = resTipos.data?.data || resTipos.data || [];
    } catch (e) {
        console.error('Error al cargar catálogos:', e);
    }
};

const abrirModalReserva = () => {
    if (!cotizacion.value) return;

    // Validar que todos los documentos requeridos hayan sido subidos antes de abrir el modal de reserva
    if (!tieneDocumentosCompletosParaReserva.value) {
        toast.add({
            severity: 'warn',
            summary: 'Requisitos Pendientes para Confirmar Reserva',
            detail: `Debe subir primero en el expediente: ${documentosPendientesParaReserva.value.join(', ')}.`,
            life: 6000
        });
        return;
    }

    // Precargar datos existentes si ya fueron registrados previamente en Paso 1
    const pagoAnt = pagoAnticipo(cotizacion.value);
    const pagoGar = pagoGarantia(cotizacion.value);
    const resp = cotizacion.value?.respaldos?.[0] || null;

    formReserva.tipo_respaldo_id = resp?.id_tipo_respaldo || (tiposRespaldo.value.length > 0 ? tiposRespaldo.value[0].id : null);
    formReserva.archivo_respaldo = null;

    formReserva.archivo_boucher = null;
    if (boucherPreviewUrl.value && boucherPreviewUrl.value.startsWith('blob:')) URL.revokeObjectURL(boucherPreviewUrl.value);
    boucherPreviewUrl.value = pagoAnt?.boucher_path ? getStorageUrl(pagoAnt.boucher_path) : null;
    formReserva.nro_comprobante = pagoAnt?.nro_comprobante || '';
    formReserva.banco_id = pagoAnt?.banco_id || (bancos.value.length > 0 ? bancos.value[0].id : null);
    formReserva.fecha_deposito = pagoAnt?.fecha_deposito ? new Date(pagoAnt.fecha_deposito + 'T12:00:00') : new Date();
    formReserva.monto_deposito = pagoAnt?.monto_pagado ? Number(pagoAnt.monto_pagado) : anticipoReserva.value;


    formReserva.incluir_garantia = Boolean(pagoGar);
    formReserva.garantia_boucher = null;
    if (garantiaPreviewUrl.value && garantiaPreviewUrl.value.startsWith('blob:')) URL.revokeObjectURL(garantiaPreviewUrl.value);
    garantiaPreviewUrl.value = pagoGar?.boucher_path ? getStorageUrl(pagoGar.boucher_path) : null;
    formReserva.garantia_comprobante = pagoGar?.nro_comprobante || '';
    formReserva.garantia_banco_id = pagoGar?.banco_id || (bancos.value.length > 0 ? bancos.value[0].id : null);
    formReserva.garantia_fecha = pagoGar?.fecha_deposito ? new Date(pagoGar.fecha_deposito + 'T12:00:00') : new Date();
    formReserva.garantia_monto = pagoGar?.monto_pagado ? Number(pagoGar.monto_pagado) : garantiaReserva.value;
    cargarDocumentosLegales();

    submittedReserva.value = false;
    showModalReserva.value = true;
};

const onFileSelect = (event, field) => {
    const file = event.target.files[0];
    if (!file) return;

    if (field === 'archivo_boucher' || field === 'garantia_boucher') {
        const esImagen = /^image\/(jpeg|png|jpg)$/i.test(file.type) || /\.(jpe?g|png)$/i.test(file.name);
        if (!esImagen) {
            toast.add({ severity: 'warn', summary: 'Formato no permitido', detail: 'Los bouchers solo permiten imágenes JPG o PNG.', life: 4000 });
            event.target.value = '';
            return;
        }
    }

    formReserva[field] = file;

    // Generar preview si es boucher
    if (field === 'archivo_boucher') {
        if (boucherPreviewUrl.value && boucherPreviewUrl.value.startsWith('blob:')) URL.revokeObjectURL(boucherPreviewUrl.value);
        boucherPreviewUrl.value = URL.createObjectURL(file);
    }
    if (field === 'garantia_boucher') {
        if (garantiaPreviewUrl.value && garantiaPreviewUrl.value.startsWith('blob:')) URL.revokeObjectURL(garantiaPreviewUrl.value);
        garantiaPreviewUrl.value = URL.createObjectURL(file);
    }
};

const confirmarReserva = async () => {
    submittedReserva.value = true;

    // Bloquear si el resultado de la verificación no permite avanzar (regla del catálogo)
    const resVerifActual = cotizacion.value.verificacion_habilitacion?.resultado;
    if (resVerifActual && !resVerifActual.permite_avanzar) {
        toast.add({
            severity: 'error',
            summary: `Arrendatario ${resVerifActual.nombre}`,
            detail: `No se puede registrar la reserva mientras la Verificación de Habilitación figure como ${resVerifActual.nombre}.`,
            life: 6000
        });
        showModalReserva.value = false;
        return;
    }

    // Validar que existan los documentos base obligatorios
    if (!cotizacion.value.solicitud_arrendamiento_path || !cotizacion.value.verificacion_habilitacion_path) {
        toast.add({
            severity: "error",
            summary: "Documentos Base Pendientes",
            detail: "Debe adjuntar la Solicitud de Arrendamiento y la Verificación de Habilitación antes de registrar la reserva.",
            life: 6000
        });
        showModalReserva.value = false;
        tipoDocumentoBase.value = 'todos';
        showModalDocumentosBase.value = true;
        return;
    }

    const yaTieneAnticipo = Boolean(pagoAnticipo(cotizacion.value));
    const yaTieneGarantia = Boolean(pagoGarantia(cotizacion.value));
    const yaTieneRespaldo = (cotizacion.value?.respaldos?.length || 0) > 0;

    // Validaciones básicas requeridas por reglamento
    if (!formReserva.tipo_respaldo_id || (!formReserva.archivo_respaldo && !yaTieneRespaldo) ||
        (!formReserva.archivo_boucher && !yaTieneAnticipo) || !formReserva.nro_comprobante || !formReserva.banco_id) {
        toast.add({ severity: 'warn', summary: 'Atención', detail: 'Por favor complete todos los campos obligatorios (respaldo y comprobante de anticipo).', life: 4000 });
        return;
    }

    // Validar rango del monto depositado (mínimo configurado hasta el 100%)
    const total = Number(subtotalReserva.value);
    const minimo = Number(anticipoReserva.value);
    const ingresado = Number(formReserva.monto_deposito || 0);

    if (ingresado + 0.01 < minimo || ingresado - 0.01 > total) {
        verificarMonto();
        toast.add({
            severity: 'error',
            summary: 'Monto fuera de rango',
            detail: `El monto del depósito debe estar entre el ${pctAnticipo.value}% (Bs ${formatCurrency(minimo)}) y el 100% (Bs ${formatCurrency(total)}).`,
            life: 5000
        });
        return;
    }

    try {
        savingReserva.value = true;

        // Validar garantía si fue activada
        if (formReserva.incluir_garantia && ((!formReserva.garantia_boucher && !yaTieneGarantia) || !formReserva.garantia_comprobante || !formReserva.garantia_banco_id)) {
            toast.add({ severity: 'warn', summary: 'Garantía Incompleta', detail: 'Complete el boucher, N° de comprobante y banco de la garantía o desactive la casilla.', life: 4500 });
            savingReserva.value = false;
            return;
        }

        // Enviar todo en UNA sola transacción atómica (si algo falla, hace rollback completo en BD)
        const formatYMD = (d) => {
            if (!d) return '';
            if (typeof d === 'string') return d.split('T')[0];
            if (d instanceof Date) return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            return '';
        };

        const fdConfirmacion = new FormData();
        fdConfirmacion.append('banco_id', formReserva.banco_id);
        fdConfirmacion.append('nro_comprobante', formReserva.nro_comprobante);
        fdConfirmacion.append('monto_pagado', formReserva.monto_deposito);
        fdConfirmacion.append('fecha_deposito', formatYMD(formReserva.fecha_deposito));
        if (formReserva.archivo_boucher) {
            fdConfirmacion.append('boucher', formReserva.archivo_boucher);
        }

        if (formReserva.incluir_garantia) {
            fdConfirmacion.append('incluir_garantia', '1');
            fdConfirmacion.append('garantia_banco_id', formReserva.garantia_banco_id);
            fdConfirmacion.append('garantia_comprobante', formReserva.garantia_comprobante);
            fdConfirmacion.append('garantia_monto', formReserva.garantia_monto);
            fdConfirmacion.append('garantia_fecha', formatYMD(formReserva.garantia_fecha));
            if (formReserva.garantia_boucher) {
                fdConfirmacion.append('garantia_boucher', formReserva.garantia_boucher);
            }
        }

        fdConfirmacion.append('tipo_respaldo_id', formReserva.tipo_respaldo_id);
        if (formReserva.archivo_respaldo) {
            fdConfirmacion.append('archivo_respaldo', formReserva.archivo_respaldo);
        }

        await cotizacionServices.confirmarReserva(cotizacion.value.id, fdConfirmacion);

        // Refrescar expediente completo
        await fetchCotizacion();
        window.dispatchEvent(new CustomEvent('cfchm:refrescar-notificaciones'));

        toast.add({
            severity: 'success',
            summary: 'Datos de Reserva Guardados',
            detail: `Respaldo y pago del ${porcentajePagadoReserva.value}% registrados. Ahora genere la Nota Interna de Emisión de Factura para completar este paso.`,
            life: 5500
        });
        showModalReserva.value = false;
    } catch (e) {
        console.error(e);
        const errMsg = e.response?.data?.error || e.response?.data?.message || 'No se pudo completar el registro de reserva. Verifique los datos.';
        toast.add({ severity: 'error', summary: 'Error', detail: errMsg, life: 4000 });
    } finally {
        savingReserva.value = false;
    }
};

// Situación financiera calculada por el servidor (porcentajes en config/cfchm.php)
const resumenFinanciero = computed(() => cotizacion.value?.resumen_financiero || { tipos: [] });
// Tipos de pago del catálogo: el que cubre el precio (con anticipo mínimo) y el depósito aparte (garantía)
const tipoPrecio = computed(() => resumenFinanciero.value.tipos?.find((t) => t.cubre_precio) || {});
const tipoGarantia = computed(() => resumenFinanciero.value.tipos?.find((t) => !t.cubre_precio) || {});
const subtotalReserva = computed(() => Number(cotizacion.value?.monto_total || 0));
const anticipoReserva = computed(() => Number(tipoPrecio.value.monto_minimo_inicial || 0));
const garantiaReserva = computed(() => Number(tipoGarantia.value.monto_requerido || 0));
const pctAnticipo = computed(() => tipoPrecio.value.porcentaje_minimo_inicial ?? 0);
const pctGarantia = computed(() => tipoGarantia.value.porcentaje_requerido ?? 0);

const porcentajePagadoReserva = computed(() => {
    const total = subtotalReserva.value;
    if (!total || total <= 0) return 0;
    const ingresado = Number(formReserva.monto_deposito || 0);
    const pct = (ingresado / total) * 100;
    return Number(pct.toFixed(2));
});

const saldoReserva = computed(() => {
    const total = subtotalReserva.value;
    const ingresado = Number(formReserva.monto_deposito || 0);
    const saldo = Math.max(0, total - ingresado);
    return Number(saldo.toFixed(2));
});

const porcentajeSaldoReserva = computed(() => {
    const pct = Math.max(0, 100 - porcentajePagadoReserva.value);
    return Number(pct.toFixed(2));
});

const verificarMonto = () => {
    if (formReserva.monto_deposito === null || formReserva.monto_deposito === undefined || formReserva.monto_deposito === '') return;

    const total = Number(subtotalReserva.value);
    const minimo = Number(anticipoReserva.value);
    const ingresado = Number(formReserva.monto_deposito);

    if (ingresado + 0.01 < minimo) {
        verificacionMensaje.value = `❌ Monto insuficiente (${porcentajePagadoReserva.value}%). El mínimo requerido es el ${pctAnticipo.value}% (Bs ${formatCurrency(minimo)})`;
        verificacionEstado.value = 'error';
    } else if (ingresado - 0.01 > total) {
        verificacionMensaje.value = `❌ Monto excede el total (${porcentajePagadoReserva.value}%). El máximo permitido es el 100% (Bs ${formatCurrency(total)})`;
        verificacionEstado.value = 'error';
    } else {
        verificacionMensaje.value = `✅ Monto válido: equivale al ${porcentajePagadoReserva.value}% del total cotizado`;
        verificacionEstado.value = 'success';
    }
};

const fechaLimitePago = computed(() => tipoPrecio.value.fecha_limite || null);
const fechaLimiteGarantia = computed(() => tipoGarantia.value.fecha_limite || null);
const textoCuenta = (tipo) => (tipo?.cuenta ? `${tipo.cuenta.nombre} N° ${tipo.cuenta.numero}` : '');

// Modelo del formulario de edición
const formEdit = reactive({
    codigo: '',
    tipo_evento_id: null,
    nombre_evento: '',
    descripcion: '',
    fecha_ini: null,
    fecha_fin: null,
    espacios: [],        // { espacio_id, dias, tarifa_id, precio_dia: el aplicado al cotizar (o la tarifa vigente si se agrega ahora) }
    servicios: [],       // { servicio_id, cantidad, dias, precio }
    fases: [],           // premontaje, montaje, desmontaje y postmontaje (CampoFasesOcupacion)
    motivo: ''
});

// Fases registradas al cotizar, en el orden del catálogo
const fasesExpediente = computed(() => [...(cotizacion.value?.fases || [])].sort((a, b) => (a.fase?.orden ?? 0) - (b.fase?.orden ?? 0)));

// Errores de las fases que devuelve el backend (disponibilidad o guardado)
const erroresFasesEdit = ref({});
const limpiarErrorFaseEdit = (clave) => {
    const { [clave]: _quitado, fases: _general, ...resto } = erroresFasesEdit.value;
    erroresFasesEdit.value = resto;
};

// ============================================================================
// CARGAR DATOS AUXILIARES
// ============================================================================
const cargarDatosAuxiliares = async () => {
    try {
        const [eventosRes, espaciosRes, serviciosRes] = await Promise.all([
            eventoServices.listar(),
            espacioServices.listar(),
            servicioServices.listar()
        ]);
        tiposEvento.value = eventosRes.data?.data || eventosRes.data || [];
        espaciosDisponibles.value = espaciosRes.data;
        serviciosDisponibles.value = serviciosRes.data;
    } catch (e) {
        console.error("Error al cargar datos auxiliares para edición", e);
    }
};

// ============================================================================
// ON MOUNTED
// ============================================================================
const fetchCotizacion = async () => {
    try {
        const id = route.params.id;
        const res = await cotizacionServices.mostrar(id);
        cotizacion.value = res.data;
        cargarDocumentosLegales();
    } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo cargar la cotización.', life: 5000 });
    }
};

// ============================================================================
// ON MOUNTED
// ============================================================================
onMounted(async () => {
    loading.value = true;
    try {
        await Promise.all([
            fetchCotizacion(),
            loadCatalogosReserva()
        ]);
        await cargarDatosAuxiliares();
    } catch (e) {
        console.error(e);
    } finally {
        loading.value = false;
    }
});

// Watcher reactivo cuando se navega de una cotización a otra desde las notificaciones
watch(
    () => route.params.id,
    async (newId, oldId) => {
        if (newId && newId !== oldId) {
            loading.value = true;
            try {
                await fetchCotizacion();
            } finally {
                loading.value = false;
            }
        }
    }
);

// Helpers
const formatDateShort = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    date.setMinutes(date.getMinutes() + date.getTimezoneOffset());
    return date.toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit', year: '2-digit' }).replace(/\//g, '-');
};

const formatDateTime = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleString('es-ES', {
        day: '2-digit', month: '2-digit', year: '2-digit',
        hour: '2-digit', minute: '2-digit'
    });
};

const totalDias = computed(() => {
    if (!cotizacion.value) return 1;
    const start = new Date(cotizacion.value.fecha_ini);
    const end = new Date(cotizacion.value.fecha_fin);
    return Math.max(1, Math.ceil(Math.abs(end - start) / (1000 * 60 * 60 * 24)) + 1);
});

const getPersoActivo = () => {
    if (!cotizacion.value?.clientes) return null;
    return cotizacion.value.clientes.find(c => c.tipo_cliente_id === 2 && (c.pivot?.estado === true || c.pivot?.estado === 1))
        || cotizacion.value.clientes.find(c => c.tipo_cliente_id === 2);
};

const getInstitucionNombre = () => {
    if (!cotizacion.value?.clientes) return 'S/N';
    const inst = cotizacion.value.clientes.find(c => c.tipo_cliente_id === 1);
    const perso = getPersoActivo();
    return inst ? inst.nombre : (perso ? perso.nombre : 'S/N');
};

const getContactoNombre = () => {
    if (!cotizacion.value?.clientes) return '-';
    const inst = cotizacion.value.clientes.find(c => c.tipo_cliente_id === 1);
    const perso = getPersoActivo();
    if (inst && perso) return perso.nombre;
    if (!inst && perso) return perso.nombre;
    return '-';
};

const getContactoTelefono = () => {
    const perso = getPersoActivo();
    return perso ? perso.telefono || '' : '';
};

const getContactoEmail = () => {
    if (!cotizacion.value?.clientes) return '-';
    const perso = getPersoActivo();
    const inst = cotizacion.value.clientes.find(c => c.tipo_cliente_id === 1);
    return perso?.email || inst?.email || '-';
};

const getEspaciosList = () => {
    if (!cotizacion.value || !cotizacion.value.tarifas) return '';
    const spaces = [...new Set(cotizacion.value.tarifas.map(t => `${t.espacio?.nombre} (${t.evento?.descripcion || t.tipo_tarifa?.nombre || 'Tarifa'})`))];
    return spaces.join(', ');
};

// Función para formatear moneda
const formatCurrency = (val) => Number(val || 0).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

// ============================================================================
// HELPERS Y COMPUTEDS PARA CONFIRMACIÓN DE RESERVA Y FLUJO DE APROBACIÓN
// ============================================================================
const showModalFichaReserva = ref(false);

const getStorageUrl = (path) => {
    if (!path) return '';
    if (path.startsWith('http') || path.startsWith('blob:')) return path;
    const host = typeof window !== 'undefined' && window.location ? window.location.hostname : 'localhost';
    return `http://${host}:8081/storage/${path}`;
};

// Panel del flujo generado desde el catálogo `estados` y el historial real del expediente
const describirTramo = (tramo) => {
    const responsable = tramo.user?.name ? ` · ${tramo.user.name}` : '';
    return tramo.fecha_fin
        ? `${formatDateTime(tramo.fecha_inicio)} → ${formatDateTime(tramo.fecha_fin)}${responsable}`
        : `Desde ${formatDateTime(tramo.fecha_inicio)}${responsable}`;
};

const approvalCards = computed(() => {
    if (!cotizacion.value) return [];
    const ordenActual = cotizacion.value.estado?.orden ?? 1;
    const historial = cotizacion.value.historial_estados || [];

    // Consultas disponibles desde el panel según el estado (reglas de la interfaz)
    const consultaPorEstado = {
        [ESTADO.COTIZACION]: () => { drawerVisible.value = true; },
        [ESTADO.VERIFICACION_UAF]: () => { abrirFichaReserva(); },
        [ESTADO.REUNION_OPERATIVA]: () => {
            if (docActaReunion.value?.pdf_firmado_path) abrirVisorPdf('Acta de Reunión Operativa (FIRMADA)', cotizacion.value.codigo, docActaReunion.value.pdf_firmado_path);
            else document.querySelector('[data-seccion-acta]')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        },
        [ESTADO.EN_ESPERA]: () => document.querySelector('[data-seccion-en-espera]')?.scrollIntoView({ behavior: 'smooth', block: 'center' }),
        [ESTADO.LIQUIDACION]: () => document.querySelector('[data-seccion-en-espera]')?.scrollIntoView({ behavior: 'smooth', block: 'center' })
    };

    return estadosStore.lista.map((estado) => {
        const status = ordenActual > estado.orden ? 'completed' : (ordenActual === estado.orden ? 'current' : 'pending');
        const ultimoTramo = historial.filter((h) => h.estado_id === estado.id).at(-1);
        const consulta = consultaPorEstado[estado.codigo];
        return {
            id: estado.id,
            title: `${estado.orden}. ${estado.nombre}`,
            line1: estado.descripcion,
            line2: ultimoTramo ? describirTramo(ultimoTramo) : null,
            icon: presentacionEstado(estado.codigo).icon,
            status,
            canView: Boolean(consulta) && status !== 'pending',
            onView: consulta || (() => {})
        };
    });
});

// ============================================================================
// HELPERS PARA BLOQUES (Modal edición)
// ============================================================================
const getBloqueColorRaw = (espacioId) => {
    if (!espaciosDisponibles.value.length) return '#cbd5e1';
    const s = espaciosDisponibles.value.find(e => Number(e.id) === Number(espacioId));
    return s?.bloque?.color || '#cbd5e1';
};

const getBloqueLabel = (espacioId) => {
    if (!espaciosDisponibles.value.length) return '';
    const s = espaciosDisponibles.value.find(e => Number(e.id) === Number(espacioId));
    return s?.bloque?.descripcion || '';
};

// El espacio se ofrece para el tipo de evento del formulario (espacio_evento)
const ofreceEventoEdit = (espacio) =>
    !formEdit.tipo_evento_id || (espacio?.eventos_disponibles || []).some((d) => Number(d.evento_id) === Number(formEdit.tipo_evento_id));

const getEspacioNombre = (espacioId) => {
    const s = espaciosDisponibles.value.find(e => Number(e.id) === Number(espacioId));
    return s?.nombre || 'Espacio';
};

const getSpaceMinPriceEdit = (espacioOrId) => {
    const espacioId = typeof espacioOrId === 'object' ? espacioOrId.id : espacioOrId;
    const espacioObj = typeof espacioOrId === 'object' ? espacioOrId : espaciosDisponibles.value.find(e => Number(e.id) === Number(espacioId));
    let t = tarifasPorEspacioEdit.value[espacioId] || espacioObj?.tarifas || [];
    if (!t.length) return 0;
    const eventoId = formEdit.tipo_evento_id;
    if (eventoId) {
        const tEvento = t.filter(item => Number(item.evento_id) === Number(eventoId));
        if (tEvento.length > 0) t = tEvento;
    }
    return Math.min(...t.map(item => Number(item.precio_dia || 0)));
};

const getTarifaEventoLabel = (espacioId) => {
    if (!formEdit.espacios) return '—';
    const e = formEdit.espacios.find(esp => Number(esp.espacio_id) === Number(espacioId));
    if (!e || !e.tarifa_id) return '—';
    const tarifas = tarifasPorEspacioEdit.value[espacioId] || [];
    const t = tarifas.find(tr => Number(tr.id) === Number(e.tarifa_id));
    if (!t) return '—';
    const eventoDesc = t.evento?.descripcion || 'Tarifa';
    return `${eventoDesc} • Bs ${Number(e.precio_dia || 0).toLocaleString()}/d`;
};

// ============================================================================
// LÓGICA DEL MODAL DE EDICIÓN
// ============================================================================
const abrirModalEdicion = async () => {
    if (!cotizacion.value) return;

    // Preparar formEdit desde los datos actuales
    formEdit.codigo = cotizacion.value.codigo || `COT-${String(cotizacion.value.id).padStart(3, '0')}`;
    formEdit.tipo_evento_id = cotizacion.value.evento?.id || cotizacion.value.evento_id;
    formEdit.nombre_evento = cotizacion.value.nombre_evento || cotizacion.value.descripcion || '';
    formEdit.descripcion = cotizacion.value.descripcion || '';
    formEdit.fecha_ini = cotizacion.value.fecha_ini ? new Date(cotizacion.value.fecha_ini) : null;
    formEdit.fecha_fin = cotizacion.value.fecha_fin ? new Date(cotizacion.value.fecha_fin) : null;
    formEdit.motivo = '';
    // Las filas las arma CampoFasesOcupacion al abrir el modal, con las fechas guardadas
    formEdit.fases = [];
    erroresFasesEdit.value = {};
    formEdit.espacios = [];
    formEdit.servicios = [];
    submittedEdit.value = false;

    // Mapear espacios (tarifas) a la estructura de edición
    if (cotizacion.value.tarifas) {
        // Agrupar por espacio_id
        const espacioMap = {};
        cotizacion.value.tarifas.forEach(ta => {
            const espId = ta.espacio?.id || ta.espacio_id;
            if (!espacioMap[espId]) {
                espacioMap[espId] = {
                    espacio_id: espId,
                    dias: Number(ta.pivot?.dias || 1),
                    tarifa_id: ta.id,
                    precio_dia: Number(ta.pivot?.precio_aplicado || ta.precio_dia || 0)
                };
            } else {
                espacioMap[espId].dias += Number(ta.pivot?.dias || 0);
            }
        });
        formEdit.espacios = Object.values(espacioMap);
    }

    // Mapear servicios
    if (cotizacion.value.servicios) {
        formEdit.servicios = cotizacion.value.servicios.map(sv => ({
            servicio_id: sv.id || sv.servicio_id,
            cantidad: Number(sv.pivot?.cantidad || 1),
            dias: Number(sv.pivot?.dias || 1),
            precio: Number(sv.pivot?.precio_aplicado || sv.precio || 0)
        }));
    }

    // Cargar tarifas de cada espacio en el modal
    await cargarTarifasParaEdicion();
    await verificarDisponibilidadEdicion();
    await consultarOcupacionEdicion();
    showModalEdicion.value = true;
};

const formatFechaYMD = (date) => {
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

const verificarDisponibilidadEdicion = async () => {
    if (!formEdit.fecha_ini) return;
    const fechaIni = formatFechaYMD(formEdit.fecha_ini);
    const fechaFin = formatFechaYMD(formEdit.fecha_fin || formEdit.fecha_ini);
    // Sin fases a medias, el backend las valida y arma con ellas la ventana de ocupación
    const fases = fasesSinMedias(formEdit.fases) ? fasesPayload(formEdit.fases) : null;
    try {
        const res = await espacioServices.verificarDisponibilidad(fechaIni, fechaFin, cotizacion.value?.id, fases);
        const data = res.data?.data || res.data;
        espaciosOcupadosEditIds.value = data.espacios_ocupados_ids || [];
        espaciosOcupacionesEdit.value = data.ocupaciones || [];
        if (fases) erroresFasesEdit.value = {};
    } catch (err) {
        if (err.response?.status === 422) {
            erroresFasesEdit.value = erroresDeFases(err.response.data?.errors);
        } else {
            console.error('Error al verificar disponibilidad en edición:', err);
        }
    }
};

const consultarOcupacionEdicion = async () => {
    if (!formEdit.fecha_ini) return;
    const fechaIni = formatFechaYMD(formEdit.fecha_ini);
    const fechaFin = formatFechaYMD(formEdit.fecha_fin || formEdit.fecha_ini);
    try {
        const fases = fasesSinMedias(formEdit.fases) ? fasesPayload(formEdit.fases) : null;
        const res = await servicioServices.consultarOcupacion(fechaIni, fechaFin, cotizacion.value?.id, fases);
        const data = res.data?.data || res.data;
        const mapa = {};
        (data.comprometidos || []).forEach(item => {
            mapa[item.servicio_id] = item;
        });
        serviciosComprometidosEdit.value = mapa;
    } catch (err) {
        // 422: fases con observaciones, ya pintadas por la consulta de espacios
        if (err.response?.status !== 422) console.error('Error al consultar ocupación de servicios en edición:', err);
    }
};

const getInfoOcupacionEspacioEdit = (espacioId) => {
    const o = espaciosOcupacionesEdit.value.find(item => item.espacio_id === espacioId);
    if (!o) return 'Ocupado por evento con reserva o garantía confirmada.';
    return `Ocupado por ${o.cotizacion_codigo} del ${o.fecha_montaje} al ${o.fecha_desmontaje} (con montaje/desmontaje).`;
};

const getDetalleCompromisoServicioEdit = (servicioId) => {
    const comp = serviciosComprometidosEdit.value[servicioId];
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

const cargarTarifasParaEdicion = async () => {
    const espacioIds = [...new Set(formEdit.espacios.map(e => e.espacio_id))];
    for (const espId of espacioIds) {
        if (!tarifasPorEspacioEdit.value[espId]) {
            try {
                const { data } = await tarifaServices.obtenerPorEspacio(espId);
                tarifasPorEspacioEdit.value[espId] = data?.data || data || [];
            } catch (e) {
                tarifasPorEspacioEdit.value[espId] = [];
            }
        }
    }
};

const getTarifasOptionsEdit = (espacioId) => {
    const tarifas = tarifasPorEspacioEdit.value[espacioId] || [];
    // Filtrar por el evento seleccionado
    const eventoId = formEdit.tipo_evento_id;
    const filtradas = eventoId
        ? tarifas.filter(t => Number(t.evento_id) === Number(eventoId))
        : tarifas;
    return filtradas.map(t => ({
        id: t.id,
        label: `${t.evento?.descripcion || 'Evento'} • Bs ${Number(t.precio_dia).toLocaleString()}/d`,
        precio_dia: Number(t.precio_dia || 0)
    }));
};

const isEspacioInEdit = (espacioId) => {
    return formEdit.espacios.some(e => Number(e.espacio_id) === Number(espacioId));
};

const toggleEspacioEdicion = async (espacio) => {
    // Si el espacio está ocupado por otro evento confirmado, bloquear adición
    if (espaciosOcupadosEditIds.value.includes(espacio.id)) {
        toast.add({
            severity: 'error',
            summary: 'Espacio no disponible',
            detail: getInfoOcupacionEspacioEdit(espacio.id),
            life: 5000
        });
        return;
    }

    const idx = formEdit.espacios.findIndex(e => Number(e.espacio_id) === Number(espacio.id));
    if (idx > -1) {
        formEdit.espacios.splice(idx, 1);
    } else {
        // Cargar tarifas de este espacio si no están
        if (!tarifasPorEspacioEdit.value[espacio.id]) {
            try {
                const { data } = await tarifaServices.obtenerPorEspacio(espacio.id);
                tarifasPorEspacioEdit.value[espacio.id] = data?.data || data || [];
            } catch (e) {
                tarifasPorEspacioEdit.value[espacio.id] = [];
            }
        }
        const tarifasOpts = getTarifasOptionsEdit(espacio.id);
        formEdit.espacios.push({
            espacio_id: espacio.id,
            dias: 1,
            tarifa_id: tarifasOpts.length > 0 ? tarifasOpts[0].id : null,
            precio_dia: tarifasOpts.length > 0 ? tarifasOpts[0].precio_dia : 0
        });
    }
};

const eliminarEspacioEdicion = (idx) => {
    formEdit.espacios.splice(idx, 1);
};

// Servicios en edición
const isServicioInEdit = (servicioId) => {
    return formEdit.servicios.some(s => Number(s.servicio_id) === Number(servicioId));
};

const getServicioEditData = (servicioId) => {
    const found = formEdit.servicios.find(s => Number(s.servicio_id) === Number(servicioId));
    return found || { cantidad: 1, dias: 1, precio: 0 };
};

const toggleServicioEdicion = (servicio) => {
    const idx = formEdit.servicios.findIndex(s => Number(s.servicio_id) === Number(servicio.id));
    if (idx > -1) {
        formEdit.servicios.splice(idx, 1);
    } else {
        const comp = serviciosComprometidosEdit.value[servicio.id];
        if (comp && comp.stock !== null && comp.stock > 0 && comp.disponible <= 0) {
            toast.add({
                severity: 'error',
                summary: 'Stock Agotado',
                detail: `No hay inventario disponible de "${servicio.nombre}" para estas fechas. Todo el stock (${comp.stock} ${comp.unidad}) está reservado por otros eventos.`,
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
        formEdit.servicios.push({
            servicio_id: servicio.id,
            cantidad: 1,
            dias: servicio.porEv ? 1 : 1,
            precio: Number(servicio.precio || 0)
        });
    }
};

const calcularServicioEditSubtotal = (servicio) => {
    const data = getServicioEditData(servicio.id);
    if (servicio.porEv) return (data.cantidad || 0) * (data.precio || 0);
    return (data.cantidad || 0) * (data.precio || 0) * (data.dias || 1);
};

const calcularTotalServiciosEdit = computed(() => {
    return formEdit.servicios.reduce((sum, s) => {
        const sv = serviciosDisponibles.value.find(sv => Number(sv.id) === Number(s.servicio_id));
        if (sv?.porEv) return sum + (s.cantidad || 0) * (s.precio || 0);
        return sum + (s.cantidad || 0) * (s.precio || 0) * (s.dias || 1);
    }, 0);
});

const calcularTotalEdit = computed(() => {
    // Total espacios
    const totalEspacios = formEdit.espacios.reduce((sum, e) => {
        return sum + (e.precio_dia || 0) * (e.dias || 0);
    }, 0);
    return totalEspacios + calcularTotalServiciosEdit.value;
});

const cerrarModalEdicion = () => {
    if (savingEdit.value) return;
    showModalEdicion.value = false;
};

// Reactividad de fechas: Actualizar días automáticamente y re-verificar disponibilidad. Solo si las cambia el
// usuario: al abrir el modal (aún oculto) se conservan los días guardados
watch([() => formEdit.fecha_ini, () => formEdit.fecha_fin], ([newIni, newFin]) => {
    if (showModalEdicion.value && newIni && newFin) {
        const diffTime = Math.abs(newFin - newIni);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1; // +1 para ser inclusivo

        if (diffDays > 0) {
            // Actualizar días en espacios
            formEdit.espacios.forEach(esp => {
                esp.dias = diffDays;
            });
            // Actualizar días en servicios (los que no son por evento)
            formEdit.servicios.forEach(s => {
                const sv = serviciosDisponibles.value.find(serv => Number(serv.id) === Number(s.servicio_id));
                if (sv && !sv.porEv) {
                    s.dias = diffDays;
                }
            });
        }
        verificarDisponibilidadEdicion();
        consultarOcupacionEdicion();
    }
}, { deep: true });

// Al cambiar una fase se vuelve a validar y a consultar la disponibilidad
watch(() => formEdit.fases, (fases) => {
    if (showModalEdicion.value && fasesSinMedias(fases)) {
        verificarDisponibilidadEdicion();
        consultarOcupacionEdicion();
    }
});

const guardarVersionEditada = async () => {
    submittedEdit.value = true;

    if (!formEdit.motivo || formEdit.motivo.trim() === '') {
        toast.add({
            severity: 'warn',
            summary: 'Motivo requerido',
            detail: 'Debes describir el motivo del cambio para registrar la modificación.',
            life: 5000
        });
        return;
    }

    try {
        savingEdit.value = true;

        // Construir payload para actualización
        const payload = {
            nombre_evento: formEdit.nombre_evento,
            descripcion: formEdit.descripcion,
            fecha_ini: formatFechaYMD(formEdit.fecha_ini),
            fecha_fin: formatFechaYMD(formEdit.fecha_fin),
            evento_id: formEdit.tipo_evento_id,
            fases: fasesPayload(formEdit.fases),
            motivo: formEdit.motivo,
            tarifas: formEdit.espacios.flatMap(e => {
                const items = [];
                const tarifaId = e.tarifa_id;
                const dias = e.dias || 1;
                const precioDia = e.precio_dia;
                if (tarifaId && dias > 0 && precioDia > 0) {
                    items.push({
                        id: tarifaId,
                        dias: dias,
                        precio_aplicado: precioDia
                    });
                }
                return items;
            }),
            servicios: formEdit.servicios.map(s => ({
                id: s.servicio_id,
                cantidad: s.cantidad || 1,
                dias: s.dias || 1,
                precio_aplicado: s.precio || 0
            }))
        };

        // Con los datos base cerrados solo se envían las fases
        await cotizacionServices.actualizar(cotizacion.value.id, motivoCierre.value ? { fases: payload.fases, motivo: payload.motivo } : payload);

        toast.add({
            severity: 'success',
            summary: 'Versión guardada',
            detail: 'La cotización ha sido actualizada correctamente. Los cambios quedaron registrados.',
            life: 5000
        });

        showModalEdicion.value = false;
        savingEdit.value = false;

        // Recargar la cotización para reflejar los cambios
        const res = await cotizacionServices.mostrar(cotizacion.value.id);
        cotizacion.value = res.data;

    } catch (e) {
        savingEdit.value = false;
        erroresFasesEdit.value = erroresDeFases(e.response?.data?.errors);
        const detail = e.response?.data?.message || 'No se pudo guardar la versión actualizada.';
        toast.add({ severity: 'error', summary: 'Error', detail, life: 5000 });
    }
};

const printing = ref(false);

const reimprimirCotizacion = async () => {
    if (!cotizacion.value) return;
    try {
        printing.value = true;

        // Si ya existe una URL previa, la liberamos
        if (pdfUrl.value) {
            window.URL.revokeObjectURL(pdfUrl.value);
            pdfUrl.value = null;
        }

        const response = await cotizacionServices.imprimir(cotizacion.value.id);
        const blob = new Blob([response.data], { type: 'application/pdf' });
        pdfUrl.value = window.URL.createObjectURL(blob);

        showPdfPreview.value = true;
        toast.add({ severity: 'success', summary: 'Éxito', detail: 'Vista previa generada', life: 2000 });
    } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo generar el documento.', life: 5000 });
    } finally {
        printing.value = false;
    }
};

const downloadPdfPreview = () => {
    if (!pdfUrl.value) return;
    const link = document.createElement('a');
    link.href = pdfUrl.value;
    link.setAttribute('download', `${cotizacion.value?.codigo || 'Cotizacion'}.pdf`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

const printPdfPreview = () => {
    if (!pdfUrl.value) return;
    const iframe = document.querySelector('iframe');
    if (iframe) {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    } else {
        window.open(pdfUrl.value, '_blank').print();
    }
};

// Limpieza al cerrar el modal (u ocultarlo)
watch(showPdfPreview, (newVal) => {
    if (!newVal && pdfUrl.value) {
        window.URL.revokeObjectURL(pdfUrl.value);
        pdfUrl.value = null;
    }
});

// Manejadores para Ficha de Reserva Oficial (PDF Art. 40)
const loadingFichaPdf = ref(false);
const fichaPdfUrl = ref(null);

const abrirFichaReserva = async () => {
    if (!cotizacion.value) return;
    try {
        loadingFichaPdf.value = true;
        showModalFichaReserva.value = true;

        if (fichaPdfUrl.value) {
            window.URL.revokeObjectURL(fichaPdfUrl.value);
            fichaPdfUrl.value = null;
        }

        const response = await cotizacionServices.getFichaReservaPdf(cotizacion.value.id);
        const blob = new Blob([response.data], { type: 'application/pdf' });
        fichaPdfUrl.value = window.URL.createObjectURL(blob);
    } catch (e) {
        console.error('Error al generar Ficha de Reserva PDF:', e);
        toast.add({ severity: 'error', summary: 'Error', detail: 'No se pudo generar la Ficha de Reserva oficial en PDF.', life: 4000 });
        showModalFichaReserva.value = false;
    } finally {
        loadingFichaPdf.value = false;
    }
};

const downloadFichaPdf = () => {
    if (!fichaPdfUrl.value) return;
    const link = document.createElement('a');
    link.href = fichaPdfUrl.value;
    const cod = cotizacion.value?.reserva?.codigo || cotizacion.value?.codigo || 'Ficha_Reserva';
    link.setAttribute('download', `${cod.replace(/[\/\\]/g, '-')}.pdf`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};

const printFichaPdf = () => {
    if (!fichaPdfUrl.value) return;
    const iframe = document.getElementById('iframe-ficha-reserva');
    if (iframe && iframe.contentWindow) {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    } else {
        window.open(fichaPdfUrl.value, '_blank').print();
    }
};

watch(showModalFichaReserva, (newVal) => {
    if (!newVal && fichaPdfUrl.value) {
        window.URL.revokeObjectURL(fichaPdfUrl.value);
        fichaPdfUrl.value = null;
    }
});

import { onUnmounted } from 'vue';
onUnmounted(() => {
    if (pdfUrl.value) {
        window.URL.revokeObjectURL(pdfUrl.value);
    }
    if (fichaPdfUrl.value) {
        window.URL.revokeObjectURL(fichaPdfUrl.value);
    }
});
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar {
    display: none;
}

.hide-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
