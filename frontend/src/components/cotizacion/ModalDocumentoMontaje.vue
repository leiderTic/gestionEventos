<template>
    <Dialog
        :visible="visible"
        @update:visible="$emit('update:visible', $event)"
        modal
        :header="config.titulo"
        :style="{ width: '92vw', maxWidth: '1460px' }"
        :breakpoints="{ '1280px': '96vw', '768px': '98vw' }"
        :closable="!guardando"
        :dismissableMask="false"
    >
        <div v-if="cargando" class="py-12 flex flex-col items-center justify-center gap-3">
            <i class="pi pi-spin pi-spinner text-3xl text-primary"></i>
            <span class="text-sm text-muted-color">Cargando los datos del expediente...</span>
        </div>

        <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- COLUMNA IZQUIERDA: FORMULARIO -->
            <div class="lg:col-span-5 max-h-[75vh] overflow-y-auto pr-1 space-y-4">
                <!-- Datos que salen del expediente (solo lectura) -->
                <div class="p-3.5 rounded-xl bg-surface-50 dark:bg-surface-900/50 border border-surface-200 dark:border-surface-700 space-y-2">
                    <div class="flex items-center justify-between border-b border-surface-200 dark:border-surface-700 pb-1.5">
                        <span class="text-xs font-bold text-surface-600 dark:text-surface-300 uppercase tracking-wider flex items-center gap-1.5"><i class="pi pi-lock text-xs"></i> Datos del expediente</span>
                        <span class="text-xs text-surface-500">Solo lectura</span>
                    </div>
                    <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-xs">
                        <div v-for="dato in datosLectura" :key="dato.etiqueta" :class="dato.ancho ? 'col-span-2' : ''">
                            <span class="block text-xs font-semibold text-surface-500 uppercase">{{ dato.etiqueta }}</span>
                            <span class="font-semibold text-surface-800 dark:text-surface-100">{{ dato.valor || '—' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Datos del documento -->
                <div class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-3">
                    <div class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider border-b border-surface-200 dark:border-surface-700 pb-1.5">Datos del documento</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Fecha <span class="text-red-500">*</span></label>
                            <DatePicker :model-value="aFecha(form.fecha)" dateFormat="dd/mm/yy" showIcon fluid :disabled="bloqueado" :invalid="!!errores.fecha" @update:model-value="(v) => (form.fecha = fechaYMD(v))" />
                            <small v-if="errores.fecha" data-error-campo="fecha" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.fecha }}</small>
                        </div>
                        <div v-if="config.conCite">
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">{{ documento === 'logistica-evento' ? 'Número' : 'CITE' }} <span class="text-red-500">*</span></label>
                            <div :class="['flex items-stretch rounded-lg overflow-hidden border', errores.cite ? 'border-red-500 dark:border-red-400' : 'border-surface-300 dark:border-surface-600']">
                                <span v-if="plantilla.prefijo_cite" class="bg-surface-100 dark:bg-surface-800 px-2 flex items-center text-xs font-semibold text-surface-600 dark:text-surface-300 border-r border-surface-300 dark:border-surface-600">{{ plantilla.prefijo_cite }}</span>
                                <InputText v-model.trim="form.cite" class="!border-none !ring-0 flex-1 text-sm font-bold" placeholder="N°" :disabled="bloqueado" />
                            </div>
                            <small v-if="errores.cite" data-error-campo="cite" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.cite }}</small>
                        </div>
                        <div v-if="documento === 'informe-cierre'">
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Hoja de ruta</label>
                            <InputText v-model.trim="form.hoja_ruta" fluid placeholder="Ej: 2026-16380-R" :disabled="bloqueado" :invalid="!!errores.hoja_ruta" />
                            <small v-if="errores.hoja_ruta" data-error-campo="hoja_ruta" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.hoja_ruta }}</small>
                        </div>
                        <div v-if="documento === 'nota-seguridad' || documento === 'informe-cierre'" :class="documento === 'nota-seguridad' ? 'sm:col-span-2' : ''">
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Moscas</label>
                            <InputText v-model.trim="form.moscas" fluid class="uppercase" :disabled="bloqueado" :invalid="!!errores.moscas" />
                            <small v-if="errores.moscas" data-error-campo="moscas" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.moscas }}</small>
                        </div>
                    </div>
                </div>

                <!-- LOGÍSTICA: lo que se escribe (amarillo en el formato oficial) -->
                <div v-if="documento === 'logistica-evento'" class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-3">
                    <div class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider border-b border-surface-200 dark:border-surface-700 pb-1.5">Logística del evento</div>
                    <div class="flex items-center gap-3">
                        <label class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase">Registro y difusión</label>
                        <ToggleSwitch v-model="form.registro_difusion" :disabled="bloqueado" />
                        <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">{{ form.registro_difusion ? plantilla.texto_registro_si : plantilla.texto_registro_no }}</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Panelería</label>
                        <InputText v-model="form.paneleria" fluid placeholder="Ej: NO REQUERIDO A LA FECHA" :disabled="bloqueado" :invalid="!!errores.paneleria" />
                        <small v-if="errores.paneleria" data-error-campo="paneleria" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.paneleria }}</small>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Parqueo desde</label>
                            <DatePicker :model-value="aFechaHora(form.parqueo_desde)" showTime hourFormat="24" dateFormat="dd/mm/yy" showIcon showClear fluid :disabled="bloqueado" :invalid="!!errores.parqueo_desde" @update:model-value="(v) => (form.parqueo_desde = fechaHoraTexto(v))" />
                            <small v-if="errores.parqueo_desde" data-error-campo="parqueo_desde" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.parqueo_desde }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Parqueo hasta</label>
                            <DatePicker :model-value="aFechaHora(form.parqueo_hasta)" showTime hourFormat="24" dateFormat="dd/mm/yy" showIcon showClear fluid :disabled="bloqueado" :invalid="!!errores.parqueo_hasta" @update:model-value="(v) => (form.parqueo_hasta = fechaHoraTexto(v))" />
                            <small v-if="errores.parqueo_hasta" data-error-campo="parqueo_hasta" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.parqueo_hasta }}</small>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Ingresos habilitados <span class="text-red-500">*</span></label>
                        <InputText v-model="form.accesos" fluid class="uppercase" placeholder="Ej: PLAZA ENCUENTRO Y PARQUEO" :disabled="bloqueado" :invalid="!!errores.accesos" />
                        <small v-if="errores.accesos" data-error-campo="accesos" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.accesos }}</small>
                        <span class="block mt-1 text-xs text-surface-500">Se citan en Servicios Básicos y Seguridad, y se proponen como lugar de ingreso en la Nota a Seguridad.</span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Elementos que entrega el Área Logística</label>
                        <div class="space-y-1.5">
                            <div v-for="(item, idx) in form.elementos" :key="item.elemento_logistica_id">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-semibold text-surface-700 dark:text-surface-200">{{ nombreElemento(item.elemento_logistica_id) }}</span>
                                    <InputNumber v-model="item.cantidad" :min="0" :max="999" showButtons buttonLayout="horizontal" :disabled="bloqueado" inputClass="w-14 text-center" :invalid="!!errores[`elementos.${idx}.cantidad`]" />
                                </div>
                                <small v-if="errores[`elementos.${idx}.cantidad`]" :data-error-campo="`elementos.${idx}.cantidad`" class="block text-xs font-semibold text-red-600 dark:text-red-400 text-right">{{ errores[`elementos.${idx}.cantidad`] }}</small>
                            </div>
                        </div>
                        <span class="block mt-1 text-xs text-surface-500">Con cantidad 0 el elemento no se cita.</span>
                    </div>
                </div>

                <!-- NOTA A SEGURIDAD: horarios precargados del Acta, agrupados como en la nota -->
                <div v-if="documento === 'nota-seguridad'" class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-3">
                    <div class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider border-b border-surface-200 dark:border-surface-700 pb-1.5">Horarios coordinados</div>
                    <span v-if="errores.horarios" data-error-campo="horarios" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.horarios }}</span>
                    <div v-for="grupo in gruposHorarios" :key="grupo.codigo" class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-primary">{{ grupo.titulo }}</span>
                            <Button v-if="!bloqueado" icon="pi pi-plus" label="Fila" text size="small" class="!py-0.5 text-xs" @click="agregarHorario(grupo.codigo)" />
                        </div>
                        <div v-for="item in filasDeGrupo(grupo.codigo)" :key="item.idx" class="p-2.5 rounded-lg bg-surface-50 dark:bg-surface-800/60 border border-surface-200 dark:border-surface-700 grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-surface-600 dark:text-surface-300 mb-0.5">Fecha</label>
                                <DatePicker :model-value="aFecha(item.fila.fecha_desde)" dateFormat="dd/mm/yy" fluid :disabled="bloqueado" :invalid="!!errores[`horarios.${item.idx}.fecha_desde`]" @update:model-value="(v) => (item.fila.fecha_desde = fechaYMD(v))" />
                                <small v-if="errores[`horarios.${item.idx}.fecha_desde`]" :data-error-campo="`horarios.${item.idx}.fecha_desde`" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`horarios.${item.idx}.fecha_desde`] }}</small>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-surface-600 dark:text-surface-300 mb-0.5">Hasta (opcional)</label>
                                <DatePicker :model-value="aFecha(item.fila.fecha_hasta)" dateFormat="dd/mm/yy" fluid showClear :disabled="bloqueado" :invalid="!!errores[`horarios.${item.idx}.fecha_hasta`]" @update:model-value="(v) => (item.fila.fecha_hasta = fechaYMD(v) || null)" />
                                <small v-if="errores[`horarios.${item.idx}.fecha_hasta`]" :data-error-campo="`horarios.${item.idx}.fecha_hasta`" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`horarios.${item.idx}.fecha_hasta`] }}</small>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-semibold text-surface-600 dark:text-surface-300 mb-0.5">Ambiente</label>
                                <InputText v-model="item.fila.ambiente" fluid :disabled="bloqueado" :invalid="!!errores[`horarios.${item.idx}.ambiente`]" />
                                <small v-if="errores[`horarios.${item.idx}.ambiente`]" :data-error-campo="`horarios.${item.idx}.ambiente`" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`horarios.${item.idx}.ambiente`] }}</small>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-semibold text-surface-600 dark:text-surface-300 mb-0.5">Lugar de ingreso y salida</label>
                                <InputText v-model="item.fila.lugar_acceso" fluid :disabled="bloqueado" :invalid="!!errores[`horarios.${item.idx}.lugar_acceso`]" />
                                <small v-if="errores[`horarios.${item.idx}.lugar_acceso`]" :data-error-campo="`horarios.${item.idx}.lugar_acceso`" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`horarios.${item.idx}.lugar_acceso`] }}</small>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-surface-600 dark:text-surface-300 mb-0.5">Ingreso</label>
                                <DatePicker :model-value="aHora(item.fila.hora_ingreso)" timeOnly hourFormat="24" fluid :disabled="bloqueado" :invalid="!!errores[`horarios.${item.idx}.hora_ingreso`]" @update:model-value="(v) => (item.fila.hora_ingreso = horaTexto(v))" />
                                <small v-if="errores[`horarios.${item.idx}.hora_ingreso`]" :data-error-campo="`horarios.${item.idx}.hora_ingreso`" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`horarios.${item.idx}.hora_ingreso`] }}</small>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-surface-600 dark:text-surface-300 mb-0.5">Salida</label>
                                <div class="flex items-center gap-1">
                                    <DatePicker :model-value="aHora(item.fila.hora_salida)" timeOnly hourFormat="24" fluid :disabled="bloqueado" :invalid="!!errores[`horarios.${item.idx}.hora_salida`]" @update:model-value="(v) => (item.fila.hora_salida = horaTexto(v))" />
                                    <Button v-if="!bloqueado" icon="pi pi-trash" text rounded severity="danger" size="small" title="Quitar fila" @click="form.horarios.splice(item.idx, 1)" />
                                </div>
                                <small v-if="errores[`horarios.${item.idx}.hora_salida`]" :data-error-campo="`horarios.${item.idx}.hora_salida`" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`horarios.${item.idx}.hora_salida`] }}</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- INFORME DE CIERRE: cómo se desarrolló el evento (los textos llegan precargados y se corrigen) -->
                <div v-if="documento === 'informe-cierre'" class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-3">
                    <div class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider border-b border-surface-200 dark:border-surface-700 pb-1.5">Desarrollo del evento</div>
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Novedades del expediente (opcional)</label>
                        <Textarea v-model="form.novedades" autoResize rows="2" fluid :disabled="bloqueado" :invalid="!!errores.novedades" />
                        <small v-if="errores.novedades" data-error-campo="novedades" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.novedades }}</small>
                    </div>
                    <span class="block -mt-2 text-xs text-surface-500">Se agrega en Desarrollo, p. ej. un cambio de fecha solicitado por el cliente.</span>
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Detalle de montaje <span class="text-red-500">*</span></label>
                        <Textarea v-model="form.detalle_montaje" autoResize rows="3" fluid :disabled="bloqueado" :invalid="!!errores.detalle_montaje" />
                        <small v-if="errores.detalle_montaje" data-error-campo="detalle_montaje" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.detalle_montaje }}</small>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Detalle de desmontaje <span class="text-red-500">*</span></label>
                        <Textarea v-model="form.detalle_desmontaje" autoResize rows="3" fluid :disabled="bloqueado" :invalid="!!errores.detalle_desmontaje" />
                        <small v-if="errores.detalle_desmontaje" data-error-campo="detalle_desmontaje" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.detalle_desmontaje }}</small>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Acta de entrega <span class="text-red-500">*</span></label>
                        <Textarea v-model="form.detalle_acta_entrega" autoResize rows="3" fluid :disabled="bloqueado" :invalid="!!errores.detalle_acta_entrega" />
                        <small v-if="errores.detalle_acta_entrega" data-error-campo="detalle_acta_entrega" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.detalle_acta_entrega }}</small>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Acta de devolución de ambientes <span class="text-red-500">*</span></label>
                        <Textarea v-model="form.detalle_acta_devolucion" autoResize rows="3" fluid :disabled="bloqueado" :invalid="!!errores.detalle_acta_devolucion" />
                        <small v-if="errores.detalle_acta_devolucion" data-error-campo="detalle_acta_devolucion" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.detalle_acta_devolucion }}</small>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Cuantificación de daños y/o multas <span class="text-red-500">*</span></label>
                        <Textarea v-model="form.danos" autoResize rows="3" fluid :disabled="bloqueado" :invalid="!!errores.danos" />
                        <small v-if="errores.danos" data-error-campo="danos" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.danos }}</small>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Cantidad de visitantes <span class="text-red-500">*</span></label>
                            <InputNumber v-model="form.cantidad_visitantes" :min="0" fluid :disabled="bloqueado" :invalid="!!errores.cantidad_visitantes" />
                            <small v-if="errores.cantidad_visitantes" data-error-campo="cantidad_visitantes" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.cantidad_visitantes }}</small>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">Expositores y/u organizadores <span class="text-red-500">*</span></label>
                            <InputNumber v-model="form.cantidad_organizadores" :min="0" fluid :disabled="bloqueado" :invalid="!!errores.cantidad_organizadores" />
                            <small v-if="errores.cantidad_organizadores" data-error-campo="cantidad_organizadores" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.cantidad_organizadores }}</small>
                        </div>
                    </div>
                </div>

                <!-- INFORME DE CIERRE, ANEXO 2: evaluación de calidad y satisfacción del cliente -->
                <div v-if="documento === 'informe-cierre'" class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-3">
                    <div class="flex items-center justify-between border-b border-surface-200 dark:border-surface-700 pb-1.5">
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">Evaluación del cliente (Anexo 2)</span>
                        <span class="text-xs font-semibold text-surface-600 dark:text-surface-300">Promedio: {{ promedioEvaluacion || '—' }}</span>
                    </div>
                    <span v-if="errores.evaluaciones" data-error-campo="evaluaciones" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.evaluaciones }}</span>
                    <div v-for="(evaluacion, idx) in form.evaluaciones" :key="evaluacion.codigo">
                        <label class="block text-xs font-semibold text-surface-700 dark:text-surface-200 mb-1">{{ textoPregunta(evaluacion.codigo) }}</label>
                        <SelectButton v-model="evaluacion.calificacion" :options="escala" optionLabel="label" optionValue="valor" :allowEmpty="false" :disabled="bloqueado" :invalid="!!errores[`evaluaciones.${idx}.calificacion`]" />
                        <small v-if="errores[`evaluaciones.${idx}.calificacion`]" :data-error-campo="`evaluaciones.${idx}.calificacion`" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`evaluaciones.${idx}.calificacion`] }}</small>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-surface-700 dark:text-surface-300 uppercase mb-1">{{ plantilla.pregunta_sugerencias }}</label>
                        <Textarea v-model="form.sugerencias" autoResize rows="2" fluid :disabled="bloqueado" :invalid="!!errores.sugerencias" />
                        <small v-if="errores.sugerencias" data-error-campo="sugerencias" class="block mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.sugerencias }}</small>
                    </div>
                </div>

                <!-- REGISTRO DE VEHÍCULOS -->
                <div v-if="documento === 'registro-vehiculos'" class="p-3.5 rounded-xl bg-surface-0 dark:bg-surface-900 border border-surface-200 dark:border-surface-700 space-y-2.5">
                    <div class="flex items-center justify-between border-b border-surface-200 dark:border-surface-700 pb-1.5">
                        <span class="text-xs font-bold text-surface-700 dark:text-surface-300 uppercase tracking-wider">Vehículos autorizados ({{ form.vehiculos.length }})</span>
                        <Button v-if="!bloqueado" icon="pi pi-plus" label="Vehículo" text size="small" class="!py-0.5 text-xs" @click="agregarVehiculo" />
                    </div>
                    <span v-if="errores.vehiculos" data-error-campo="vehiculos" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores.vehiculos }}</span>
                    <div v-for="(vehiculo, idx) in form.vehiculos" :key="idx" class="grid grid-cols-12 gap-2 items-start">
                        <div class="col-span-4">
                            <InputText v-model="vehiculo.placa" fluid class="uppercase" placeholder="Placa" :disabled="bloqueado" :invalid="!!errores[`vehiculos.${idx}.placa`]" />
                            <small v-if="errores[`vehiculos.${idx}.placa`]" :data-error-campo="`vehiculos.${idx}.placa`" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`vehiculos.${idx}.placa`] }}</small>
                        </div>
                        <div class="col-span-4">
                            <DatePicker :model-value="aFecha(vehiculo.fecha_ingreso)" dateFormat="dd/mm/yy" fluid placeholder="Ingreso" :disabled="bloqueado" :invalid="!!errores[`vehiculos.${idx}.fecha_ingreso`]" @update:model-value="(v) => (vehiculo.fecha_ingreso = fechaYMD(v))" />
                            <small v-if="errores[`vehiculos.${idx}.fecha_ingreso`]" :data-error-campo="`vehiculos.${idx}.fecha_ingreso`" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`vehiculos.${idx}.fecha_ingreso`] }}</small>
                        </div>
                        <div class="col-span-4 flex items-start gap-1">
                            <div class="flex-1">
                                <DatePicker :model-value="aFecha(vehiculo.fecha_salida)" dateFormat="dd/mm/yy" fluid placeholder="Salida" :disabled="bloqueado" :invalid="!!errores[`vehiculos.${idx}.fecha_salida`]" @update:model-value="(v) => (vehiculo.fecha_salida = fechaYMD(v))" />
                                <small v-if="errores[`vehiculos.${idx}.fecha_salida`]" :data-error-campo="`vehiculos.${idx}.fecha_salida`" class="block text-xs font-semibold text-red-600 dark:text-red-400">{{ errores[`vehiculos.${idx}.fecha_salida`] }}</small>
                            </div>
                            <Button v-if="!bloqueado" icon="pi pi-trash" text rounded severity="danger" size="small" title="Quitar vehículo" @click="form.vehiculos.splice(idx, 1)" />
                        </div>
                    </div>
                </div>

                <p class="text-xs text-muted-color m-0">
                    <i class="pi pi-info-circle mr-1"></i> El documento se descarga en Word: los textos fijos pueden corregirse en Word antes de firmar.
                </p>
            </div>

            <!-- COLUMNA DERECHA: VISTA PREVIA (la misma fuente del Word) -->
            <div class="lg:col-span-7 max-h-[75vh] overflow-y-auto p-2 sm:p-4 rounded-2xl bg-surface-100/80 dark:bg-surface-950/80 border border-surface-200 dark:border-surface-800 shadow-inner flex flex-col">
                <DocumentoHojaCanvas ref="canvasRef" :datos="datosCanvas" />
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-2 w-full pt-3 border-t border-surface-200 dark:border-surface-700">
                <Button label="Cancelar" icon="pi pi-times" text severity="secondary" :disabled="guardando" @click="$emit('update:visible', false)" />
                <Button v-if="!bloqueado" label="Guardar documento" icon="pi pi-check" severity="primary" :disabled="cargando" :loading="guardando" @click="guardar" />
            </div>
        </template>
    </Dialog>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useAvisar } from '@/composables/useAvisar';
