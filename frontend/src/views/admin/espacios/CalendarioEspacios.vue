<template>
    <div class="flex flex-col gap-5">
        <!-- Toast y Modal de Detalle -->
        <Toast />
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
                    <span class="text-[0.72rem] text-surface-500 dark:text-surface-400 block truncate mt-0.5">
                        con ocupación en {{ tituloPeriodo }}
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
                    <span class="text-[0.72rem] text-surface-500 dark:text-surface-400 block truncate mt-0.5">
                        con eventos o montaje en el mes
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
                    <span class="text-[0.72rem] text-surface-500 dark:text-surface-400 block truncate mt-0.5">
                        garantía o reserva pagada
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
                    <span class="text-[0.72rem] text-surface-500 dark:text-surface-400 block truncate mt-0.5">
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
                        <i class="pi pi-filter text-[0.7rem] text-surface-400"></i>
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
                        :style="filtroBloque === b.id ? { backgroundColor: b.color, borderColor: b.color, color: '#ffffff' } : { borderColor: b.color + '80', color: b.color }"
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
                            <i class="pi pi-wrench text-[0.68rem] text-amber-500"></i>
                            <span>Incluir Montaje y Desmontaje (&plusmn;1 día)</span>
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
                            :style="{ minHeight: `${Math.max(125, 42 + semana.maxLanes * 28 + 10)}px` }">

                            <!-- Grilla de Fondo: 7 Celdas de Días -->
                            <div class="grid grid-cols-7 divide-x divide-surface-200 dark:divide-surface-800 absolute inset-0 pointer-events-none">
                                <div v-for="celda in semana.dias" :key="'bg-celda-' + celda.fechaIso"
                                    class="h-full p-2 flex flex-col justify-between transition-colors pointer-events-auto"
                                    :class="[
                                        celda.esMesActual ? 'bg-surface-0 dark:bg-surface-900' : 'bg-surface-50/60 dark:bg-surface-800/25',
                                        celda.esHoy ? '!bg-primary-50/40 dark:!bg-primary-950/20' : ''
                                    ]">
                                    <!-- Cabecera del Día -->
                                    <div class="flex justify-between items-center select-none">
                                        <span v-if="celda.esHoy" class="px-1.5 py-0.5 rounded text-[0.62rem] font-black uppercase bg-primary text-primary-contrast tracking-wider">
                                            Hoy
                                        </span>
                                        <span v-else></span>
                                        <span class="text-xs sm:text-sm font-extrabold"
                                            :class="celda.esHoy ? 'text-primary' : (celda.esMesActual ? 'text-surface-800 dark:text-surface-200' : 'text-surface-400 opacity-60')">
                                            {{ celda.dia }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Capa Superior: Barras Horizontales Continuas -->
                            <div class="relative w-full h-full pointer-events-none"
                                :style="{ minHeight: `${Math.max(125, 42 + semana.maxLanes * 28 + 10)}px` }">
                                <div v-for="seg in semana.segmentos" :key="seg.id"
                                    class="absolute h-[24px] pointer-events-auto cursor-pointer transition-all hover:brightness-110 hover:shadow-md flex items-center px-2 z-10 text-white font-bold text-xs select-none shadow-xs group"
                                    :class="[
                                        seg.continuaAntes ? 'rounded-l-none border-l-2 border-white/60' : 'rounded-l-md',
                                        seg.continuaDespues ? 'rounded-r-none border-r-2 border-white/60' : 'rounded-r-md'
                                    ]"
                                    :style="{
                                        left: `calc(${(seg.startIndex * 100) / 7}% + 3px)`,
                                        width: `calc(${(seg.spanCols * 100) / 7}% - 6px)`,
                                        top: `${36 + seg.lane * 28}px`,
                                        backgroundColor: seg.evento.color
                                    }"
                                    @click="abrirDetalle(seg.evento)"
                                    v-tooltip.top="getTooltipSegmento(seg)">
                                    
                                    <!-- Flecha si continúa de la semana previa -->
                                    <i v-if="seg.continuaAntes" class="pi pi-angle-left mr-1 text-[0.65rem] opacity-80 shrink-0"></i>

                                    <!-- Icono de Montaje si inicia en este tramo -->
                                    <span v-if="seg.esMontajeInicio"
                                        class="w-4 h-4 rounded bg-black/25 flex items-center justify-center text-[0.6rem] mr-1.5 shrink-0"
                                        title="Montaje previo (-1 día)">
                                        <i class="pi pi-wrench text-[0.55rem]"></i>
                                    </span>

                                    <!-- Título del Espacio y Cotización -->
                                    <span class="truncate flex-1 uppercase tracking-tight text-[0.72rem] leading-none">
                                        {{ seg.evento.espacio_nombre }}
                                        <span v-if="seg.spanCols >= 2" class="opacity-85 font-normal lowercase tracking-normal text-[0.68rem] ml-1.5">
                                            &bull; {{ seg.evento.cotizacion_codigo }}
                                        </span>
                                        <span v-if="seg.spanCols >= 4" class="opacity-75 font-normal capitalize text-[0.68rem] ml-1.5">
                                            ({{ seg.evento.cliente }})
                                        </span>
                                    </span>

                                    <!-- Icono de Desmontaje si finaliza en este tramo -->
                                    <span v-if="seg.esDesmontajeFin"
                                        class="w-4 h-4 rounded bg-black/25 flex items-center justify-center text-[0.6rem] ml-1.5 shrink-0"
                                        title="Desmontaje posterior (+1 día)">
                                        <i class="pi pi-truck text-[0.55rem]"></i>
                                    </span>

                                    <!-- Flecha si continúa a la siguiente semana -->
                                    <i v-if="seg.continuaDespues" class="pi pi-angle-right ml-1 text-[0.65rem] opacity-80 shrink-0"></i>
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
                                class="absolute h-[30px] pointer-events-auto cursor-pointer transition-all hover:brightness-110 hover:shadow-md flex items-center px-2.5 z-10 text-white font-bold text-xs select-none shadow-xs group"
                                :class="[
                                    seg.continuaAntes ? 'rounded-l-none border-l-2 border-white/60' : 'rounded-l-lg',
                                    seg.continuaDespues ? 'rounded-r-none border-r-2 border-white/60' : 'rounded-r-lg'
                                ]"
                                :style="{
                                    left: `calc(${(seg.startIndex * 100) / 7}% + 4px)`,
                                    width: `calc(${(seg.spanCols * 100) / 7}% - 8px)`,
                                    top: `${10 + seg.lane * 36}px`,
                                    backgroundColor: seg.evento.color
                                }"
                                @click="abrirDetalle(seg.evento)"
                                v-tooltip.top="getTooltipSegmento(seg)">
                                
                                <i v-if="seg.continuaAntes" class="pi pi-angle-left mr-1.5 text-xs opacity-80 shrink-0"></i>

                                <span v-if="seg.esMontajeInicio"
                                    class="w-5 h-5 rounded bg-black/25 flex items-center justify-center text-xs mr-2 shrink-0"
                                    title="Montaje previo (-1 día)">
                                    <i class="pi pi-wrench text-[0.65rem]"></i>
                                </span>

                                <span class="truncate flex-1 uppercase tracking-tight text-xs leading-none">
                                    {{ seg.evento.espacio_nombre }}
                                    <span class="opacity-90 font-normal lowercase tracking-normal text-[0.7rem] ml-2">
                                        &bull; {{ seg.evento.cotizacion_codigo }} &bull; {{ seg.evento.cliente }}
                                    </span>
                                </span>

                                <span v-if="seg.esDesmontajeFin"
                                    class="w-5 h-5 rounded bg-black/25 flex items-center justify-center text-xs ml-2 shrink-0"
                                    title="Desmontaje posterior (+1 día)">
                                    <i class="pi pi-truck text-[0.65rem]"></i>
                                </span>

                                <i v-if="seg.continuaDespues" class="pi pi-angle-right ml-1.5 text-xs opacity-80 shrink-0"></i>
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
                            <span class="text-[0.68rem] font-bold text-surface-500 uppercase tracking-wider block text-center pb-1 border-b border-surface-100 dark:border-surface-800">
                                {{ getEventosPorDia(celda.fechaIso).length }} ocupaciones
                            </span>

                            <div v-for="ev in getEventosPorDia(celda.fechaIso)" :key="'sem-col-ev-' + ev.id + '-' + celda.fechaIso"
                                class="p-2 rounded-lg text-white font-bold text-xs cursor-pointer shadow-xs transition-transform hover:scale-[1.02]"
                                :style="{ backgroundColor: ev.color }"
                                @click="abrirDetalle(ev)">
                                <div class="uppercase tracking-tight font-black text-[0.7rem] leading-tight mb-0.5 truncate">
                                    {{ ev.espacio_nombre }}
                                </div>
                                <div class="text-[0.65rem] opacity-90 truncate leading-snug">
                                    {{ ev.cotizacion_codigo }}
                                </div>
                                <div class="mt-1 flex items-center gap-1">
                                    <span v-if="celda.fechaIso === ev.fecha_montaje" class="text-[0.58rem] bg-black/25 px-1.5 py-0.5 rounded font-bold flex items-center gap-1">
                                        <i class="pi pi-wrench text-[0.5rem]"></i> Montaje
                                    </span>
                                    <span v-else-if="celda.fechaIso === ev.fecha_desmontaje" class="text-[0.58rem] bg-black/25 px-1.5 py-0.5 rounded font-bold flex items-center gap-1">
                                        <i class="pi pi-truck text-[0.5rem]"></i> Desmontaje
                                    </span>
                                    <span v-else class="text-[0.58rem] bg-white/25 px-1.5 py-0.5 rounded font-bold">
                                        Evento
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
                                <span class="w-3.5 h-3.5 rounded-full shrink-0 shadow-xs" :style="{ backgroundColor: data.color }"></span>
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
                    <Column header="Cronograma Oficial" sortable field="fecha_ini">
                        <template #body="{ data }">
                            <div class="text-xs font-bold text-primary">
                                {{ formatFecha(data.fecha_ini) }} &rarr; {{ formatFecha(data.fecha_fin) }}
                            </div>
                            <div class="text-xs text-surface-500 mt-0.5">
                                Montaje: {{ formatFecha(data.fecha_montaje) }} &bull; Desmontaje: {{ formatFecha(data.fecha_desmontaje) }}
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
            <div class="p-4 sm:px-5 border-t border-surface-200 dark:border-surface-800 flex flex-wrap items-center justify-between gap-3 text-xs text-surface-500 bg-surface-50/50 dark:bg-surface-800/30">
                <div class="flex items-center gap-4 flex-wrap">
                    <span class="font-bold uppercase text-[0.68rem] tracking-wider text-surface-700 dark:text-surface-300">Convenciones:</span>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-primary text-primary-contrast flex items-center justify-center text-[0.55rem] font-bold"></span>
                        <span>Día Actual</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-surface-200 dark:bg-surface-700 text-surface-700 dark:text-surface-300 flex items-center justify-center text-[0.6rem]">
                            <i class="pi pi-wrench text-[0.55rem]"></i>
                        </span>
                        <span>Montaje previo (-1 día)</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-4 h-4 rounded bg-surface-200 dark:bg-surface-700 text-surface-700 dark:text-surface-300 flex items-center justify-center text-[0.6rem]">
                            <i class="pi pi-truck text-[0.55rem]"></i>
                        </span>
                        <span>Desmontaje posterior (+1 día)</span>
                    </div>
                </div>
                <div class="italic text-surface-400">
                    * Cada color agrupa todos los espacios correspondientes a un mismo evento confirmado.
                </div>
            </div>

        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import espacioServices from '@/services/espacio.services';
