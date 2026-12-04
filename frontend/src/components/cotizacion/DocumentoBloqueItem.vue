<template>
    <div class="bloque-contenido-item flow-root text-justify text-[#1a1a1a]">
        <!-- 1. CITE Y FECHA (Alineado a la izquierda según plantilla oficial) -->
        <div v-if="bloque.tipo === 'cite'" class="text-left mb-3.5 text-[11pt] leading-[1.2]">
            <div>La Paz, <span :class="claseVariable">{{ fechaFormateada }}</span></div>
            <div class="font-bold">{{ datos.prefijo_cite || 'MEFP/UCPP/ UCFCM/NE Nº' }} <span :class="claseVariable">{{ datos.cite || '0498' }}</span>/{{ datos.anio || anioActual }}</div>
        </div>

        
        <!-- BLOQUES NOTA INTERNA: REMISIÓN DE DEPÓSITO Y EMISIÓN DE FACTURA -->
        <div v-else-if="bloque.tipo === 'factura_encabezado_ni'" class="text-center mb-1.5 text-[10.5pt] leading-[1.15]">
            <div class="font-bold uppercase">{{ datos.titulo_superior || 'UNIDAD DE COORDINACIÓN DE PROGRAMAS Y PROYECTOS' }}</div>
            <div class="font-bold uppercase">{{ datos.subtitulo_documento || 'NOTA INTERNA' }}</div>
            <div class="font-bold">
                {{ datos.prefijo_cite || 'MEFP/UCPP/UCFCM/NI Nº' }}
                <span :class="claseVariable">{{ datos.cite || '0683' }}</span>/{{ datos.anio || anioActual }}
            </div>
            <div style="border-bottom: 1.5px solid #000000; margin-top: 4pt; margin-bottom: 5pt;"></div>
        </div>

        <div v-else-if="bloque.tipo === 'factura_tabla_cabecera'" class="mb-2 text-[10pt] leading-[1.15]">
            <table class="w-full border-collapse">
                <tbody>
                    <tr>
                        <td class="w-[14%] font-bold align-top py-0.5">A:</td>
                        <td class="py-0.5">
                            <div>{{ datos.destinatario_nombre || 'Humberto Nina Apaza' }}</div>
                            <div class="font-bold uppercase">{{ datos.destinatario_cargo_institucion || 'JEFE DE LA UNIDAD ADMINISTRATIVA FINANCIERA' }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-[14%] font-bold align-top py-0.5">VÍA:</td>
                        <td class="py-0.5 space-y-1">
                            <template v-if="viaPersonasLista.length > 0">
                                <div v-for="(vp, vIdx) in viaPersonasLista" :key="vIdx">
                                    <div>{{ vp.nombre }}</div>
                                    <div class="font-bold uppercase">{{ vp.cargo }}</div>
                                </div>
                            </template>
                            <template v-else>
                                <div>{{ datos.via_nombre || 'Riery Mauricio Rodríguez Reynal' }}</div>
                                <div class="font-bold uppercase">{{ datos.via_cargo || 'JEFE DE LA UNIDAD CAMPO FERIAL CHUQUIAGO MARKA' }}</div>
                            </template>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-[14%] font-bold align-top py-0.5">DE:</td>
                        <td class="py-0.5">
                            <div :class="claseVariable">{{ datos.remitente_nombre || 'Heidy Alicia Burgoa Beltrán' }}</div>
                            <div class="font-bold uppercase">{{ datos.remitente_cargo || 'PROFESIONAL EN COMERCIALIZACIÓN Y VENTAS' }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-[14%] font-bold align-top py-0.5">REF.:</td>
                        <td class="py-0.5 font-bold uppercase">
                            <div>{{ datos.referencia_titulo || 'REMISIÓN DE DEPÓSITO Y SOLICITUD DE EMISIÓN DE FACTURA' }}</div>
                            <div>EVENTO: <span :class="claseVariable">{{ datos.evento_nombre || 'ASAMBLEA DE CIRCUITO DE LOS TESTIGOS DE JEHOVÁ AYMARA (AP-1)' }}</span></div>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-[14%] font-bold align-top py-0.5">FECHA:</td>
                        <td class="py-0.5">La Paz, <span :class="claseVariable">{{ fechaFormateada }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p v-else-if="bloque.tipo === 'factura_parrafo_depositos'" class="text-justify mb-1.5 text-[10pt] leading-[1.15]">
            {{ datos.parrafo_intro || 'Mediante la presente, me dirijo a usted, en cumplimiento del Reglamento Operativo del Campo Ferial Chuquiago Marka, con el propósito de remitir los comprobantes de depósitos bancarios correspondientes al evento de referencia' }}
            a realizarse en el <span :class="claseVariable">{{ datos.espacios_texto || 'Teatro Auditorio Illimani' }}</span>
            en fecha(s) <span :class="claseVariable">{{ datos.fechas_evento_texto || '27 de diciembre del 2026' }}</span>
            <span :class="claseVariable">(monto cotizado: Bs{{ datos.monto_cotizado_texto || '7.500' }})</span>,
            conforme el siguiente detalle:
        </p>

        <table v-else-if="bloque.tipo === 'factura_tabla_depositos'" class="tabla-nota-interna-oficial">
            <thead>
                <tr>
                    <th style="width: 6%;">N°</th>
                    <th style="width: 28%;">BANCO UNION</th>
                    <th style="width: 27%;">CONCEPTO</th>
                    <th style="width: 12%;">FECHA</th>
                    <th style="width: 15%;">N° DEPOSITO/ COMPROBANTE</th>
                    <th style="width: 12%;">MONTO Bs.</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(dep, dIdx) in depositosLista" :key="dIdx">
                    <td class="text-center">{{ dep.numero || (dIdx + 1) }}</td>
                    <td class="text-left" :class="claseVariable">{{ dep.banco_cuenta }}</td>
                    <td class="text-center uppercase" :class="claseVariable">{{ dep.concepto }}</td>
                    <td class="text-center" :class="claseVariable">{{ dep.fecha }}</td>
                    <td class="text-center" :class="claseVariable">{{ dep.comprobante }}</td>
                    <td class="text-right" :class="claseVariable">{{ dep.monto }}</td>
                </tr>
            </tbody>
        </table>

        <p v-else-if="bloque.tipo === 'factura_parrafo_solicitud'" class="text-justify mb-1.5 text-[10pt] leading-[1.15]">
            {{ datos.parrafo_factura || 'Asimismo, se le solicita la emisión de factura según el siguiente detalle:' }}
        </p>

        <table v-else-if="bloque.tipo === 'factura_tabla_detalle'" class="tabla-nota-interna-oficial">
            <thead>
                <tr>
                    <th style="width: 38%;">NOMBRE</th>
                    <th style="width: 14%;">NIT</th>
                    <th style="width: 14%;">MONTO BS</th>
                    <th style="width: 34%;">CONCEPTO</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(fac, fIdx) in facturasLista" :key="fIdx">
                    <td class="text-left uppercase" :class="claseVariable">{{ fac.nombre }}</td>
                    <td class="text-center" :class="claseVariable">{{ fac.nit }}</td>
                    <td class="text-right" :class="claseVariable">{{ fac.monto }}</td>
                    <td class="text-center uppercase" :class="claseVariable">{{ fac.concepto }}</td>
                </tr>
            </tbody>
        </table>

        <div v-else-if="bloque.tipo === 'factura_cierre_y_pie'" class="text-[10pt] leading-[1.15]">
            <p class="mb-1.5 text-justify">
                Al efecto, remitir la factura al <span :class="claseVariable">{{ datos.contacto_entrega_nombre || 'Sr. Manuel Salas' }}</span>
                (<span :class="claseVariable">Celular {{ datos.contacto_entrega_telefono || 'xxx' }}</span>)
            </p>
            <p class="mb-3 text-justify">
                {{ datos.formula_cierre || 'Es cuanto se informa para fines consiguientes.' }}
            </p>
            <div class="text-[8pt] leading-[1.2] text-black">
                <div>H. R.: <span :class="claseVariable">{{ datos.hoja_ruta || '2026-45040-R' }}</span></div>
                <div class="uppercase"><span :class="claseVariable">{{ datos.moscas || 'HNA/RMRR/JLJC/HABB' }}</span></div>
                <div>{{ datos.adjuntos || 'Adj. Boucher de Deposito Bancario' }}</div>
                <div>{{ datos.copia || 'CC: Arch' }}</div>
            </div>
        </div>

        <!-- BLOQUE GRANULAR DE LÍNEA DE TEXTO (Soporte nativo 1:1 de saltos de línea Enter y paginación fluida) -->
        <p
            v-else-if="bloque.tipo === 'linea_texto'"
            :class="[
                'text-justify text-[11pt] leading-[1.2] break-words',
                bloque.data?.extraClass || '',
                bloque.data?.esUltima ? (bloque.data?.margenFinal || 'mb-3') : 'm-0'
            ]"
        >{{ bloque.data?.texto !== '' ? bloque.data?.texto : '\u00A0' }}</p>

        <!-- TÍTULO DE SECCIÓN O PÁRRAFO ADICIONAL -->
        <div
            v-else-if="bloque.tipo === 'titulo_seccion_bloque'"
            :class="['font-bold mb-1 text-[11pt] leading-[1.2]', bloque.data?.uppercase ? 'uppercase' : '']"
        >{{ bloque.data?.titulo }}</div>

        <!-- FÓRMULA DE ANTEFIRMA (Atentamente,) -->
        <p
            v-else-if="bloque.tipo === 'formula_atentamente'"
            class="font-semibold text-[11pt] leading-[1.2] mb-8 m-0"
        >{{ bloque.data?.texto || 'Atentamente,' }}</p>

        
        <!-- ======================================================================= -->
        <!-- BLOQUES OFICIALES: FORMULARIO DE VERIFICACIÓN DE HABILITACIÓN (TABLAS) -->
        <!-- ======================================================================= -->
        <div v-else-if="bloque.tipo === 'verif_encabezado'">
            <div class="verif-titulo-principal">
                <div>{{ datos.subtitulo_institucional || 'CAMPO FERIAL CHUQUIAGO MARKA' }}</div>
                <div
                    v-for="(linea, lIdx) in dividirLineas(datos.titulo_formulario || 'FORMULARIO DE VERIFICACIÓN DE HABILITACIÓN / INHABILITACIÓN DEL ARRENDATARIO')"
                    :key="lIdx"
                    class="break-words"
                >{{ linea || '\u00A0' }}</div>
            </div>
            <div class="verif-finalidad">
                <p
                    v-for="(linea, lIdx) in dividirLineas(datos.finalidad || 'Dejar constancia de la verificación previa efectuada por el Ejecutivo Comercial respecto a la habilitación del solicitante y del evento, conforme a los criterios establecidos en el Reglamento Operativo del Campo Ferial Chuquiago Marka.')"
                    :key="lIdx"
                    class="text-justify m-0 break-words"
                ><b v-if="lIdx === 0">Finalidad: </b>{{ linea || '\u00A0' }}</p>
            </div>
        </div>

        <table v-else-if="bloque.tipo === 'verif_tabla_datos'" class="tabla-verificacion-oficial">
            <tbody>
                <tr>
                    <th colspan="4" class="th-celeste text-left">1. DATOS DE IDENTIFICACIÓN DE LA SOLICITUD</th>
                </tr>
                <tr>
                    <td class="font-bold text-left" style="width: 19%;">Fecha de solicitud:</td>
                    <td class="text-left" style="width: 31%;"><span :class="['linea-dato-verif', claseVariable]">{{ datos.fecha_solicitud_texto || datos.fecha_solicitud || ' ' }}</span></td>
                    <td class="font-bold text-left" style="width: 21%;">Representante / Responsable:</td>
                    <td class="text-left" style="width: 29%;"><span :class="['linea-dato-verif', claseVariable]">{{ datos.representante || ' ' }}</span></td>
                </tr>
                <tr>
                    <td class="font-bold text-left">Denominación del evento:</td>
                    <td class="text-left"><span :class="['linea-dato-verif', claseVariable]">{{ datos.denominacion_evento || ' ' }}</span></td>
                    <td class="font-bold text-left">NIT / C.I.:</td>
                    <td class="text-left"><span :class="['linea-dato-verif', claseVariable]">{{ datos.nit_ci || ' ' }}</span></td>
                </tr>
                <tr>
                    <td class="font-bold text-left">Fecha(s) solicitada(s):</td>
                    <td class="text-left"><span :class="['linea-dato-verif', claseVariable]">{{ datos.fechas_solicitadas || ' ' }}</span></td>
                    <td class="font-bold text-left">Teléfono / contacto:</td>
                    <td class="text-left"><span :class="['linea-dato-verif', claseVariable]">{{ datos.telefono_contacto || ' ' }}</span></td>
                </tr>
                <tr>
                    <td class="font-bold text-left">Ambiente(s) solicitado(s):</td>
                    <td class="text-left"><span :class="['linea-dato-verif', claseVariable]">{{ datos.ambientes_solicitados || ' ' }}</span></td>
                    <td class="font-bold text-left">Tipo de evento:</td>
                    <td class="text-left"><span :class="['linea-dato-verif', claseVariable]">{{ datos.tipo_evento || ' ' }}</span></td>
                </tr>
            </tbody>
        </table>

        <table v-else-if="bloque.tipo === 'verif_criterios_header'" class="tabla-verificacion-oficial" style="margin-bottom: 0;">
            <tbody>
                <tr>
                    <th class="th-celeste text-center" style="width: 8%;">N.º</th>
                    <th class="th-celeste text-center" style="width: 62%;">CRITERIO DE VERIFICACIÓN</th>
                    <th class="th-celeste text-center" style="width: 30%;">VERIFICACIÓN</th>
                </tr>
            </tbody>
        </table>

        <table
            v-else-if="bloque.tipo === 'verif_criterio_fila'"
            class="tabla-verificacion-oficial tabla-criterios-continua"
            :style="bloque.data?.esUltima ? 'margin-bottom: 10pt;' : 'margin-bottom: 0;'"
        >
            <tbody>
                <tr>
                    <td class="text-center" style="width: 8%;">{{ bloque.data?.numero }}</td>
                    <td class="text-left" style="width: 62%;">
                        <p
                            v-for="(linea, lIdx) in dividirLineas(bloque.data?.criterio)"
                            :key="lIdx"
                            class="text-left m-0 break-words"
                        >{{ linea || '\u00A0' }}</p>
                    </td>
                    <td class="text-center" style="width: 30%;">
                        <span class="verif-si-no-opcion">( <b v-if="bloque.data?.respuesta === 'si'" :class="claseVariable">X</b><span v-else>&nbsp;&nbsp;</span> ) Si</span>
                        <span class="verif-si-no-opcion">( <b v-if="bloque.data?.respuesta === 'no'" :class="claseVariable">X</b><span v-else>&nbsp;&nbsp;</span> ) No</span>
                    </td>
                </tr>
            </tbody>
        </table>

        <table v-else-if="bloque.tipo === 'verif_resultado'" class="tabla-verificacion-oficial">
            <tbody>
                <tr>
                    <th class="th-celeste text-left">2. RESULTADO DE LA VERIFICACIÓN</th>
                </tr>
                <tr>
                    <td class="text-left" style="padding: 8pt 9pt;">
                        <div
                            v-for="(op, opIdx) in opcionesResultadoVerif"
                            :key="op.codigo || opIdx"
                            class="opcion-resultado-fila"
                        >
                            <span :class="['casilla-check-box', datos.resultado === op.codigo ? claseVariable : '']">{{ datos.resultado === op.codigo ? 'X' : ' ' }}</span>
                            <span :class="datos.resultado === op.codigo ? 'font-bold' : ''">{{ op.texto }}</span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <table v-else-if="bloque.tipo === 'verif_justificacion'" class="tabla-verificacion-oficial">
            <tbody>
                <tr>
                    <th class="th-celeste text-left">3. JUSTIFICACIÓN / OBSERVACIONES DEL RESULTADO</th>
                </tr>
                <tr>
                    <td class="text-left" style="padding: 8pt 9pt; min-height: 46pt;">
                        <template v-if="datos.justificacion && String(datos.justificacion).trim().length > 0">
                            <p
                                v-for="(linea, lIdx) in dividirLineas(datos.justificacion)"
                                :key="lIdx"
                                :class="['text-justify m-0 break-words', claseVariable]"
                            >{{ linea || ' ' }}</p>
                        </template>
                        <template v-else>
                            <div class="linea-guia-justif"></div>
                            <div class="linea-guia-justif"></div>
                        </template>
                    </td>
                </tr>
            </tbody>
        </table>

        <div v-else-if="bloque.tipo === 'verif_nota'" class="verif-nota-legal">
            <p
                v-for="(linea, lIdx) in dividirLineas(datos.nota_legal || 'La habilitación consignada en el presente formulario constituye una verificación previa para la continuidad del trámite y no implica reserva definitiva del espacio, aprobación del evento ni perfeccionamiento de la relación contractual. Cualquier incumplimiento o antecedente identificado posteriormente podrá dar lugar a la revisión de la habilitación, conforme al Reglamento Operativo y demás normativa aplicable.')"
                :key="lIdx"
                class="text-justify m-0 break-words"
            ><b v-if="lIdx === 0">Nota: </b>{{ linea || '\u00A0' }}</p>
        </div>

        <!-- 2. TÍTULOS TABULARES -->
        <div v-else-if="bloque.tipo === 'titulo_memo'" class="text-center my-3">
            <span class="text-[13pt] font-bold tracking-widest uppercase">MEMORÁNDUM</span>
        </div>
        <div v-else-if="bloque.tipo === 'titulo_informe'" class="text-center my-3">
            <span class="text-[12pt] font-bold tracking-wider uppercase">INFORME TÉCNICO</span>
        </div>

        <!-- 3. ENCABEZADO TABULAR OFICIAL (NI, INF, MEM) -->
        <div v-else-if="bloque.tipo === 'encabezado_tabular'" class="mb-3 pb-1 border-b-2 border-black text-[9.5pt] leading-[1.18]">
            <table class="w-full border-collapse">
                <tbody>
                    <tr>
                        <td class="w-[12%] font-bold align-top py-0.5">A:</td>
                        <td class="py-0.5">
                            <div :class="['font-bold', claseVariable]">{{ datos.destinatario_nombre || 'Manuel Salas' }}</div>
                            <div :class="claseVariable">{{ datos.destinatario_cargo_institucion || 'ENCARGADO DE NEGOCIOS – TESTIGOS DE JEHOVÁ' }}</div>
                        </td>
                    </tr>
                    <tr v-if="datos.via_nombre">
                        <td class="w-[12%] font-bold align-top py-0.5">VÍA:</td>
                        <td class="py-0.5">
                            <div class="font-bold">{{ datos.via_nombre }}</div>
                            <div>{{ datos.via_cargo || 'CARGO VÍA' }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-[12%] font-bold align-top py-0.5">DE:</td>
                        <td class="py-0.5">
                            <div class="font-bold">{{ datos.remitente_nombre || 'REMITENTE OFICIAL' }}</div>
                            <div>{{ datos.remitente_cargo || 'CARGO REMITENTE' }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-[12%] font-bold align-top py-0.5">REF.:</td>
                        <td :class="['py-0.5 font-bold uppercase', claseVariable]">{{ datos.referencia || datos.titulo || 'ASUNTO OFICIAL' }}</td>
                    </tr>
                    <tr>
                        <td class="w-[12%] font-bold align-top py-0.5">FECHA:</td>
                        <td class="py-0.5">La Paz, <span :class="claseVariable">{{ fechaFormateada }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 4. DESTINATARIO Y REFERENCIA DE CARTA / COTIZACIÓN (Interlineado amplio y espaciado claro) -->
        <div v-else-if="bloque.tipo === 'destinatario_carta'" class="mb-3 leading-[1.18] text-[11pt]">
            <div>Señor:</div>
            <div :class="claseVariable">{{ datos.destinatario_nombre || 'Manuel Salas' }}</div>
            <div :class="['font-bold uppercase', claseVariable]">{{ datos.destinatario_cargo_institucion || 'ENCARGADO DE NEGOCIOS – TESTIGOS DE JEHOVÁ' }}</div>
            <div><u>Presente</u>. -</div>

            <div class="text-right my-3 font-bold leading-[1.18]">
                REF.: RESPUESTA A SOLICITUD DE COTIZACIÓN POR ARRENDAMIENTO DE AMBIENTES - <span :class="['uppercase', claseVariable]">{{ datos.evento_nombre || 'ASAMBLEA DE CIRCUITO AYMARA (AP1)' }}</span>
            </div>

            <p class="mb-2 mt-2">De mi consideración:</p>
        </div>

        <!-- 5. PÁRRAFO DE AGRADECIMIENTO (Interlineado 1.2, párrafo con separación) -->
        <div v-else-if="bloque.tipo === 'parrafo_agradecimiento'" class="text-justify mb-3 text-[11pt] leading-[1.2]">
            <p
                v-for="(linea, lIdx) in dividirLineas(datos.parrafo_agradecimiento || datos.parrafo_intro || 'Agradeciendo la consideración del Campo Ferial Chuquiago Marka para la realización de su evento, expresamos nuestra disposición para atender sus consultas y requerimientos, brindando la orientación y coordinación necesarias para la adecuada organización y desarrollo de la actividad.')"
                :key="lIdx"
                class="text-justify m-0 break-words"
            >{{ linea || '\u00A0' }}</p>
        </div>

        <!-- 6. PÁRRAFO DE DISPONIBILIDAD -->
        <p v-else-if="bloque.tipo === 'parrafo_disponibilidad'" class="text-justify mb-3 text-[11pt] leading-[1.2]">
            Al respecto, de acuerdo a su solicitud<template v-if="datos.del_texto"> de fecha <b :class="claseVariable">{{ datos.del_texto }}</b></template>, le informamos que la(s) fecha(s) solicitada(s)
            {{ (datos.fechas_evento_texto || '').toLowerCase().startsWith('del ') ? '' : 'del ' }}<b :class="claseVariable">{{ datos.fechas_evento_texto || '27 de diciembre del 2026' }}</b>
            (montaje el <b :class="claseVariable">{{ datos.fecha_montaje_texto || '26 de diciembre de 2026' }}</b>
            y desmontaje el <b :class="claseVariable">{{ datos.fecha_desmontaje_texto || '26 de diciembre de 2026' }}</b>)
            se encuentra(n) disponible(s) para el desarrollo de su evento
            <b :class="claseVariable">{{ datos.evento_nombre || 'ASAMBLEA DE CIRCUITO AYMARA (AP1)' }}</b>,
            a realizarse en el <b :class="claseVariable">{{ datos.espacios_texto || 'Teatro Auditorio Illimani' }}</b>
            para lo cual se adjunta la cotización respectiva.
        </p>

        <!-- 7. PÁRRAFO INTRO FORMALIZACIÓN -->
        <p v-else-if="bloque.tipo === 'formalizacion_intro'" class="text-justify mb-2.5 text-[11pt] leading-[1.2]">
            Para efectos de formalizar el arrendamiento y proceder con la reserva de la(s) fecha(s) solicitada(s), deberá efectuar, dentro del plazo de <b :class="claseVariable">{{ datos.plazo || 'tres (3) días hábiles' }}</b> computables a partir de la recepción de la presente:
        </p>

        <!-- 8. INCISO A: ANTICIPO (Con sangría izquierda institucional) -->
        <div v-else-if="bloque.tipo === 'inciso_anticipo'" class="mb-2.5 text-justify pl-4 text-[11pt] leading-[1.18]">
            <b>A. Servicio de arrendamiento:</b> Depósito bancario original o comprobante de transferencia electrónica por el <b>{{ datos.porcentaje_anticipo || 20 }}% del monto total cotizado</b> de arrendamiento por concepto de <b>ANTICIPO</b> a la Cuenta corriente fiscal del Banco Unión S.A. N° {{ datos.cuenta_anticipo_numero || '10000041434220' }} “{{ datos.cuenta_anticipo_titular || 'MEFP-UCPP-RECURSOS PROPIOS' }}”, consignando en la glosa el nombre de su evento.
        </div>

        <!-- 9. INCISO B: DOCUMENTACIÓN LEGAL (INTRO) -->
        <div v-else-if="bloque.tipo === 'legal_intro'" class="mb-1 text-justify pl-4 text-[11pt] leading-[1.18]">
            <b>B. Documentación legal:</b> Se deberá remitir la siguiente documentación para la elaboración y suscripción del documento contractual, de acuerdo con la naturaleza jurídica del solicitante, conforme al siguiente detalle:
        </div>

        <!-- 10. REQUISITOS LEGALES GRANULARES (Permite distribución fluida entre páginas sin espacios en blanco) -->
        <div v-else-if="bloque.tipo === 'req_filtro_titulo'" class="font-bold pl-7 mt-1 mb-0.5 text-[11pt] leading-[1.15]">
            {{ bloque.data }}
        </div>
        <div v-else-if="bloque.tipo === 'req_filtro_item'" class="flex items-start gap-1.5 pl-11 mb-0.5 text-[11pt] leading-[1.15]">
            <span class="font-bold shrink-0">{{ getRomano(bloque.data.index) }}.</span>
            <span class="break-words"><template v-for="(linea, lIdx) in dividirLineas(bloque.data.texto)" :key="lIdx"><br v-if="lIdx > 0" />{{ linea }}</template></span>
        </div>

        <div v-else-if="bloque.tipo === 'requisitos_lista'" class="mb-2 text-justify">
            <template v-if="requisitosDataFiltrados">
                <div class="font-bold pl-7 mb-0.5 text-[11pt] leading-[1.15]">{{ requisitosDataFiltrados.titulo }}</div>
                <div class="space-y-0.5">
                    <div
                        v-for="(item, rIdx) in requisitosDataFiltrados.requisitos"
                        :key="rIdx"
                        class="flex items-start gap-1.5 pl-11 text-[11pt] leading-[1.15]"
                    >
                        <span class="font-bold shrink-0">{{ getRomano(rIdx) }}.</span>
                        <span>{{ item }}</span>
                    </div>
                </div>
            </template>
            <template v-else>
                <!-- Las 6 categorías canónicas oficiales en Century Gothic 11pt -->
                <div class="space-y-1 text-[11pt] leading-[1.15]">
                    <!-- a) Personas naturales -->
                    <div>
                        <div class="font-bold pl-7 mb-0.5">a) Para personas naturales:</div>
                        <div class="flex items-start gap-1.5 pl-11">
                            <span class="font-bold shrink-0">i.</span>
                            <span>Cédula de identidad vigente en formato digital.</span>
                        </div>
                    </div>

                    <!-- b) Personas naturales o jurídicas dedicadas al comercio -->
                    <div>
                        <div class="font-bold pl-7 mb-0.5">b) Para personas naturales o jurídicas dedicadas al comercio:</div>
                        <div class="space-y-0.5">
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">i.</span><span>Copia del Registro de Comercio emitido por el Servicio Plurinacional de Registro de Comercio (SEPREC) vigente.</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">ii.</span><span>Certificación Electrónica del Número de Identificación Tributaria (NIT).</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iii.</span><span>Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iv.</span><span>Copia de cédula de identidad del representante legal y/o apoderado en formato digital.</span></div>
                        </div>
                    </div>

                    <!-- c) Representaciones diplomáticas -->
                    <div>
                        <div class="font-bold pl-7 mb-0.5">c) Para representaciones diplomáticas:</div>
                        <div class="space-y-0.5">
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">i.</span><span>Copia Credenciales emitidas por el Ministerio de Relaciones Exteriores del Estado Plurinacional de Bolivia.</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">ii.</span><span>Certificación Electrónica del Número de Identificación Tributaria (NIT), (cuando corresponda).</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iii.</span><span>Copia de documento de identidad del representante diplomático.</span></div>
                        </div>
                    </div>

                    <!-- d) Fundaciones y/o asociaciones -->
                    <div>
                        <div class="font-bold pl-7 mb-0.5">d) Para fundaciones y/o asociaciones:</div>
                        <div class="space-y-0.5">
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">i.</span><span>Copia de Resolución de otorgación de personería jurídica.</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">ii.</span><span>Certificación Electrónica del Número de Identificación Tributaria (NIT).</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iii.</span><span>Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iv.</span><span>Copia de cédula de identidad del representante legal y/o apoderado en formato digital.</span></div>
                        </div>
                    </div>

                    <!-- e) Sociedades civiles -->
                    <div>
                        <div class="font-bold pl-7 mb-0.5">e) Para sociedades civiles:</div>
                        <div class="space-y-0.5">
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">i.</span><span>Testimonio de constitución.</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">ii.</span><span>Certificación Electrónica del Número de Identificación Tributaria (NIT).</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iii.</span><span>Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iv.</span><span>Copia de cédula de identidad del representante legal y/o apoderado en formato digital.</span></div>
                        </div>
                    </div>

                    <!-- f) Otros solicitantes -->
                    <div>
                        <div class="font-bold pl-7 mb-0.5">f) Para otros solicitantes:</div>
                        <div class="space-y-0.5">
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">i.</span><span>Documento que acredite capacidad jurídica para contraer obligaciones de acuerdo a su naturaleza jurídica.</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">ii.</span><span>Certificación Electrónica del Número de Identificación Tributaria (NIT).</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iii.</span><span>Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.</span></div>
                            <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iv.</span><span>Copia de cédula de identidad del representante legal y/o apoderado en formato digital.</span></div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- CATEGORÍAS INDIVIDUALES MODULARES (Permiten corte fluido de página) -->
        <div v-else-if="bloque.tipo === 'req_cat_a'" class="mb-1 text-justify">
            <div class="font-bold pl-7 mb-0.5 text-[11pt] leading-[1.15]">a) Para personas naturales:</div>
            <div class="flex items-start gap-1.5 pl-11 text-[11pt] leading-[1.15]">
                <span class="font-bold shrink-0">i.</span>
                <span>Cédula de identidad vigente en formato digital.</span>
            </div>
        </div>

        <div v-else-if="bloque.tipo === 'req_cat_b'" class="mb-1 text-justify">
            <div class="font-bold pl-7 mb-0.5 text-[11pt] leading-[1.15]">b) Para personas naturales o jurídicas dedicadas al comercio:</div>
            <div class="space-y-0.5 text-[11pt] leading-[1.15]">
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">i.</span><span>Copia del Registro de Comercio emitido por el Servicio Plurinacional de Registro de Comercio (SEPREC) vigente.</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">ii.</span><span>Certificación Electrónica del Número de Identificación Tributaria (NIT).</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iii.</span><span>Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iv.</span><span>Copia de cédula de identidad del representante legal y/o apoderado en formato digital.</span></div>
            </div>
        </div>

        <div v-else-if="bloque.tipo === 'req_cat_c'" class="mb-1 text-justify">
            <div class="font-bold pl-7 mb-0.5 text-[11pt] leading-[1.15]">c) Para representaciones diplomáticas:</div>
            <div class="space-y-0.5 text-[11pt] leading-[1.15]">
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">i.</span><span>Copia Credenciales emitidas por el Ministerio de Relaciones Exteriores del Estado Plurinacional de Bolivia.</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">ii.</span><span>Certificación Electrónica del Número de Identificación Tributaria (NIT), (cuando corresponda).</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iii.</span><span>Copia de documento de identidad del representante diplomático.</span></div>
            </div>
        </div>

        <div v-else-if="bloque.tipo === 'req_cat_d'" class="mb-1 text-justify">
            <div class="font-bold pl-7 mb-0.5 text-[11pt] leading-[1.15]">d) Para fundaciones y/o asociaciones:</div>
            <div class="space-y-0.5 text-[11pt] leading-[1.15]">
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">i.</span><span>Copia de Resolución de otorgación de personería jurídica.</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">ii.</span><span>Certificación Electrónica del Número de Identificación Tributaria (NIT).</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iii.</span><span>Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iv.</span><span>Copia de cédula de identidad del representante legal y/o apoderado en formato digital.</span></div>
            </div>
        </div>

        <div v-else-if="bloque.tipo === 'req_cat_e'" class="mb-1 text-justify">
            <div class="font-bold pl-7 mb-0.5 text-[11pt] leading-[1.15]">e) Para sociedades civiles:</div>
            <div class="space-y-0.5 text-[11pt] leading-[1.15]">
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">i.</span><span>Testimonio de constitución.</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">ii.</span><span>Certificación Electrónica del Número de Identificación Tributaria (NIT).</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iii.</span><span>Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iv.</span><span>Copia de cédula de identidad del representante legal y/o apoderado en formato digital.</span></div>
            </div>
        </div>

        <div v-else-if="bloque.tipo === 'req_cat_f'" class="mb-1 text-justify">
            <div class="font-bold pl-7 mb-0.5 text-[11pt] leading-[1.15]">f) Para otros solicitantes:</div>
            <div class="space-y-0.5 text-[11pt] leading-[1.15]">
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">i.</span><span>Documento que acredite capacidad jurídica para contraer obligaciones de acuerdo a su naturaleza jurídica.</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">ii.</span><span>Certificación Electrónica del Número de Identificación Tributaria (NIT).</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iii.</span><span>Copia del Testimonio de Poder del representante legal y/o apoderado con facultades expresas para suscribir contratos y/o contraer obligaciones a nombre del mandante.</span></div>
                <div class="flex items-start gap-1.5 pl-11"><span class="font-bold shrink-0">iv.</span><span>Copia de cédula de identidad del representante legal y/o apoderado en formato digital.</span></div>
            </div>
        </div>

        <!-- 11. INCISO C: FACTURACIÓN (C. con punto para seguir el lineamiento oficial) -->
        <div v-else-if="bloque.tipo === 'inciso_facturacion'" class="text-justify pl-4 mt-2 mb-2 text-[11pt] leading-[1.15]">
            <b>C. Datos para la facturación:</b> {{ datos.facturacion_texto || 'Indicar el nombre del contribuyente o razón social y el Número de Identificación Tributaria (NIT) para la emisión de la correspondiente factura.' }}
        </div>

        <!-- 12. PÁRRAFO SALDO INTRO -->
        <p v-else-if="bloque.tipo === 'saldo_intro'" class="text-justify mb-2.5 text-[11pt] leading-[1.2]">
            Asimismo, para la realización del evento deberá efectuar, <b>{{ datos.plazo_saldo || 'hasta diez (10) días calendario' }}</b> antes de la fecha programada para el inicio del evento:
        </p>

        <!-- 13. INCISO A: SALDO -->
        <div v-else-if="bloque.tipo === 'inciso_saldo'" class="mb-2.5 text-justify pl-4 text-[11pt] leading-[1.18]">
            <b>A) Servicio de arrendamiento:</b> Depósito bancario original o comprobante de transferencia electrónica del <b>{{ datos.porcentaje_saldo || 80 }}% del monto total cotizado</b> de arrendamiento, por concepto del <b>SALDO</b> restante a la Cuenta Corriente Fiscal del Banco Unión S.A. N° {{ datos.cuenta_anticipo_numero || '10000041434220' }} “{{ datos.cuenta_anticipo_titular || 'MEFP-UCPP-RECURSOS PROPIOS' }}”, consignando en la glosa el nombre de su evento, a fin de contar con el pago del 100% del costo total del servicio.
        </div>

        <!-- 14. INCISO B: GARANTÍA -->
        <div v-else-if="bloque.tipo === 'inciso_garantia'" class="mb-2.5 text-justify pl-4 text-[11pt] leading-[1.18]">
            <b>B) Garantía:</b> Depósito bancario original o comprobante de transferencia electrónica correspondiente al <b>{{ datos.porcentaje_garantia || 20 }}% del monto total cotizado</b> de arrendamiento, por concepto de <b>GARANTÍA</b>, a la Cuenta Corriente Fiscal del Banco Unión S.A. N° {{ datos.cuenta_garantia_numero || '10000041433686' }} “{{ datos.cuenta_garantia_titular || 'MEFP-UCPP-FONDO ROTATIVO' }}”, consignando en la glosa el nombre de su evento. Este pago no forma parte del anticipo señalado precedentemente.
        </div>

        <!-- 15. NORMATIVA Y REGLAMENTO OPERATIVO -->
        <div v-else-if="bloque.tipo === 'parrafo_normativa'" class="text-justify mb-3 text-[11pt] leading-[1.2]">
            <p
                v-for="(linea, lIdx) in dividirLineas(datos.normativa_reglamento)"
                :key="lIdx"
                class="text-justify m-0 break-words"
            >{{ linea || '\u00A0' }}</p>
        </div>

        <!-- 16. CANALES OFICIALES -->
        <div v-else-if="bloque.tipo === 'canales_contacto'" class="mb-3 text-justify text-[11pt] leading-[1.2]">
            <p class="mb-1">
                Para la coordinación de los aspectos operativos y administrativos relacionados con el desarrollo del evento, se encuentran habilitados los siguientes canales oficiales:
            </p>
            <div class="pl-4">
                <div><b>Teléfono:</b> <span :class="claseVariable">{{ datos.telefono || '77240445' }}</span>.</div>
                <div><b>Correo electrónico:</b> <span class="underline text-blue-800">{{ datos.correo_electronico || 'heidy.burgoa@economiayfinanzas.gob.bo' }}</span></div>
            </div>
        </div>

        <!-- 17. DESPEDIDA Y ANTEFIRMA -->
        <div v-else-if="bloque.tipo === 'despedida_cierre'" class="text-justify mb-8 text-[11pt] leading-[1.2]">
            <div class="mb-3">
                <p
                    v-for="(linea, lIdx) in dividirLineas(datos.despedida || 'Sin otro particular, reitero a usted las seguridades de mi consideración y estima.')"
                    :key="lIdx"
                    class="text-justify m-0 break-words"
                >{{ linea || '\u00A0' }}</p>
            </div>
            <p class="font-semibold m-0">Atentamente,</p>
        </div>

        <!-- 18. BLOQUE OFICIAL DE FIRMA Y CÓDIGO QR (H.R. en rojo a la izquierda y QR a la derecha) -->
        <div v-else-if="bloque.tipo === 'bloque_firma_qr'" class="pt-4 flex items-end justify-between w-full">
            <!-- Izquierda: H.R. y Moscas en Rojo Oficial (#c00000) -->
            <div class="text-[8pt] leading-tight select-text">
                <div :class="[datos?.resaltar_variables ? 'text-[#c00000]' : 'text-black', 'font-bold']">H.R. {{ datos.hoja_ruta || '2026 -43866 -R' }}</div>
                <div :class="[datos?.resaltar_variables ? 'text-[#c00000]' : 'text-black', 'uppercase font-bold']">{{ datos.moscas || 'RMRR/JLJC/HABB' }}</div>
                <div class="text-black">Adj: Cotización</div>
                <div class="text-black">cc.: Arch</div>
            </div>

            <!-- Derecha: Código QR Oficial Institucional -->
            <div class="w-[2.4cm] h-[2.4cm] bg-white border border-surface-200 rounded p-0.5 flex items-center justify-center shadow-2xs">
                <img
                    src="/image/plantilla/qr-oficial.png"
                    alt="QR Institucional"
                    class="w-full h-full object-contain"
                />
            </div>
        </div>

        <!-- 19. SECCIONES DE INFORME TÉCNICO -->
        <div v-else-if="bloque.tipo === 'sec_antecedentes'" class="mb-3 text-[11pt] leading-[1.2]">
            <div class="font-bold uppercase mb-1">I. ANTECEDENTES</div>
            <div class="ml-4 text-justify text-[11pt] leading-[1.15]">
                <p v-for="(linea, lIdx) in dividirLineas(datos.seccion_antecedentes)" :key="lIdx" class="text-justify m-0 break-words">{{ linea || '\u00A0' }}</p>
            </div>
        </div>
        <div v-else-if="bloque.tipo === 'sec_analisis'" class="mb-3 text-[11pt] leading-[1.2]">
            <div class="font-bold uppercase mb-1">II. ANÁLISIS TÉCNICO</div>
            <div class="ml-4 text-justify text-[11pt] leading-[1.15]">
                <p v-for="(linea, lIdx) in dividirLineas(datos.seccion_analisis)" :key="lIdx" class="text-justify m-0 break-words">{{ linea || '\u00A0' }}</p>
            </div>
        </div>
        <div v-else-if="bloque.tipo === 'sec_conclusiones'" class="mb-3 text-[11pt] leading-[1.2]">
            <div class="font-bold uppercase mb-1">III. CONCLUSIONES</div>
            <div class="ml-4 text-justify text-[11pt] leading-[1.15]">
                <p v-for="(linea, lIdx) in dividirLineas(datos.seccion_conclusiones)" :key="lIdx" class="text-justify m-0 break-words">{{ linea || '\u00A0' }}</p>
            </div>
        </div>
        <div v-else-if="bloque.tipo === 'sec_recomendaciones'" class="mb-3 text-[11pt] leading-[1.2]">
            <div class="font-bold uppercase mb-1">IV. RECOMENDACIONES</div>
            <div class="ml-4 text-justify text-[11pt] leading-[1.15]">
                <p v-for="(linea, lIdx) in dividirLineas(datos.seccion_recomendaciones)" :key="lIdx" class="text-justify m-0 break-words">{{ linea || '\u00A0' }}</p>
            </div>
        </div>

        <!-- 20. FIRMA TABULAR -->
        <div v-else-if="bloque.tipo === 'firma_tabular'" class="mt-8 text-[11pt]">
            <p class="mb-8 font-semibold">{{ datos.formula_cierre || 'Es cuanto informo para fines consiguientes.' }}</p>
            <div class="text-center max-w-[260px] mx-auto pt-2 border-t border-black">
                <div class="font-bold text-[10pt] uppercase">{{ datos.remitente_nombre || 'REMITENTE OFICIAL' }}</div>
                <div class="text-[9pt] uppercase text-black/80">{{ datos.remitente_cargo || 'RESPONSABLE TÉCNICO' }}</div>
            </div>
        </div>

        <!-- 21. CASO GENÉRICO / CARTA EXTERNA -->
        <div v-else-if="bloque.tipo === 'parrafo_intro'" class="mb-3 text-justify text-[11pt] leading-[1.2]">
            <p v-for="(linea, lIdx) in dividirLineas(datos.parrafo_intro)" :key="lIdx" class="text-justify m-0 break-words">{{ linea || '\u00A0' }}</p>
        </div>

        <div v-else-if="bloque.tipo === 'parrafo_adicional'" class="mb-3 text-justify text-[11pt] leading-[1.2]">
            <div v-if="bloque.data?.titulo" class="font-bold mb-1">{{ bloque.data.titulo }}</div>
            <div><p v-for="(linea, lIdx) in dividirLineas(bloque.data?.texto)" :key="lIdx" class="text-justify m-0 break-words">{{ linea || '\u00A0' }}</p></div>
        </div>

        <div v-else-if="bloque.tipo === 'despedida_generica'" class="mt-4 mb-8 text-[11pt]">
            <div v-if="datos.despedida" class="mb-2"><p v-for="(linea, lIdx) in dividirLineas(datos.despedida)" :key="lIdx" class="text-justify m-0 break-words">{{ linea || '\u00A0' }}</p></div>
            <p class="font-semibold m-0">{{ datos.formula_cierre || 'Atentamente,' }}</p>
        </div>

        <div v-else-if="bloque.tipo === 'firma_generica'" class="text-center max-w-[260px] mx-auto pt-2 border-t border-black">
            <div class="font-bold text-[10pt] uppercase">{{ datos.cargo_firma || datos.remitente_nombre || 'FIRMA AUTORIZADA' }}</div>
            <div class="text-[8.5pt] uppercase text-black/80">{{ datos.institucion_firma || 'Unidad de Coordinación de Programas y Proyectos - UCPP' }}</div>
            <div class="text-[8pt] text-black/70">{{ datos.ministerio_firma || 'Ministerio de Economía y Finanzas Públicas' }}</div>
        </div>

        <!-- 22. ACTA DE REUNIÓN OPERATIVA (DOBLE LOGO Y TABLAS DINÁMICAS) -->
        <div v-else-if="bloque.tipo === 'acta_titulo'" style="text-align: center; margin-bottom: 10px; line-height: 1.2;">
            <div style="font-weight: bold; font-size: 10.5pt; text-decoration: underline; text-transform: uppercase;">
                {{ datos.titulo_superior || 'UNIDAD CAMPO FERIAL CHUQUIAGO MARKA' }}
            </div>
            <div style="font-weight: bold; font-size: 10.5pt; text-decoration: underline; text-transform: uppercase;">
                {{ datos.subtitulo_documento || 'ACTA DE REUNIÓN OPERATIVA' }}
            </div>
        </div>

        <div v-else-if="bloque.tipo === 'acta_cabecera_datos'" style="font-size: 9.5pt; line-height: 1.15;">
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td rowspan="2" style="border: 1px solid #000000; background-color: #bfbfbf; font-weight: bold; padding: 4px 6px; vertical-align: middle; width: 10%;">Fecha:</td>
                        <td style="border: 1px solid #000000; font-weight: bold; text-align: center; padding: 2px 4px; width: 9%;">Día</td>
                        <td style="border: 1px solid #000000; font-weight: bold; text-align: center; padding: 2px 4px; width: 9%;">Mes</td>
                        <td style="border: 1px solid #000000; font-weight: bold; text-align: center; padding: 2px 4px; width: 10%;">Año</td>
                        <td rowspan="2" style="border: 1px solid #000000; background-color: #bfbfbf; font-weight: bold; padding: 4px 6px; vertical-align: middle; width: 9%;">Hora:</td>
                        <td style="border: 1px solid #000000; font-weight: bold; text-align: center; padding: 2px 4px; width: 12%;">Desde</td>
                        <td style="border: 1px solid #000000; font-weight: bold; text-align: center; padding: 2px 4px; width: 12%;">Hasta</td>
                        <td rowspan="2" style="border: 1px solid #000000; background-color: #bfbfbf; font-weight: bold; padding: 4px 6px; vertical-align: middle; width: 10%;">Lugar:</td>
                        <td rowspan="2" style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; vertical-align: middle; width: 19%;">{{ datos.lugar || 'CFCM' }}</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #000000; text-align: center; padding: 3px 4px;">{{ datos.fecha_dia || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 3px 4px;">{{ datos.fecha_mes || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 3px 4px;">{{ datos.fecha_anio || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 3px 4px;">{{ datos.hora_inicio || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 3px 4px;">{{ datos.hora_fin || '\u00A0' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec1_header'" style="font-size: 9.5pt; line-height: 1.15;">
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td style="background-color: #bfbfbf; font-weight: bold; padding: 4px 8px; text-transform: uppercase;">
                            I.&nbsp;&nbsp;INFORMACIÓN GENERAL:
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec1_fila'" style="font-size: 9.5pt; line-height: 1.15;">
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td style="border-right: 1px solid #000000; text-align: center; padding: 5px 6px; width: 6%;">{{ bloque.data?.num }}</td>
                        <td style="border-right: 1px solid #000000; padding: 5px 8px; width: 36%;">{{ bloque.data?.label }}</td>
                        <td style="padding: 5px 8px; width: 58%; color: #000000; word-wrap: break-word;">{{ bloque.data?.valor }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec2_header'" style="font-size: 9.5pt; line-height: 1.15;">
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <thead>
                    <tr>
                        <th colspan="2" style="background-color: #bfbfbf; font-weight: bold; text-align: left; padding: 4px 8px; text-transform: uppercase; border-bottom: 1px solid #000000;">
                            II. TEMAS CONSIDERADOS / ORDEN DEL DÍA / AGENDA:
                        </th>
                    </tr>
                    <tr>
                        <th style="border-right: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 6%;">N°</th>
                        <th style="text-align: center; font-weight: bold; padding: 4px 8px; width: 94%;">DETALLE</th>
                    </tr>
                </thead>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec2_fila'" style="font-size: 9pt; line-height: 1.15;">
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td style="border-right: 1px solid #000000; text-align: center; padding: 4px 6px; width: 6%; vertical-align: top;">{{ bloque.data?.numero }}</td>
                        <td style="padding: 4px 8px; width: 94%; vertical-align: top; text-align: justify; word-wrap: break-word;">
                            <template v-for="(linea, lIdx) in dividirLineas(bloque.data?.detalle_texto)" :key="lIdx">
                                <br v-if="lIdx > 0" />{{ linea }}
                            </template>
                            <div v-if="bloque.data?.detalle_adicional" style="margin-top: 2px; font-weight: bold; color: #000000;">
                                <template v-for="(lineaAd, aIdx) in dividirLineas(bloque.data?.detalle_adicional)" :key="aIdx">
                                    <br v-if="aIdx > 0" />{{ lineaAd }}
                                </template>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec3_header'" style="font-size: 9.5pt; line-height: 1.15;">
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <thead>
                    <tr>
                        <th colspan="4" style="background-color: #bfbfbf; font-weight: bold; text-align: left; padding: 4px 8px; text-transform: uppercase; border-bottom: 1px solid #000000;">
                            III. CUMPLIMIENTO DE CONDICIONES
                        </th>
                    </tr>
                    <tr>
                        <th style="border-right: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 8px; width: 46%;">ACTIVIDAD</th>
                        <th style="border-right: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 18%;">FECHA</th>
                        <th style="border-right: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 18%;">HORARIO DE INICIO</th>
                        <th style="text-align: center; font-weight: bold; padding: 4px 6px; width: 18%;">HORARIO DE CONCLUSIÓN</th>
                    </tr>
                </thead>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec3_fila'" style="font-size: 8.5pt; line-height: 1.15;">
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td style="border-right: 1px solid #000000; padding: 6px 8px; width: 46%; vertical-align: middle;">{{ bloque.data?.actividad_nombre }}</td>
                        <td style="border-right: 1px solid #000000; text-align: center; padding: 6px; width: 18%; vertical-align: middle;">{{ bloque.data?.fecha || '' }}</td>
                        <td style="border-right: 1px solid #000000; text-align: center; padding: 6px; width: 18%; vertical-align: middle;">{{ bloque.data?.hora_inicio || '' }}</td>
                        <td style="text-align: center; padding: 6px; width: 18%; vertical-align: middle;">{{ bloque.data?.hora_conclusion || '' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_nota_horarios'" style="font-size: 8pt; font-weight: 500; margin-top: 3px; margin-bottom: 8px;">
            {{ datos.nota_horarios || '(*) HORARIOS APROXIMADOS' }}
        </div>

        <div v-else-if="bloque.tipo === 'acta_acuerdos_box'" style="margin-bottom: 12px; font-size: 9pt; line-height: 1.2;">
            <div style="border: 1px solid #000000; padding: 10px; min-height: 110px;">
                <div v-if="datos.acuerdos_observaciones" style="text-align: justify; word-wrap: break-word;">
                    <p v-for="(linea, lIdx) in dividirLineas(datos.acuerdos_observaciones)" :key="lIdx" style="margin: 0;">
                        {{ linea || '\u00A0' }}
                    </p>
                </div>
                <div v-else style="color: #666666; font-style: italic; font-size: 8.5pt;">
                    Acuerdos, observaciones y compromisos operativos de la reunión...
                </div>
            </div>
        </div>

        <div v-else-if="bloque.tipo === 'acta_firmas_organizador'" style="margin-bottom: 12px; font-size: 8.5pt; line-height: 1.15;">
            <div style="font-weight: bold; margin-bottom: 4px;">Organizador:</div>
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #000000; table-layout: fixed;">
                <thead>
                    <tr>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 32%;">NOMBRE</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 28%;">CARGO-ENTIDAD</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 16%;">TELÉFONO</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 24%;">FIRMA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, fIdx) in (datos.asistentes_organizador_render || [])" :key="fIdx">
                        <td style="border: 1px solid #000000; padding: 8px 6px; height: 28px;">{{ fila.nombre || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; padding: 8px 6px;">{{ fila.cargo_entidad || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 8px 6px;">{{ fila.telefono || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; padding: 8px 6px;">&nbsp;</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_firmas_cfcm'" style="margin-bottom: 8px; font-size: 8.5pt; line-height: 1.15;">
            <div style="font-weight: bold; margin-bottom: 4px;">Personal Campo Ferial Chuquiago Marka:</div>
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #000000; table-layout: fixed;">
                <thead>
                    <tr>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 32%;">NOMBRE</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 28%;">CARGO-ENTIDAD</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 16%;">TELÉFONO</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 4px 6px; width: 24%;">FIRMA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, fIdx) in (datos.asistentes_cfcm_render || [])" :key="fIdx">
                        <td style="border: 1px solid #000000; padding: 8px 6px; height: 28px;">{{ fila.nombre || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; padding: 8px 6px;">{{ fila.cargo_entidad || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 8px 6px;">{{ fila.telefono || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; padding: 8px 6px;">&nbsp;</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    bloque: {
        type: Object,
        required: true
    },
    datos: {
        type: Object,
        default: () => ({})
    },
    fechaFormateada: {
        type: String,
        default: ''
    },
    anioActual: {
        type: Number,
        default: () => new Date().getFullYear()
    }
});

const claseVariable = computed(() => (props.datos?.resaltar_variables ? 'text-[#990033]' : ''));

const viaPersonasLista = computed(() => {
    if (Array.isArray(props.datos?.via_personas) && props.datos.via_personas.length > 0) {
        return props.datos.via_personas.filter(p => p && (p.nombre || p.cargo));
    }
    return [];
});

const depositosLista = computed(() => {
    if (Array.isArray(props.datos?.depositos_detalle) && props.datos.depositos_detalle.length > 0) {
        return props.datos.depositos_detalle;
    }
    return [
        {
            numero: 1,
            banco_cuenta: '10000041434220 – MEFP-UCPP-RECURSOS PROPIOS',
            concepto: 'PAGO POR 100% DE ARRENDAMIENTO DE ESPACIO',
            fecha: '21/09/2026',
            comprobante: '79612588',
            monto: '7.500,00'
        },
        {
            numero: 2,
            banco_cuenta: '10000041434220 – MEFP-UCPP-RECURSOS PROPIOS',
            concepto: 'PAGO POR GARANTÍA',
            fecha: '21/09/2026',
            comprobante: '779612857',
            monto: '1.500,00'
        }
    ];
});

const facturasLista = computed(() => {
    if (Array.isArray(props.datos?.facturas_detalle) && props.datos.facturas_detalle.length > 0) {
        return props.datos.facturas_detalle;
    }
    return [
        {
            nombre: 'WATCH TOWER BIBLE AND TRACT SOCIETY OF PENNSYLVANIA',
            nit: '1015147021',
            monto: '7.500,00',
            concepto: 'PAGO POR 100% DEL ARRENDAMIENTO DE ESPACIO'
        }
    ];
});

function dividirLineas(texto) {
    if (texto === null || texto === undefined) return [];
    return String(texto).replace(/\r\n/g, '\n').split('\n');
}

function getRomano(index) {
    const romanos = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];
    return romanos[index] || (index + 1);
}

const opcionesResultadoVerif = computed(() => {
    if (Array.isArray(props.datos?.opciones_resultado) && props.datos.opciones_resultado.length > 0) {
        return props.datos.opciones_resultado;
    }
    return [
        { codigo: 'HABILITADO', texto: 'HABILITADO PARA CONTINUAR CON EL PROCESO DE COTIZACIÓN / ARRENDAMIENTO' },
        { codigo: 'INHABILITADO', texto: 'INHABILITADO PARA CONTINUAR CON EL PROCESO' },
        { codigo: 'OBSERVADO', texto: 'OBSERVADO – REQUIERE ACLARACIÓN, SUBSANACIÓN O VERIFICACIÓN COMPLEMENTARIA' }
    ];
});

const requisitosDataFiltrados = computed(() => {
    if (props.datos.requisitos_filtrados && typeof props.datos.requisitos_filtrados === 'object') {
        const rf = props.datos.requisitos_filtrados;
        if (rf.requisitos && Array.isArray(rf.requisitos)) {
            return rf;
        }
    }
    const map = props.datos.requisitos_legales_por_naturaleza;
    if (map && props.datos.naturaleza_simulada && map[props.datos.naturaleza_simulada]) {
        const item = map[props.datos.naturaleza_simulada];
        if (item.requisitos && Array.isArray(item.requisitos)) {
            return item;
        }
    }
    return null;
});
</script>