import { useErroresValidacion } from '@/composables/useErroresValidacion';
import documentoServices from '@/services/documento.services';
import DocumentoHojaCanvas from './DocumentoHojaCanvas.vue';

// Documentos Word de Montaje y desmontaje: a la izquierda lo que se escribe (amarillo en el formato oficial) y lo
// que sale del expediente (solo lectura); a la derecha la vista previa, que es la fuente del Word.
const props = defineProps({
    visible: { type: Boolean, default: false },
    cotizacion: { type: Object, default: null },
    // 'logistica-evento' | 'nota-seguridad' | 'registro-vehiculos' | 'informe-cierre'
    documento: { type: String, default: 'logistica-evento' }
});

const emit = defineEmits(['update:visible', 'saved']);

const CONFIG = {
    'logistica-evento': { titulo: 'Logística Interna del Evento', estructura: 'logistica_evento', archivo: 'Logistica_Evento', conCite: true },
    'nota-seguridad': { titulo: 'Nota Interna a Seguridad', estructura: 'nota_seguridad', archivo: 'Nota_Seguridad', conCite: true },
    'registro-vehiculos': { titulo: 'Formulario de Registro de Vehículos', estructura: 'registro_vehiculos', archivo: 'Registro_Vehiculos', conCite: false },
    'informe-cierre': { titulo: 'Informe de Cierre', estructura: 'informe_cierre', archivo: 'Informe_Cierre', conCite: true }
};
// Campos de texto del Informe de Cierre (mismas claves que valida el backend)
const TEXTOS_CIERRE = ['novedades', 'detalle_montaje', 'detalle_desmontaje', 'detalle_acta_entrega', 'detalle_acta_devolucion', 'danos', 'sugerencias'];
const config = computed(() => CONFIG[props.documento] || CONFIG['logistica-evento']);