import bloqueServices from '@/services/bloque.services';
import ModalDetalleOcupacion from '@/components/espacios/ModalDetalleOcupacion.vue';

const toast = useToast();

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

onMounted(async () => {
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
        toast.add({
            severity: 'error',
            summary: 'Error',
            detail: 'No se pudo cargar el calendario de ocupación.',
            life: 4000
        });
    } finally {
        cargando.value = false;
    }
};

// Título del período (ej: "Noviembre 2026")
const tituloPeriodo = computed(() => {
    const mesNombre = nombresMeses[fechaReferencia.value.getMonth()];
    const anio = fechaReferencia.value.getFullYear();
    return `${mesNombre} ${anio}`;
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

// Métricas Bento calculadas en tiempo real para el período activo
const metricasPeriodo = computed(() => {
    const evs = eventosFiltrados.value;
    const totalEspacios = new Set(evs.map(e => e.espacio_id)).size;
    const totalCotizaciones = new Set(evs.map(e => e.cotizacion_id)).size;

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
        if (ocupacionesDia.length > 0) {
            diasActivosCount++;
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
            nombreDiaLargo: diasSemana[i].largo,
            fechaIso: iso,
            esHoy: iso === hoyIso
        });
    }
    return semana;
});

// Agrupación de celdas en semanas con cálculo de segmentos horizontales continuos y carriles (lane packing)
const semanasMes = computed(() => {
    const celdas = celdasMes.value;
    const totalSemanas = Math.ceil(celdas.length / 7);
    const semanas = [];

    for (let s = 0; s < totalSemanas; s++) {
        const diasSemanaActual = celdas.slice(s * 7, s * 7 + 7);
        if (diasSemanaActual.length < 7) break;

        const fechaInicioSemana = diasSemanaActual[0].fechaIso;
        const fechaFinSemana = diasSemanaActual[6].fechaIso;

        const segmentosSemana = [];

        eventosFiltrados.value.forEach(ev => {
            const evStart = incluirMontajeDesmontaje.value ? ev.fecha_montaje : ev.fecha_ini;
            const evEnd = incluirMontajeDesmontaje.value ? ev.fecha_desmontaje : ev.fecha_fin;

            // Verificar si el evento interseca con el rango de esta semana
            if (evStart <= fechaFinSemana && evEnd >= fechaInicioSemana) {
                let startIndex = 0;
                let continuaAntes = false;
                if (evStart >= fechaInicioSemana) {
                    const idx = diasSemanaActual.findIndex(d => d.fechaIso === evStart);
                    startIndex = idx !== -1 ? idx : 0;
                } else {
                    continuaAntes = true;
                }

                let endIndex = 6;
                let continuaDespues = false;
                if (evEnd <= fechaFinSemana) {
                    const idx = diasSemanaActual.findIndex(d => d.fechaIso === evEnd);
                    endIndex = idx !== -1 ? idx : 6;
                } else {
                    continuaDespues = true;
                }

                const spanCols = Math.max(1, endIndex - startIndex + 1);

                segmentosSemana.push({
                    id: `${ev.id}-sem-${s}`,
                    evento: ev,
                    startIndex,
                    endIndex,
                    spanCols,
                    continuaAntes,
                    continuaDespues,
                    esMontajeInicio: incluirMontajeDesmontaje.value && evStart === ev.fecha_montaje && !continuaAntes,
                    esDesmontajeFin: incluirMontajeDesmontaje.value && evEnd === ev.fecha_desmontaje && !continuaDespues,
                    lane: 0
                });
            }
        });

        // Ordenar segmentos: primero inicio más temprano, luego los más largos
        segmentosSemana.sort((a, b) => {
            if (a.startIndex !== b.startIndex) return a.startIndex - b.startIndex;
            return b.spanCols - a.spanCols;
        });

        // Algoritmo de empaquetado de carriles (lane packing) para evitar colisiones verticales
        const lanesOcupados = [];

        segmentosSemana.forEach(seg => {
            let laneIndex = 0;
            while (true) {
                if (!lanesOcupados[laneIndex]) {
                    lanesOcupados[laneIndex] = Array(7).fill(false);
                }

                let colision = false;
                for (let col = seg.startIndex; col <= seg.endIndex; col++) {
                    if (lanesOcupados[laneIndex][col]) {
                        colision = true;
                        break;
                    }
                }

                if (!colision) {
                    for (let col = seg.startIndex; col <= seg.endIndex; col++) {
                        lanesOcupados[laneIndex][col] = true;
                    }
                    seg.lane = laneIndex;
                    break;
                }

                laneIndex++;
            }
        });

        semanas.push({
            numero: s + 1,
            dias: diasSemanaActual,
            fechaInicio: fechaInicioSemana,
            fechaFin: fechaFinSemana,
            segmentos: segmentosSemana,
            maxLanes: lanesOcupados.length
        });
    }

    return semanas;
});

