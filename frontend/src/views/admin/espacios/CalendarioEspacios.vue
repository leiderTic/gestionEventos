<template>
    <div class="flex flex-col gap-5">
        <!-- Modal de Detalle -->
        <ModalDetalleOcupacion v-model:visible="modalDetalleVisible" :evento="eventoSeleccionado" />

        <!-- PANEL DE MÉTRICAS EJECUTIVAS DEL PERÍODO (Datos Claros y Transparentes) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <!-- 1. Espacios con Reserva -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between transition-all hover:border-primary/40">
                <div class="min-w-0 pr-2">
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">
                        Espacios Reservados
                    </span>
                    <div class="text-2xl font-black text-surface-900 dark:text-surface-0 mt-0.5 tracking-tight">
                        {{ metricasPeriodo.totalEspacios }}
                        <span class="text-xs font-semibold text-surface-500 font-normal">espacio{{ metricasPeriodo.totalEspacios === 1 ? '' : 's' }}</span>
                    </div>
                    <span class="text-xs text-surface-500 dark:text-surface-400 block truncate mt-0.5">
                        con anticipo validado en {{ tituloMes }}
                    </span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 border border-primary/20 shadow-xs">
                    <i class="pi pi-building text-xl"></i>
                </div>
            </div>

            <!-- 2. Días con Ocupación -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between transition-all hover:border-amber-500/40">
                <div class="min-w-0 pr-2">
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">
                        Días con Ocupación
                    </span>
                    <div class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-0.5 tracking-tight">
                        {{ metricasPeriodo.diasConOcupacion }}
                        <span class="text-xs font-semibold text-surface-500 font-normal">días</span>
                    </div>
                    <span class="text-xs text-surface-500 dark:text-surface-400 block truncate mt-0.5">
                        reservados (evento o montaje) en el mes
                    </span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20 shadow-xs">
                    <i class="pi pi-calendar text-xl"></i>
                </div>
            </div>

            <!-- 3. Eventos Confirmados -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between transition-all hover:border-emerald-500/40">
                <div class="min-w-0 pr-2">
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">
                        Eventos Confirmados
                    </span>
                    <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-0.5 tracking-tight">
                        {{ metricasPeriodo.totalCotizaciones }}
                        <span class="text-xs font-semibold text-surface-500 font-normal">evento{{ metricasPeriodo.totalCotizaciones === 1 ? '' : 's' }}</span>
                    </div>
                    <span class="text-xs text-surface-500 dark:text-surface-400 block truncate mt-0.5">
                        {{ metricasPeriodo.totalEnCotizacion }} más en cotización
                    </span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20 shadow-xs">
                    <i class="pi pi-check-circle text-xl"></i>
                </div>
            </div>

            <!-- 4. Espacio Más Solicitado -->
            <div class="p-4 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-xs flex items-center justify-between transition-all hover:border-purple-500/40">
                <div class="min-w-0 pr-2">
                    <span class="text-xs font-bold text-surface-600 dark:text-surface-300 block">
                        Espacio Más Solicitado
                    </span>
                    <div class="text-sm font-black text-surface-900 dark:text-surface-0 mt-1 block truncate leading-snug">
                        {{ metricasPeriodo.espacioMasDemandado || 'Sin reservas activas' }}
                    </div>
                    <span class="text-xs text-surface-500 dark:text-surface-400 block truncate mt-0.5">
                        {{ metricasPeriodo.diasEspacioMasDemandado ? `${metricasPeriodo.diasEspacioMasDemandado} días de actividad este mes` : 'período sin ocupación' }}
                    </span>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 border border-purple-500/20 shadow-xs">
                    <i class="pi pi-star text-xl"></i>
                </div>
            </div>
        </div>

        <!-- Card Principal del Calendario -->
        <div class="card p-0 bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-800 rounded-2xl shadow-sm overflow-hidden">
            
            <!-- HEADER TOOLBAR UNIFICADO: NAVEGACIÓN Y VISTAS -->
            <div class="p-4 sm:px-6 flex flex-col md:flex-row items-center justify-between gap-4 border-b border-surface-200 dark:border-surface-800 bg-surface-50/50 dark:bg-surface-800/30">
                <!-- Controles Izquierda: Navegación & Título de Período integrados -->
                <div class="flex items-center gap-3 w-full md:w-auto justify-start">
                    <div class="inline-flex rounded-xl shadow-xs border border-surface-300 dark:border-surface-700 overflow-hidden bg-surface-0 dark:bg-surface-800">
                        <Button icon="pi pi-chevron-left" text severity="secondary" size="small" class="!px-3 !py-2"
                            @click="irPeriodoAnterior" v-tooltip.top="'Período anterior'" />
                        <Button label="Hoy" text severity="secondary" size="small" class="!px-3.5 !py-2 font-bold text-xs border-x border-surface-200 dark:border-surface-700"
                            @click="irAHoy" />
                        <Button icon="pi pi-chevron-right" text severity="secondary" size="small" class="!px-3 !py-2"
                            @click="irPeriodoSiguiente" v-tooltip.top="'Período siguiente'" />
                    </div>

                    <div class="flex items-center gap-2">
                        <h2 class="font-black text-xl sm:text-2xl text-surface-900 dark:text-surface-0 tracking-tight capitalize m-0">
                            {{ tituloPeriodo }}
                        </h2>
                        <DatePicker v-model="fechaSalto" view="month" dateFormat="mm/yy" class="w-28 hidden sm:block"
                            inputClass="!py-1 !px-2 text-xs font-bold text-center !border-surface-300 dark:!border-surface-700 !rounded-lg"
                            placeholder="Saltar a..." @date-select="onMesSeleccionado" />
                    </div>
                </div>

                <!-- Selector de Vista Derecha: Mes, Semana, Lista -->
                <div class="flex items-center bg-surface-100 dark:bg-surface-800/80 p-1 rounded-xl w-full md:w-auto justify-center border border-surface-200 dark:border-surface-700">
                    <button type="button" @click="vistaActual = 'mes'"
                        :class="vistaActual === 'mes' ? 'bg-primary text-primary-contrast shadow-xs' : 'text-surface-600 dark:text-surface-400 hover:text-surface-900 dark:hover:text-surface-100'"
                        class="px-4 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-2">
                        <i class="pi pi-calendar text-xs"></i>
                        <span>Mes</span>
                    </button>
                    <button type="button" @click="vistaActual = 'semana'"
                        :class="vistaActual === 'semana' ? 'bg-primary text-primary-contrast shadow-xs' : 'text-surface-600 dark:text-surface-400 hover:text-surface-900 dark:hover:text-surface-100'"
                        class="px-4 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-2">
                        <i class="pi pi-calendar-plus text-xs"></i>
                        <span>Semana</span>
                    </button>
                    <button type="button" @click="vistaActual = 'lista'"
                        :class="vistaActual === 'lista' ? 'bg-primary text-primary-contrast shadow-xs' : 'text-surface-600 dark:text-surface-400 hover:text-surface-900 dark:hover:text-surface-100'"
                        class="px-4 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer flex items-center gap-2">
                        <i class="pi pi-list text-xs"></i>
                        <span>Lista</span>
                    </button>
                </div>
            </div>

            <!-- FILTROS Y AJUSTES RÁPIDOS -->
            <div class="p-3 sm:px-6 flex flex-wrap items-center justify-between gap-3 border-b border-surface-200 dark:border-surface-800 text-xs bg-surface-0 dark:bg-surface-900">
                <!-- Filtro por Bloque -->
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-bold text-surface-600 dark:text-surface-300 text-xs flex items-center gap-1 mr-1">
                        <i class="pi pi-filter text-xs text-surface-400"></i>
                        <span>Bloque:</span>
                    </span>
                    <button type="button"
                        class="px-3 py-1 rounded-full text-xs font-bold transition-all border cursor-pointer"
                        :class="filtroBloque === null 
                            ? 'bg-surface-900 text-surface-0 dark:bg-surface-100 dark:text-surface-900 border-transparent shadow-xs' 
                            : 'bg-transparent text-surface-600 dark:text-surface-400 border-surface-300 dark:border-surface-700 hover:bg-surface-100 dark:hover:bg-surface-800'"
                        @click="filtroBloque = null">
                        Todos
                    </button>
                    <button v-for="b in bloques" :key="b.id" type="button"
                        class="px-3 py-1 rounded-full text-xs font-bold transition-all border cursor-pointer flex items-center gap-1.5"
                        :class="{ 'text-white': filtroBloque === b.id }"
                        :style="filtroBloque === b.id ? { backgroundColor: b.color, borderColor: b.color } : { borderColor: b.color + '80', color: b.color }"
                        @click="filtroBloque = filtroBloque === b.id ? null : b.id">
                        <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: b.color }"></span>
                        <span>{{ b.descripcion }}</span>
                    </button>
                </div>

                <!-- Opciones Derecha: Checkbox Montaje/Desmontaje & Total -->
                <div class="flex items-center gap-4 flex-wrap">
                    <div class="flex items-center gap-2 bg-surface-50 dark:bg-surface-800/50 px-3 py-1.5 rounded-xl border border-surface-200 dark:border-surface-700">
                        <Checkbox v-model="incluirMontajeDesmontaje" binary inputId="chkMontaje" />
                        <label for="chkMontaje" class="cursor-pointer text-xs font-semibold text-surface-700 dark:text-surface-300 select-none flex items-center gap-1.5">
                            <span>Incluir montaje y desmontaje</span>
                        </label>
                    </div>

                    <div class="text-surface-500 dark:text-surface-400 text-xs flex items-center gap-1.5 font-medium">
                        <i v-if="cargando" class="pi pi-spin pi-spinner text-primary"></i>
                        <span><strong>{{ eventosFiltrados.length }}</strong> ocupaciones en el período</span>
                    </div>
                </div>
            </div>

            <!-- VISTA 1: MES (GRID CALENDARIO CON BARRAS HORIZONTALES CONTINUAS) -->
            <div v-if="vistaActual === 'mes'" class="p-3 sm:p-5">
                <div class="border border-surface-200 dark:border-surface-800 rounded-xl overflow-hidden shadow-xs bg-surface-0 dark:bg-surface-900">
                    <!-- Cabecera de Días de la Semana -->
                    <div class="grid grid-cols-7 border-b border-surface-200 dark:border-surface-800 bg-surface-100/70 dark:bg-surface-800/60 divide-x divide-surface-200 dark:divide-surface-800">
                        <div v-for="dia in diasSemana" :key="dia.corto"
                            class="py-2.5 text-center font-black text-xs uppercase tracking-wider text-surface-700 dark:text-surface-200">
                            <span class="hidden md:inline">{{ dia.largo }}</span>
                            <span class="md:hidden">{{ dia.corto }}</span>
                        </div>
                    </div>

                    <!-- Filas Semanales con Barras Continuas de Ocupación -->
                    <div class="divide-y divide-surface-200 dark:divide-surface-800">
                        <div v-for="semana in semanasMes" :key="'sem-row-' + semana.numero"
                            class="relative w-full overflow-hidden"
                            :style="{ minHeight: `${altoSemanaMes(semana)}px` }">

                            <!-- Grilla de Fondo: 7 Celdas de Días -->
                            <div class="grid grid-cols-7 divide-x divide-surface-200 dark:divide-surface-800 absolute inset-0 pointer-events-none">
                                <div v-for="(celda, col) in semana.dias" :key="'bg-celda-' + celda.fechaIso"
                                    class="h-full p-2 flex flex-col justify-between transition-colors pointer-events-auto"
                                    :class="[
                                        celda.esMesActual ? 'bg-surface-0 dark:bg-surface-900' : 'bg-surface-50/60 dark:bg-surface-800/25',
                                        celda.esHoy ? '!bg-primary-50/40 dark:!bg-primary-950/20' : ''
                                    ]">
                                    <!-- Cabecera del Día -->
                                    <div class="flex justify-between items-center select-none">
                                        <span v-if="celda.esHoy" class="px-1.5 py-0.5 rounded text-xs font-black uppercase bg-primary text-primary-contrast tracking-wider">
                                            Hoy
                                        </span>
                                        <span v-else></span>
                                        <span class="text-xs sm:text-sm font-extrabold"
                                            :class="celda.esHoy ? 'text-primary' : (celda.esMesActual ? 'text-surface-800 dark:text-surface-200' : 'text-surface-400 opacity-60')">
                                            {{ celda.dia }}
                                        </span>
                                    </div>
                                    <!-- Ocupaciones que no caben en la celda: abre la semana de ese día -->
                                    <button v-if="semana.ocultos[col]" type="button"
                                        class="self-start text-xs font-bold text-primary hover:underline cursor-pointer"
                                        @click="verMasDia(celda)">
                                        +{{ semana.ocultos[col] }} más
                                    </button>
                                </div>
                            </div>

                            <!-- Capa Superior: Barras Horizontales Continuas -->
                            <div class="relative w-full h-full pointer-events-none">
                                <div v-for="seg in semana.segmentos.filter((sg) => sg.lane < MAX_CARRILES_MES)" :key="seg.id"
                                    class="absolute h-[24px] pointer-events-auto cursor-pointer transition-all hover:brightness-110 hover:shadow-md flex items-center px-2 z-10 text-white font-bold text-xs select-none shadow-xs overflow-hidden"
                                    :class="[
                                        colorEvento(seg.evento),
                                        seg.continuaAntes ? 'rounded-l-none' : 'rounded-l-md',
                                        seg.continuaDespues ? 'rounded-r-none' : 'rounded-r-md'
                                    ]"
                                    :style="{
                                        left: `calc(${(seg.startIndex * 100) / 7}% + 3px)`,
                                        width: `calc(${(seg.spanCols * 100) / 7}% - 6px)`,
                                        top: `${36 + seg.lane * 28}px`
                                    }"
                                    @click="abrirDetalle(seg.evento)"
                                    v-tooltip.top="getTooltipSegmento(seg)">
                                    <!-- Días fuera del evento: cada fase con su tono sobre la barra -->
                                    <span v-for="t in seg.tonos" :key="t.col" class="absolute inset-y-0 pointer-events-none franjas-fase" :class="t.tono" :style="{ left: `${(t.col * 100) / seg.spanCols}%`, width: `${100 / seg.spanCols}%` }">
                                    <span class="absolute inset-x-0 bottom-0 h-1.5" :class="t.banda"></span>
                                </span>

                                    <i v-if="seg.continuaAntes" class="relative pi pi-angle-left mr-1 text-xs opacity-80 shrink-0"></i>
                                    <i :class="presentacionEstado(seg.evento.estado_codigo).icon" class="relative text-xs mr-1.5 shrink-0"></i>

                                    <!-- Título del Espacio y Cotización -->
                                    <span class="relative truncate flex-1 uppercase tracking-tight text-xs leading-none">
                                        {{ seg.evento.espacio_nombre }}
                                        <span v-if="seg.spanCols >= 2" class="opacity-85 font-normal tracking-normal ml-1.5">
                                            &bull; {{ seg.evento.cotizacion_codigo }}
                                        </span>
                                        <span v-if="seg.spanCols >= 4" class="opacity-75 font-normal normal-case ml-1.5">
                                            ({{ seg.evento.cliente }})
                                        </span>
                                    </span>

                                    <i v-if="seg.continuaDespues" class="relative pi pi-angle-right ml-1 text-xs opacity-80 shrink-0"></i>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            <!-- VISTA 2: SEMANA (VISTA DE LÍNEA DE TIEMPO CON BARRAS CONTINUAS Y DETALLE) -->
            <div v-else-if="vistaActual === 'semana'" class="p-3 sm:p-5">
                <div class="border border-surface-200 dark:border-surface-800 rounded-xl overflow-hidden shadow-xs bg-surface-0 dark:bg-surface-900">
                    <!-- Cabecera de Días de la Semana -->
                    <div class="grid grid-cols-7 border-b border-surface-200 dark:border-surface-800 bg-surface-50 dark:bg-surface-800/50">
                        <div v-for="celda in celdasSemana" :key="'sem-h-' + celda.fechaIso"
                            class="py-3 px-2 text-center"
                            :class="celda.esHoy ? 'bg-primary-50/60 dark:bg-primary-950/30' : ''">
                            <div class="font-bold text-xs uppercase tracking-wider text-surface-600 dark:text-surface-300">
                                {{ celda.nombreDia }}
                            </div>
                            <div class="font-black text-xl text-surface-900 dark:text-surface-0 mt-0.5"
                                :class="{ 'text-primary': celda.esHoy }">
                                {{ celda.dia }}
                            </div>
                        </div>
                    </div>

                    <!-- Fila de Barras Continuas de la Semana -->
                    <div v-if="semanaActivaCalculada" class="relative w-full border-b border-surface-200 dark:border-surface-800"
                        :style="{ minHeight: `${Math.max(100, 20 + semanaActivaCalculada.maxLanes * 36 + 10)}px` }">
                        
                        <!-- Grilla de fondo de la semana -->
                        <div class="grid grid-cols-7 divide-x divide-surface-200 dark:divide-surface-800 absolute inset-0 pointer-events-none">
                            <div v-for="celda in semanaActivaCalculada.dias" :key="'sem-bg-' + celda.fechaIso"
                                class="h-full"
                                :class="celda.esHoy ? 'bg-primary-50/20 dark:bg-primary-950/10' : ''">
                            </div>
                        </div>

                        <!-- Barras Continuas de Ocupación en la Semana -->
                        <div class="relative w-full h-full pointer-events-none p-2"
                            :style="{ minHeight: `${Math.max(100, 20 + semanaActivaCalculada.maxLanes * 36 + 10)}px` }">
                            <div v-for="seg in semanaActivaCalculada.segmentos" :key="seg.id"
                                class="absolute h-[30px] pointer-events-auto cursor-pointer transition-all hover:brightness-110 hover:shadow-md flex items-center px-2.5 z-10 text-white font-bold text-xs select-none shadow-xs overflow-hidden"
                                :class="[
                                    colorEvento(seg.evento),
                                    seg.continuaAntes ? 'rounded-l-none' : 'rounded-l-lg',
                                    seg.continuaDespues ? 'rounded-r-none' : 'rounded-r-lg'
                                ]"
                                :style="{
                                    left: `calc(${(seg.startIndex * 100) / 7}% + 4px)`,
                                    width: `calc(${(seg.spanCols * 100) / 7}% - 8px)`,
                                    top: `${10 + seg.lane * 36}px`
                                }"
                                @click="abrirDetalle(seg.evento)"
                                v-tooltip.top="getTooltipSegmento(seg)">
                                <span v-for="t in seg.tonos" :key="t.col" class="absolute inset-y-0 pointer-events-none franjas-fase" :class="t.tono" :style="{ left: `${(t.col * 100) / seg.spanCols}%`, width: `${100 / seg.spanCols}%` }">
                                    <span class="absolute inset-x-0 bottom-0 h-1.5" :class="t.banda"></span>
                                </span>

                                <i v-if="seg.continuaAntes" class="relative pi pi-angle-left mr-1.5 text-xs opacity-80 shrink-0"></i>
                                <i :class="presentacionEstado(seg.evento.estado_codigo).icon" class="relative text-xs mr-2 shrink-0"></i>

                                <span class="relative truncate flex-1 uppercase tracking-tight text-xs leading-none">
                                    {{ seg.evento.espacio_nombre }}
                                    <span class="opacity-90 font-normal normal-case tracking-normal ml-2">
                                        &bull; {{ seg.evento.cotizacion_codigo }} &bull; {{ seg.evento.cliente }}
                                    </span>
                                </span>

                                <i v-if="seg.continuaDespues" class="relative pi pi-angle-right ml-1.5 text-xs opacity-80 shrink-0"></i>
                            </div>

                            <div v-if="semanaActivaCalculada.segmentos.length === 0" class="text-center py-10 text-surface-400 text-xs italic">
                                No hay ocupaciones en los espacios durante esta semana.
                            </div>
                        </div>
                    </div>

                    <!-- Desglose Diario Detallado por Columnas -->
                    <div class="grid grid-cols-7 divide-x divide-surface-200 dark:divide-surface-800 min-h-[240px]">
                        <div v-for="celda in celdasSemana" :key="'sem-col-' + celda.fechaIso"
                            class="p-2.5 flex flex-col gap-2"
                            :class="celda.esHoy ? 'bg-primary-50/15 dark:bg-primary-950/10' : ''">
                            <span class="text-xs font-bold text-surface-500 uppercase tracking-wider block text-center pb-1 border-b border-surface-100 dark:border-surface-800">
                                {{ textoOcupaciones(getEventosPorDia(celda.fechaIso).length) }}
                            </span>

                            <div v-for="ev in getEventosPorDia(celda.fechaIso)" :key="'sem-col-ev-' + ev.id + '-' + celda.fechaIso"
                                class="p-2 rounded-lg text-white font-bold text-xs cursor-pointer shadow-xs transition-transform hover:scale-[1.02]"
                                :class="colorEvento(ev)"
                                @click="abrirDetalle(ev)">
                                <div class="uppercase tracking-tight font-black text-xs leading-tight mb-0.5 truncate">
                                    {{ ev.espacio_nombre }}
                                </div>
                                <div class="text-xs opacity-90 truncate leading-snug">
                                    {{ ev.cotizacion_codigo }}
                                </div>
                                <div class="mt-1">
                                    <span class="text-xs px-1.5 py-0.5 rounded font-bold" :class="faseDelDia(ev, celda.fechaIso) === 'Evento' ? 'bg-white/25' : 'bg-black/25'">
                                        {{ faseDelDia(ev, celda.fechaIso) }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="getEventosPorDia(celda.fechaIso).length === 0" class="text-center py-8 text-surface-400 text-xs italic opacity-60">
                                Libre
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- VISTA 3: LISTA CRONOLÓGICA (DATATABLE) -->
            <div v-else class="p-3 sm:p-5">
                <DataTable :value="eventosFiltrados" stripedRows paginator :rows="15"
                    class="p-datatable-sm" responsiveLayout="scroll">
                    <template #empty>
                        <div class="p-8 text-center text-surface-400">
                            <i class="pi pi-calendar-times text-4xl mb-2"></i>
                            <p class="font-semibold text-sm">No hay ocupaciones registradas en este período.</p>
                        </div>
                    </template>
                    <Column field="espacio_nombre" header="Espacio Institucional" sortable>
                        <template #body="{ data }">
                            <div class="flex items-center gap-2.5">
                                <span class="w-3.5 h-3.5 rounded-full shrink-0 shadow-xs" :class="colorEvento(data)"></span>
                                <span class="font-bold text-surface-900 dark:text-surface-0">{{ data.espacio_nombre }}</span>
                                <Tag v-if="data.bloque_nombre" :value="'Bloque ' + data.bloque_nombre"
                                    :style="{ backgroundColor: (data.bloque_color || '#64748b') + '15', color: data.bloque_color || '#64748b' }"
                                    class="text-xs !py-0.2 !px-2 uppercase font-bold" />
                            </div>
                        </template>
                    </Column>
                    <Column field="cotizacion_codigo" header="Expediente / Evento" sortable>
                        <template #body="{ data }">
                            <div class="font-bold text-xs text-surface-900 dark:text-surface-0">{{ data.cotizacion_codigo }}</div>
                            <div class="text-xs text-surface-500 truncate max-w-xs">{{ data.cotizacion_descripcion }}</div>
                        </template>
                    </Column>
                    <Column field="cliente" header="Cliente / Contacto" sortable>
                        <template #body="{ data }">
                            <div class="text-xs font-bold text-surface-800 dark:text-surface-100">{{ data.cliente }}</div>
                            <div v-if="data.contacto" class="text-xs text-surface-500">{{ data.contacto }}</div>
                        </template>
                    </Column>
                    <Column header="Etapa" sortable field="estado_nombre">
                        <template #body="{ data }">
                            <Tag :value="data.estado_nombre" :icon="presentacionEstado(data.estado_codigo).icon" :severity="presentacionEstado(data.estado_codigo).severity" class="text-xs" />
                        </template>
                    </Column>
                    <Column header="Cronograma Oficial" sortable field="fecha_ini">
                        <template #body="{ data }">
                            <div class="text-xs font-bold text-primary">
                                {{ formatFecha(data.fecha_ini) }} &rarr; {{ formatFecha(data.fecha_fin) }}
                            </div>
                            <div class="text-xs text-surface-500 mt-0.5">
                                Ocupa el espacio: {{ formatFecha(data.fecha_montaje) }} &rarr; {{ formatFecha(data.fecha_desmontaje) }}
                            </div>
                        </template>
                    </Column>
                    <Column header="Acciones" class="text-right w-24">
                        <template #body="{ data }">
                            <Button icon="pi pi-eye" rounded text severity="secondary" size="small"
                                @click="abrirDetalle(data)" v-tooltip.top="'Ver Detalle Completo'" />
                        </template>
                    </Column>
                </DataTable>
            </div>

            <!-- FOOTER LEYENDA INSTITUCIONAL -->
            <div class="p-4 sm:px-5 border-t border-surface-200 dark:border-surface-800 flex flex-wrap items-center gap-4 text-xs text-surface-500 bg-surface-50/50 dark:bg-surface-800/30">
                <span class="font-bold uppercase tracking-wider text-surface-700 dark:text-surface-300">Convenciones:</span>
                <div class="flex items-center gap-1.5">
                    <span class="w-4 h-4 rounded" :class="colorEvento({ reservada: false })"></span>
                    <span>En cotización: anticipo sin validar (no bloquea el espacio)</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-4 h-4 rounded" :class="colorEvento({ reservada: true })"></span>
                    <span>Reservado: anticipo validado por UAF</span>
                </div>
                <!-- Fases de ocupación: muestra con el rayado y la franja de color de cada una -->
                <div v-for="fase in fasesCatalogo" :key="fase.id" class="flex items-center gap-1.5">
                    <span class="relative w-6 h-4 rounded-sm overflow-hidden" :class="colorEvento({ reservada: false })">
                        <span class="absolute inset-0 franjas-fase" :class="presentacionFase(fase.codigo).tono"></span>
                        <span class="absolute inset-x-0 bottom-0 h-1.5" :class="presentacionFase(fase.codigo).banda"></span>
                    </span>
                    <span>{{ fase.nombre }}</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="relative w-6 h-4 rounded-sm overflow-hidden" :class="colorEvento({ reservada: false })">
                        <span class="absolute inset-0 franjas-fase" :class="presentacionFase(null).tono"></span>
                        <span class="absolute inset-x-0 bottom-0 h-1.5" :class="presentacionFase(null).banda"></span>
                    </span>
                    <span>Sin fecha definida (día de margen o entre fases)</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-6 h-4 rounded-sm" :class="colorEvento({ reservada: false })"></span>
                    <span>Días del evento</span>
                </div>
                <span class="italic text-surface-400 ml-auto">El ícono de cada barra indica la etapa del expediente</span>
            </div>

        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { presentacionEstado } from '@/utils/cotizacionProcesos';
import { presentacionFase, tramoDelDia } from '@/utils/fasesOcupacion';
import cotizacionServices from '@/services/cotizacion.services';
import espacioServices from '@/services/espacio.services';
import bloqueServices from '@/services/bloque.services';
import ModalDetalleOcupacion from '@/components/espacios/ModalDetalleOcupacion.vue';

const avisar = useAvisar();

// Color de la barra por la etapa del expediente (regla de color de los Tag: warn = Comercial, info = UAF / Legal)
// Verde: cotización sin anticipo validado (no bloquea el espacio) · Rojo: reservada (UAF validó el anticipo mínimo)
const COLOR_RESERVADA = 'bg-red-600';
const COLOR_EN_COTIZACION = 'bg-emerald-600';
// Carriles visibles por semana en la vista Mes; el resto se resume en "+N más"
const MAX_CARRILES_MES = 4;

// Estado general reactivo (Completamente dinámico desde base de datos y fecha del sistema)
const cargando = ref(false);
const vistaActual = ref('mes'); // 'mes' | 'semana' | 'lista'
const fechaReferencia = ref(new Date()); // Fecha base inicializada con la fecha actual del sistema
const fechaSalto = ref(null);
const eventos = ref([]);
const bloques = ref([]);

// Filtros
const filtroBloque = ref(null);
const incluirMontajeDesmontaje = ref(true);

// Modal de Detalle
const modalDetalleVisible = ref(false);
const eventoSeleccionado = ref(null);

const diasSemana = [
    { corto: 'Dom', largo: 'Domingo' },
    { corto: 'Lun', largo: 'Lunes' },
    { corto: 'Mar', largo: 'Martes' },
    { corto: 'Mié', largo: 'Miércoles' },
    { corto: 'Jue', largo: 'Jueves' },
    { corto: 'Vie', largo: 'Viernes' },
    { corto: 'Sáb', largo: 'Sábado' }
];
const nombresMeses = [
    'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
    'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
];

// Catálogo de fases de ocupación, para la leyenda
const fasesCatalogo = ref([]);

onMounted(async () => {
    cotizacionServices.fasesOcupacion().then((res) => (fasesCatalogo.value = res.data || [])).catch(() => {});
    await cargarBloques();
    await cargarEventos();
});

// Cargar Bloques dinámicamente desde API
const cargarBloques = async () => {
    try {
        const { data } = await bloqueServices.listar();
        bloques.value = data?.data || data || [];
    } catch (e) {
        console.error('Error al cargar bloques:', e);
    }
};

// Cargar Ocupaciones dinámicamente desde Backend
const cargarEventos = async () => {
    cargando.value = true;
    try {
        const anio = fechaReferencia.value.getFullYear();
        const mes = fechaReferencia.value.getMonth() + 1;

        const res = await espacioServices.calendario({ anio, mes });
        const data = res.data?.data || res.data;
        eventos.value = data?.eventos || [];
    } catch (e) {
        console.error('Error al cargar calendario de espacios:', e);
        avisar({ titulo: 'Error', mensaje: 'No se pudo cargar el calendario de ocupación.', severity: 'danger', icono: 'pi pi-times-circle' });
    } finally {
        cargando.value = false;
    }
};

// Mes de la fecha de referencia (las métricas siempre son del mes)
const tituloMes = computed(() => `${nombresMeses[fechaReferencia.value.getMonth()]} ${fechaReferencia.value.getFullYear()}`);

// Título del período: "Noviembre 2026" o, en la vista Semana, "13 – 19 Diciembre 2026"
const tituloPeriodo = computed(() => {
    if (vistaActual.value === 'semana') {
        const [ini, fin] = [celdasSemana.value[0], celdasSemana.value[6]];
        const [dIni, dFin] = [new Date(ini.fechaIso + 'T00:00:00'), new Date(fin.fechaIso + 'T00:00:00')];
        const mesIni = dIni.getMonth() === dFin.getMonth() ? '' : ` ${nombresMeses[dIni.getMonth()]}`;
        const anioIni = dIni.getFullYear() === dFin.getFullYear() ? '' : ` ${dIni.getFullYear()}`;
        return `${ini.dia}${mesIni}${anioIni} – ${fin.dia} ${nombresMeses[dFin.getMonth()]} ${dFin.getFullYear()}`;
    }
    return tituloMes.value;
});

// Navegación
const irPeriodoAnterior = () => {
    const d = new Date(fechaReferencia.value);
    if (vistaActual.value === 'semana') {
        d.setDate(d.getDate() - 7);
    } else {
        d.setMonth(d.getMonth() - 1);
    }
    fechaReferencia.value = d;
};

const irPeriodoSiguiente = () => {
    const d = new Date(fechaReferencia.value);
    if (vistaActual.value === 'semana') {
        d.setDate(d.getDate() + 7);
    } else {
        d.setMonth(d.getMonth() + 1);
    }
    fechaReferencia.value = d;
};

const irAHoy = () => {
    fechaReferencia.value = new Date();
};

const onMesSeleccionado = (nuevaFecha) => {
    if (nuevaFecha) {
        fechaReferencia.value = new Date(nuevaFecha);
    }
};

watch(fechaReferencia, () => {
    cargarEventos();
});

// Filtrado de eventos
const eventosFiltrados = computed(() => {
    return eventos.value.filter(ev => {
        if (filtroBloque.value && ev.bloque_id !== filtroBloque.value) return false;
        return true;
    });
});

// Primer y último día que ocupa el espacio (con o sin montaje y desmontaje, según el filtro)
const inicioOcupacion = (ev) => (incluirMontajeDesmontaje.value ? ev.fecha_montaje : ev.fecha_ini);
const finOcupacion = (ev) => (incluirMontajeDesmontaje.value ? ev.fecha_desmontaje : ev.fecha_fin);

const colorEvento = (ev) => (ev.reservada ? COLOR_RESERVADA : COLOR_EN_COTIZACION);

const textoOcupaciones = (n) => `${n} ${n === 1 ? 'ocupación' : 'ocupaciones'}`;

// Etiqueta del día: el nombre de su fase; entre dos fases, montaje o desmontaje
const faseDelDia = (ev, fechaIso) => {
    if (fechaIso >= ev.fecha_ini && fechaIso <= ev.fecha_fin) return 'Evento';
    return tramoDelDia(ev.tramos, fechaIso)?.nombre || (fechaIso < ev.fecha_ini ? 'Montaje' : 'Desmontaje');
};

// Métricas Bento calculadas en tiempo real para el período activo
const metricasPeriodo = computed(() => {
    const evs = eventosFiltrados.value;
    // Reservado = anticipo validado (rojo); en cotización (verde) aún no ocupa el espacio
    const reservadas = evs.filter(e => e.reservada);
    const totalEspacios = new Set(reservadas.map(e => e.espacio_id)).size;
    const totalCotizaciones = new Set(reservadas.map(e => e.cotizacion_id)).size;
    const totalEnCotizacion = new Set(evs.filter(e => !e.reservada).map(e => e.cotizacion_id)).size;

    // Conteo de días con ocupación activa en el mes
    const year = fechaReferencia.value.getFullYear();
    const month = fechaReferencia.value.getMonth();
    const ultimoDia = new Date(year, month + 1, 0).getDate();

    let diasActivosCount = 0;
    const espaciosFrecuencia = {};

    for (let dia = 1; dia <= ultimoDia; dia++) {
        const d = new Date(year, month, dia);
        const iso = aIsoFecha(d);
        const ocupacionesDia = getEventosPorDia(iso);
        if (ocupacionesDia.some(o => o.reservada)) diasActivosCount++;
        if (ocupacionesDia.length > 0) {
            ocupacionesDia.forEach(o => {
                espaciosFrecuencia[o.espacio_nombre] = (espaciosFrecuencia[o.espacio_nombre] || 0) + 1;
            });
        }
    }

    let espacioMasDemandado = '';
    let maxFreq = 0;
    for (const [espName, freq] of Object.entries(espaciosFrecuencia)) {
        if (freq > maxFreq) {
            maxFreq = freq;
            espacioMasDemandado = espName;
        }
    }

    return {
        totalEspacios,
        totalCotizaciones,
        totalEnCotizacion,
        diasConOcupacion: diasActivosCount,
        espacioMasDemandado,
        diasEspacioMasDemandado: maxFreq
    };
});

// Helper para convertir Date a 'YYYY-MM-DD'
const aIsoFecha = (date) => {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
};

const hoyIso = aIsoFecha(new Date());

// Generación de celdas del mes (Mes View)
const celdasMes = computed(() => {
    const year = fechaReferencia.value.getFullYear();
    const month = fechaReferencia.value.getMonth();

    const primerDiaMes = new Date(year, month, 1);
    const ultimoDiaMes = new Date(year, month + 1, 0);

    const celdas = [];

    // Días de relleno del mes anterior (domingo = 0)
    const diaSemanaInicio = primerDiaMes.getDay();
    for (let i = diaSemanaInicio - 1; i >= 0; i--) {
        const d = new Date(year, month, -i);
        const iso = aIsoFecha(d);
        celdas.push({
            dia: d.getDate(),
            fechaIso: iso,
            esMesActual: false,
            esHoy: iso === hoyIso
        });
    }

    // Días del mes actual
    for (let i = 1; i <= ultimoDiaMes.getDate(); i++) {
        const d = new Date(year, month, i);
        const iso = aIsoFecha(d);
        celdas.push({
            dia: i,
            fechaIso: iso,
            esMesActual: true,
            esHoy: iso === hoyIso
        });
    }

    // Días de relleno del mes posterior hasta completar cuadrícula de 35 o 42 celdas
    const totalCeldasActuales = celdas.length;
    const totalCeldasRequeridas = totalCeldasActuales > 35 ? 42 : 35;
    const diasRestantes = totalCeldasRequeridas - totalCeldasActuales;

    for (let i = 1; i <= diasRestantes; i++) {
        const d = new Date(year, month + 1, i);
        const iso = aIsoFecha(d);
        celdas.push({
            dia: i,
            fechaIso: iso,
            esMesActual: false,
            esHoy: iso === hoyIso
        });
    }

    return celdas;
});

// Celdas de la semana activa (Semana View)
const celdasSemana = computed(() => {
    const actual = new Date(fechaReferencia.value);
    const diaSemana = actual.getDay(); // 0 = Domingo
    const domingo = new Date(actual);
    domingo.setDate(actual.getDate() - diaSemana);

    const semana = [];
    for (let i = 0; i < 7; i++) {
        const d = new Date(domingo);
        d.setDate(domingo.getDate() + i);
        const iso = aIsoFecha(d);
        semana.push({
            dia: d.getDate(),
            nombreDia: diasSemana[i].corto,
            fechaIso: iso,
            esHoy: iso === hoyIso
        });
    }
    return semana;
});

/**
 * Barras de una semana (7 días contiguos): un tramo por ocupación, con el tono de la fase de cada día fuera del
 * evento, y su carril (lane packing) para que no se encimen.
 */
const segmentosDeSemana = (dias) => {
    const inicioSemana = dias[0].fechaIso;
    const finSemana = dias[6].fechaIso;
    const segmentos = [];

    eventosFiltrados.value.forEach((ev) => {
        const desde = inicioOcupacion(ev);
        const hasta = finOcupacion(ev);
        if (desde > finSemana || hasta < inicioSemana) return;

        const startIndex = desde < inicioSemana ? 0 : dias.findIndex((d) => d.fechaIso === desde);
        const endIndex = hasta > finSemana ? 6 : dias.findIndex((d) => d.fechaIso === hasta);
        const spanCols = endIndex - startIndex + 1;
        const tramo = dias.slice(startIndex, endIndex + 1);

        segmentos.push({
            id: `${ev.id}-${inicioSemana}`,
            evento: ev,
            startIndex,
            endIndex,
            spanCols,
            continuaAntes: desde < inicioSemana,
            continuaDespues: hasta > finSemana,
            // Días fuera del evento: rayado, tono y franja de color de su fase (sin fase: los de presentacionFase)
            tonos: tramo
                .map((d, col) => ({ col, fechaIso: d.fechaIso }))
                .filter((d) => d.fechaIso < ev.fecha_ini || d.fechaIso > ev.fecha_fin)
                .map((d) => ({ col: d.col, ...presentacionFase(tramoDelDia(ev.tramos, d.fechaIso)?.codigo) })),
            lane: 0
        });
    });

    // Primero los que empiezan antes; a igual inicio, los más largos
    segmentos.sort((a, b) => a.startIndex - b.startIndex || b.spanCols - a.spanCols);

    const carriles = [];
    segmentos.forEach((seg) => {
        let lane = 0;
        while (carriles[lane]?.slice(seg.startIndex, seg.endIndex + 1).some(Boolean)) lane++;
        carriles[lane] = carriles[lane] || Array(7).fill(false);
        carriles[lane].fill(true, seg.startIndex, seg.endIndex + 1);
        seg.lane = lane;
    });

    return { dias, segmentos, maxLanes: carriles.length };
};

// Semanas de la vista Mes, con las ocupaciones que no caben en cada día
const semanasMes = computed(() => {
    const celdas = celdasMes.value;
    const semanas = [];
    for (let s = 0; s * 7 < celdas.length; s++) {
        const semana = segmentosDeSemana(celdas.slice(s * 7, s * 7 + 7));
        const ocultos = Array(7).fill(0);
        semana.segmentos.filter((seg) => seg.lane >= MAX_CARRILES_MES).forEach((seg) => {
            for (let col = seg.startIndex; col <= seg.endIndex; col++) ocultos[col]++;
        });
        semanas.push({ ...semana, numero: s + 1, ocultos });
    }
    return semanas;
});

const altoSemanaMes = (semana) => Math.max(125, 42 + Math.min(semana.maxLanes, MAX_CARRILES_MES) * 28 + (semana.ocultos.some(Boolean) ? 24 : 10));

// Barras de la semana activa en la vista Semana
const semanaActivaCalculada = computed(() => segmentosDeSemana(celdasSemana.value));

// Tooltip enriquecido para barras continuas
const getTooltipSegmento = (seg) => {
    const ev = seg.evento;
    const rango = (t) => (t.fecha_inicio === t.fecha_fin ? formatFecha(t.fecha_inicio) : `${formatFecha(t.fecha_inicio)} al ${formatFecha(t.fecha_fin)}`);
    const tramos = (ev.tramos || []).map((t) => `\n${t.nombre}: ${rango(t)}`).join('');
    return `${ev.espacio_nombre} (${ev.bloque_nombre || 'Sin bloque'})\nEvento: ${formatFecha(ev.fecha_ini)} al ${formatFecha(ev.fecha_fin)}${tramos}\n${ev.cotizacion_codigo} - ${ev.cliente}\nEtapa: ${ev.estado_nombre || '-'}`;
};

// Ocupaciones que caen en una fecha ISO específica
const getEventosPorDia = (fechaIso) => eventosFiltrados.value.filter((ev) => fechaIso >= inicioOcupacion(ev) && fechaIso <= finOcupacion(ev));

const abrirDetalle = (evento) => {
    eventoSeleccionado.value = evento;
    modalDetalleVisible.value = true;
};

const verMasDia = (celda) => {
    fechaReferencia.value = new Date(celda.fechaIso + 'T00:00:00');
    vistaActual.value = 'semana';
};

const formatFecha = (f) => {
    if (!f) return '-';
    const parts = f.split('-');
    if (parts.length === 3) {
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }
    return f;
};
</script>

<style scoped>
/* Días de una fase de ocupación: rayado diagonal sobre el color de la barra */
.franjas-fase {
    background-image: repeating-linear-gradient(135deg, rgba(255, 255, 255, 0.22) 0 3px, transparent 3px 8px);
}
</style>