const cargando = ref(false);
const guardando = ref(false);
const bloqueado = ref(false);
const canvasRef = ref(null);
const plantilla = ref({});
const sistema = ref({});
const catalogoElementos = ref([]);

const form = reactive({
    fecha: '',
    cite: '',
    moscas: '',
    registro_difusion: false,
    paneleria: '',
    parqueo_desde: null,
    parqueo_hasta: null,
    accesos: '',
    elementos: [],
    horarios: [],
    vehiculos: [],
    hoja_ruta: '',
    ...Object.fromEntries(TEXTOS_CIERRE.map((campo) => [campo, ''])),
    cantidad_visitantes: null,
    cantidad_organizadores: null,
    evaluaciones: []
});

const avisar = useAvisar();

// Fechas: el formulario guarda texto ('YYYY-MM-DD', 'YYYY-MM-DD HH:MM', 'HH:MM'), lo que valida el backend
const dosDigitos = (n) => String(n).padStart(2, '0');
const fechaYMD = (d) => (d instanceof Date && !isNaN(d) ? `${d.getFullYear()}-${dosDigitos(d.getMonth() + 1)}-${dosDigitos(d.getDate())}` : '');
const horaTexto = (d) => (d instanceof Date && !isNaN(d) ? `${dosDigitos(d.getHours())}:${dosDigitos(d.getMinutes())}` : '');
const fechaHoraTexto = (d) => (d instanceof Date && !isNaN(d) ? `${fechaYMD(d)} ${horaTexto(d)}` : null);
const aFecha = (ymd) => (ymd ? new Date(`${String(ymd).slice(0, 10)}T12:00:00`) : null);
const aFechaHora = (texto) => (texto ? new Date(String(texto).replace(' ', 'T')) : null);
const aHora = (hm) => {
    if (!hm) return null;
    const [h, m] = hm.split(':').map(Number);
    const d = new Date();
    d.setHours(h, m, 0, 0);
    return d;
};
const dmy = (ymd) => (ymd ? String(ymd).slice(0, 10).split('-').reverse().join('/') : '');
const dm = (ymd) => dmy(ymd).slice(0, 5);
const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const fechaLarga = (ymd) => {
    const d = aFecha(ymd);
    return d ? `${d.getDate()} de ${MESES[d.getMonth()]} de ${d.getFullYear()}` : '';
};