// Segmentos continuos para la semana activa en Vista Semana
const semanaActivaCalculada = computed(() => {
    const dias = celdasSemana.value;
    if (dias.length < 7) return null;

    const fechaInicioSemana = dias[0].fechaIso;
    const fechaFinSemana = dias[6].fechaIso;

    const segmentos = [];

    eventosFiltrados.value.forEach(ev => {
        const evStart = incluirMontajeDesmontaje.value ? ev.fecha_montaje : ev.fecha_ini;
        const evEnd = incluirMontajeDesmontaje.value ? ev.fecha_desmontaje : ev.fecha_fin;

        if (evStart <= fechaFinSemana && evEnd >= fechaInicioSemana) {
            let startIndex = 0;
            let continuaAntes = false;
            if (evStart >= fechaInicioSemana) {
                const idx = dias.findIndex(d => d.fechaIso === evStart);
                startIndex = idx !== -1 ? idx : 0;
            } else {
                continuaAntes = true;
            }

            let endIndex = 6;
            let continuaDespues = false;
            if (evEnd <= fechaFinSemana) {
                const idx = dias.findIndex(d => d.fechaIso === evEnd);
                endIndex = idx !== -1 ? idx : 6;
            } else {
                continuaDespues = true;
            }

            const spanCols = Math.max(1, endIndex - startIndex + 1);

            segmentos.push({
                id: `sem-act-${ev.id}`,
                evento: ev,
                startIndex,
                endIndex,
                spanCols,
                continuaAntes,
                continuaDespues,
                esMontajeInicio: incluirMontajeDesmontaje.value && evStart === ev.fecha_montaje && !continuaAntes,
                esDesmontajeFin: incluirMontajeDesmontaje.value && evEnd === ev.fecha_desmontaje && !continuaDespues,
                lane: 0
            });
        }
    });

    segmentos.sort((a, b) => {
        if (a.startIndex !== b.startIndex) return a.startIndex - b.startIndex;
        return b.spanCols - a.spanCols;
    });

    const lanesOcupados = [];
    segmentos.forEach(seg => {
        let laneIndex = 0;
        while (true) {
            if (!lanesOcupados[laneIndex]) {
                lanesOcupados[laneIndex] = Array(7).fill(false);
            }
            let colision = false;
            for (let col = seg.startIndex; col <= seg.endIndex; col++) {
                if (lanesOcupados[laneIndex][col]) {
                    colision = true;
                    break;
                }
            }
            if (!colision) {
                for (let col = seg.startIndex; col <= seg.endIndex; col++) {
                    lanesOcupados[laneIndex][col] = true;
                }
                seg.lane = laneIndex;
                break;
            }
            laneIndex++;
        }
    });

    return {
        dias,
        segmentos,
        maxLanes: lanesOcupados.length
    };
});