// Lo que se envía al guardar (mismas claves que valida el backend)
const payload = () => {
    if (props.documento === 'logistica-evento') {
        const { fecha, cite, registro_difusion, paneleria, parqueo_desde, parqueo_hasta, accesos, elementos } = form;
        return { fecha, cite, registro_difusion, paneleria, parqueo_desde, parqueo_hasta, accesos, elementos };
    }
    if (props.documento === 'nota-seguridad') {
        const { fecha, cite, moscas, horarios } = form;
        return { fecha, cite, moscas, horarios };
    }
    if (props.documento === 'informe-cierre') {
        const { fecha, cite, hoja_ruta, moscas, cantidad_visitantes, cantidad_organizadores, evaluaciones } = form;
        return { fecha, cite, hoja_ruta, moscas, ...Object.fromEntries(TEXTOS_CIERRE.map((campo) => [campo, form[campo]])), cantidad_visitantes, cantidad_organizadores, evaluaciones };
    }
    return { fecha: form.fecha, vehiculos: form.vehiculos };
};

const { errores, reiniciar: reiniciarValidacion, manejarError } = useErroresValidacion(payload);

const cargarFormulario = async () => {
    if (!props.cotizacion?.id) return;
    try {
        cargando.value = true;
        reiniciarValidacion();
        const { data } = await documentoServices.getFormularioMontaje(props.cotizacion.id, props.documento);
        plantilla.value = data.plantilla || {};
        sistema.value = data.datos_sistema || {};
        catalogoElementos.value = data.elementos || [];
        bloqueado.value = !!data.bloqueado;
        const v = data.valores_defecto || {};
        Object.assign(form, {
            fecha: v.fecha || fechaYMD(new Date()),
            cite: v.cite ?? '',
            moscas: v.moscas ?? '',
            registro_difusion: !!v.registro_difusion,
            paneleria: v.paneleria ?? '',
            parqueo_desde: v.parqueo_desde ?? null,
            parqueo_hasta: v.parqueo_hasta ?? null,
            accesos: v.accesos ?? '',
            elementos: (v.elementos || []).map((e) => ({ ...e })),
            horarios: (v.horarios || []).map((h) => ({ ...h })),
            vehiculos: (v.vehiculos || []).map((h) => ({ ...h })),
            hoja_ruta: v.hoja_ruta ?? '',
            ...Object.fromEntries(TEXTOS_CIERRE.map((campo) => [campo, v[campo] ?? ''])),
            cantidad_visitantes: v.cantidad_visitantes ?? null,
            cantidad_organizadores: v.cantidad_organizadores ?? null,
            evaluaciones: (v.evaluaciones || []).map((e) => ({ ...e }))
        });
        if (props.documento === 'registro-vehiculos' && !form.vehiculos.length && !bloqueado.value) agregarVehiculo();
    } catch (e) {
        avisar({ titulo: 'Error', mensaje: e.response?.data?.message || 'No se pudo cargar el formulario.', severity: 'danger', icono: 'pi pi-times-circle' });
        emit('update:visible', false);
    } finally {
        cargando.value = false;
    }
};

watch(() => props.visible, (val) => val && cargarFormulario(), { immediate: true });

// Informe de Cierre: escala de calificación y preguntas de la plantilla; el promedio solo con todas calificadas
const escala = computed(() => {
    const { minimo, maximo } = plantilla.value.escala_evaluacion || {};
    return Number.isInteger(minimo) && Number.isInteger(maximo) ? Array.from({ length: maximo - minimo + 1 }, (_, i) => ({ label: String(minimo + i), valor: minimo + i })) : [];
});
const textoPregunta = (codigo) => (plantilla.value.preguntas_evaluacion || []).find((p) => p.codigo === codigo)?.texto || codigo;
const promedioEvaluacion = computed(() => {
    const notas = form.evaluaciones.map((e) => e.calificacion);
    if (!notas.length || notas.some((n) => n === null || n === undefined)) return '';
    return (notas.reduce((a, n) => a + Number(n), 0) / notas.length).toLocaleString('es-BO', { maximumFractionDigits: 1 });
});

const nombreElemento = (id) => catalogoElementos.value.find((e) => Number(e.id) === Number(id))?.nombre || '';

// Nota a Seguridad: filas agrupadas en el orden de la plantilla (idx = posición en form.horarios)
const gruposHorarios = computed(() => (Array.isArray(plantilla.value.grupos_horarios) ? plantilla.value.grupos_horarios : []));
const filasDeGrupo = (codigo) => form.horarios.map((fila, idx) => ({ fila, idx })).filter((item) => item.fila.codigo_actividad === codigo);
const agregarHorario = (codigo) => {
    const ultima = [...form.horarios].reverse().find((h) => h.codigo_actividad === codigo);
    const nueva = { codigo_actividad: codigo, ambiente: sistema.value.espacios_texto || '', fecha_desde: '', fecha_hasta: null, lugar_acceso: '', hora_ingreso: '', hora_salida: '', ...(ultima ? { ...ultima } : {}) };
    // Se inserta tras la última fila de su grupo para mantener el orden
    const posicion = ultima ? form.horarios.lastIndexOf(ultima) + 1 : form.horarios.length;
    form.horarios.splice(posicion, 0, nueva);
};
const agregarVehiculo = () => {
    const ultimo = form.vehiculos[form.vehiculos.length - 1];
    form.vehiculos.push({ placa: '', fecha_ingreso: ultimo?.fecha_ingreso || '', fecha_salida: ultimo?.fecha_salida || '' });
};