// Tooltip enriquecido para barras continuas
const getTooltipSegmento = (seg) => {
    const ev = seg.evento;
    const diasTotal = incluirMontajeDesmontaje.value 
        ? `${formatFecha(ev.fecha_montaje)} al ${formatFecha(ev.fecha_desmontaje)} (con montaje/desmontaje)`
        : `${formatFecha(ev.fecha_ini)} al ${formatFecha(ev.fecha_fin)}`;
    return `${ev.espacio_nombre} (${ev.bloque_nombre || 'Sin Bloque'})\nPeríodo: ${diasTotal}\nCotización: ${ev.cotizacion_codigo} - ${ev.cliente}\nClic para ver detalles completos`;
};

// Obtener los eventos que caen en una fecha ISO específica
const getEventosPorDia = (fechaIso) => {
    return eventosFiltrados.value.filter(ev => {
        const fechaInicioOcupacion = incluirMontajeDesmontaje.value ? ev.fecha_montaje : ev.fecha_ini;
        const fechaFinOcupacion = incluirMontajeDesmontaje.value ? ev.fecha_desmontaje : ev.fecha_fin;
        return fechaIso >= fechaInicioOcupacion && fechaIso <= fechaFinOcupacion;
    });
};

const getTooltipEvento = (ev, fechaIso) => {
    let tipoDia = 'Día de Evento';
    if (fechaIso === ev.fecha_montaje) tipoDia = 'Montaje previo';
    if (fechaIso === ev.fecha_desmontaje) tipoDia = 'Desmontaje posterior';
    return `${ev.espacio_nombre} (${tipoDia})\n${ev.cotizacion_codigo} - ${ev.cliente}\nDel ${ev.fecha_ini} al ${ev.fecha_fin}`;
};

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