// "25/09, 26/09 y 27/09" (hasta 4 días) o "25/09 al 30/09"
const fechasHorario = (h) => {
    if (!h.fecha_desde) return '';
    if (!h.fecha_hasta || h.fecha_hasta === h.fecha_desde) return dm(h.fecha_desde);
    const dias = [];
    for (let d = aFecha(h.fecha_desde); d <= aFecha(h.fecha_hasta) && dias.length < 5; d.setDate(d.getDate() + 1)) dias.push(dm(fechaYMD(d)));
    if (dias.length > 4) return `${dm(h.fecha_desde)} al ${dm(h.fecha_hasta)}`;
    return dias.length > 1 ? `${dias.slice(0, -1).join(', ')} y ${dias[dias.length - 1]}` : dias[0];
};

const parqueoTexto = computed(() => {
    const [fd, hd] = String(form.parqueo_desde || '').split(' ');
    const [fh, hh] = String(form.parqueo_hasta || '').split(' ');
    if (!fd || !fh) return '';
    return fd === fh ? `${dmy(fd)} de Hrs. ${hd} a Hrs. ${hh}` : `${dmy(fd)} Hrs. ${hd} al ${dmy(fh)} Hrs. ${hh}`;
});

const datosLectura = computed(() => {
    const s = sistema.value;
    const comunes = [
        { etiqueta: 'Evento', valor: s.evento_nombre, ancho: true },
        { etiqueta: 'Tipo de evento', valor: s.tipo_evento },
        { etiqueta: 'Espacio(s)', valor: s.espacios_texto }
    ];
    if (props.documento === 'logistica-evento') {
        return [
            ...comunes,
            { etiqueta: 'Institución', valor: s.institucion_nombre, ancho: true },
            { etiqueta: 'Responsable de recepción', valor: s.responsable_nombre },
            { etiqueta: 'Cédula de identidad', valor: s.responsable_ci },
            { etiqueta: 'Fecha del evento', valor: [s.fecha_evento_texto, s.hora_evento_inicio && `${s.hora_evento_inicio} a ${s.hora_evento_fin}`].filter(Boolean).join(' · ') },
            { etiqueta: 'Montaje', valor: s.montaje_texto },
            { etiqueta: 'Desmontaje', valor: s.desmontaje_texto },
            { etiqueta: 'Ingreso organizadores', valor: s.ingreso_organizadores_texto },
            { etiqueta: 'Salida organizadores', valor: s.salida_organizadores_texto },
            { etiqueta: 'Apertura de puertas', valor: s.apertura_puertas_texto },
            { etiqueta: 'Cierre de puertas', valor: s.cierre_puertas_texto },
            { etiqueta: 'Orden tomada por', valor: plantilla.value.orden_tomada_por },
            { etiqueta: 'Jefe de Unidad', valor: plantilla.value.jefe_unidad }
        ];
    }
    if (props.documento === 'nota-seguridad') {
        return [
            ...comunes,
            { etiqueta: 'Fecha(s) del evento', valor: s.fechas_evento_texto },
            { etiqueta: 'Organizador', valor: s.organizador },
            { etiqueta: 'Destinatario', valor: [plantilla.value.destinatario_nombre, plantilla.value.destinatario_cargo].filter(Boolean).join(' · '), ancho: true }
        ];
    }
    if (props.documento === 'informe-cierre') {
        return [
            ...comunes,
            { etiqueta: 'Fecha(s) del evento', valor: s.fechas_evento_texto },
            { etiqueta: 'Arrendatario', valor: [s.arrendatario_nombre, s.arrendatario_ci && `CI ${s.arrendatario_ci}`].filter(Boolean).join(' · '), ancho: true },
            { etiqueta: 'Contrato', valor: s.contrato_numero && `UCPP-CA N° ${s.contrato_numero}` },
            { etiqueta: 'Cliente', valor: s.tipo_cliente },
            { etiqueta: 'Arrendamiento', valor: s.monto_total && `Bs ${s.monto_total}` },
            { etiqueta: 'Ingreso validado', valor: s.monto_pagado && `Bs ${s.monto_pagado}` },
            { etiqueta: 'Garantía a devolver', valor: s.monto_garantia && `Bs ${s.monto_garantia}` },
            { etiqueta: 'Servicios adicionales', valor: s.monto_servicios && `Bs ${s.monto_servicios}` },
            { etiqueta: 'Destinatario', valor: (plantilla.value.destinatarios || []).map((p) => p.nombre).join(', '), ancho: true }
        ];
    }
    return comunes;
});

const datosCanvas = computed(() => {
    const anio = (form.fecha || fechaYMD(new Date())).slice(0, 4);
    const base = {
        ...plantilla.value,
        ...sistema.value,
        fecha: form.fecha,
        anio,
        tipo_estructura: config.value.estructura,
        resaltar_variables: false,
        titulo: `${config.value.archivo}_${props.cotizacion?.codigo || props.cotizacion?.id || 'CFCHM'}`
    };
    if (props.documento === 'logistica-evento') {
        return {
            ...base,
            cite: form.cite || '____',
            registro_difusion_texto: form.registro_difusion ? plantilla.value.texto_registro_si : plantilla.value.texto_registro_no,
            paneleria: form.paneleria,
            parqueo_texto: parqueoTexto.value,
            accesos: String(form.accesos || '').toLocaleUpperCase('es'),
            elementos_detalle: form.elementos.filter((e) => Number(e.cantidad) > 0).map((e) => ({ cantidad: e.cantidad, nombre: nombreElemento(e.elemento_logistica_id) }))
        };
    }
    if (props.documento === 'nota-seguridad') {
        return {
            ...base,
            cite: form.cite || '____',
            moscas: String(form.moscas || '').toUpperCase(),
            fecha_texto: fechaLarga(form.fecha),
            horarios: form.horarios.map((h) => ({ ...h, fecha_texto: fechasHorario(h) }))
        };
    }
    if (props.documento === 'informe-cierre') {
        return {
            ...base,
            cite: form.cite || '____',
            hoja_ruta: form.hoja_ruta,
            moscas: String(form.moscas || '').toUpperCase(),
            ...Object.fromEntries(TEXTOS_CIERRE.map((campo) => [campo, form[campo]])),
            cantidad_visitantes: form.cantidad_visitantes ?? '',
            cantidad_organizadores: form.cantidad_organizadores ?? '',
            calificaciones: Object.fromEntries(form.evaluaciones.map((e) => [e.codigo, e.calificacion ?? ''])),
            promedio_evaluacion: promedioEvaluacion.value
        };
    }
    return {
        ...base,
        total_vehiculos: String(form.vehiculos.length),
        vehiculos: form.vehiculos.map((v) => ({ placa: String(v.placa || '').toUpperCase(), fecha_ingreso_texto: dmy(v.fecha_ingreso), fecha_salida_texto: dmy(v.fecha_salida) }))
    };
});

const guardar = async () => {
    try {
        guardando.value = true;
        const res = await documentoServices.guardarDocumentoMontaje(props.cotizacion.id, props.documento, {
            ...payload(),
            // Contenido del canvas sin paginar: la fuente del Word
            html_canvas: canvasRef.value?.capturarHtmlWord() || ''
        });
        emit('saved', res.data);
        emit('update:visible', false);
        avisar({ titulo: 'Documento registrado', mensaje: res.data?.message || 'Documento guardado con éxito.', detalle: 'Descárguelo en Word, hágalo firmar y suba el PDF firmado.' });
    } catch (e) {
        await manejarError(e, 'No se pudo guardar el documento.');
    } finally {
        guardando.value = false;
    }
};
</script>
