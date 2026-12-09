<template>
    <div class="bloque-contenido-item flow-root text-justify text-[#1a1a1a]" :style="cierraArriba ? 'border-top: 1px solid #000000;' : undefined">
        <!-- 1. CITE Y FECHA (Alineado a la izquierda según plantilla oficial) -->
        <div v-if="bloque.tipo === 'cite'" class="text-left mb-3.5 text-[11pt] leading-[1.2]">
            <div>La Paz, <span :class="claseVariable">{{ fechaFormateada }}</span></div>
            <div class="font-bold">{{ datos.prefijo_cite }} <span :class="claseVariable">{{ datos.cite }}</span>/{{ datos.anio || anioActual }}</div>
        </div>

        <!-- INFORME DE INICIO (se entrega en Word: sus bloques solo usan estilos que Word entiende) -->
        <BloqueInformeInicio
            v-else-if="bloque.tipo.startsWith('inf_')"
            :bloque="bloque"
            :primero-de-hoja="primeroDeHoja"
            :datos="datos"
            :datos-texto="datosTexto"
            :fecha-formateada="fechaFormateada"
            :clase-variable="claseVariable"
        />

        <!-- Salto de página: el canvas abre otra hoja; en el Word es este párrafo (no se dibuja en la hoja) -->
        <p v-else-if="bloque.tipo === 'salto_pagina_manual'" style="page-break-after: always; margin-top: 0; margin-bottom: 0"></p>

        <!-- MONTAJE Y DESMONTAJE: Logística, Nota a Seguridad y Registro de Vehículos (también en Word) -->
        <BloqueMontajeDesmontaje
            v-else-if="bloque.tipo.startsWith('mon_')"
            :bloque="bloque"
            :primero-de-hoja="primeroDeHoja"
            :datos="datos"
            :datos-texto="datosTexto"
            :clase-variable="claseVariable"
        />

        
        <!-- BLOQUES NOTA INTERNA: REMISIÓN DE DEPÓSITO Y EMISIÓN DE FACTURA -->
        <div v-else-if="bloque.tipo === 'factura_encabezado_ni'" class="text-center mb-1.5 text-[10.5pt] leading-[1.15]">
            <div class="font-bold uppercase">{{ datos.titulo_superior }}</div>
            <div class="font-bold uppercase">{{ datos.subtitulo_documento }}</div>
            <div class="font-bold">
                {{ datos.prefijo_cite }}
                <span :class="claseVariable">{{ datos.cite }}</span>/{{ datos.anio || anioActual }}
            </div>
            <div style="border-bottom: 1.5px solid #000000; margin-top: 4pt; margin-bottom: 5pt;"></div>
        </div>

        <div v-else-if="bloque.tipo === 'factura_tabla_cabecera'" class="mb-2 text-[10pt] leading-[1.15]">
            <table class="w-full border-collapse">
                <tbody>
                    <tr>
                        <td class="w-[14%] font-bold align-top py-0.5">A:</td>
                        <td class="py-0.5">
                            <div>{{ datos.destinatario_nombre }}</div>
                            <div class="font-bold uppercase">{{ datos.destinatario_cargo_institucion }}</div>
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
                            <template v-else-if="datos.via_nombre">
                                <div>{{ datos.via_nombre }}</div>
                                <div class="font-bold uppercase">{{ datos.via_cargo }}</div>
                            </template>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-[14%] font-bold align-top py-0.5">DE:</td>
                        <td class="py-0.5">
                            <div :class="claseVariable">{{ datos.remitente_nombre }}</div>
                            <div class="font-bold uppercase">{{ datos.remitente_cargo }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-[14%] font-bold align-top py-0.5">REF.:</td>
                        <td class="py-0.5 font-bold uppercase">
                            <div>{{ datos.referencia_titulo }}</div>
                            <div>EVENTO: <span :class="claseVariable">{{ datos.evento_nombre }}</span></div>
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
            {{ datos.parrafo_intro }}
            a realizarse en el <span :class="claseVariable">{{ datos.espacios_texto }}</span>
            en fecha(s) <span :class="claseVariable">{{ datos.fechas_evento_texto }}</span>
            <span :class="claseVariable">(monto cotizado: Bs{{ datos.monto_cotizado_texto }})</span>,
            conforme el siguiente detalle:
        </p>

        <table v-else-if="bloque.tipo === 'factura_tabla_depositos'" class="tabla-nota-interna-oficial">
            <thead>
                <tr>
                    <th style="width: 6%;">N°</th>
                    <th style="width: 28%;">{{ datos.columna_banco }}</th>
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
            {{ datos.parrafo_factura }}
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
                Al efecto, remitir la factura al <span :class="claseVariable">{{ datos.contacto_entrega_nombre }}</span>
                (<span :class="claseVariable">Celular {{ datos.contacto_entrega_telefono }}</span>)
            </p>
            <p class="mb-3 text-justify">
                {{ datos.formula_cierre }}
            </p>
            <div class="text-[8pt] leading-[1.2] text-black">
                <div>H. R.: <span :class="claseVariable">{{ datos.hoja_ruta }}</span></div>
                <div class="uppercase"><span :class="claseVariable">{{ datos.moscas }}</span></div>
                <div>{{ datos.adjuntos }}</div>
                <div>{{ datos.copia }}</div>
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
        >{{ bloque.data?.texto }}</p>

        
        <!-- ======================================================================= -->
        <!-- BLOQUES OFICIALES: FORMULARIO DE VERIFICACIÓN DE HABILITACIÓN (TABLAS) -->
        <!-- ======================================================================= -->
        <div v-else-if="bloque.tipo === 'verif_encabezado'">
            <div class="verif-titulo-principal">
                <div>{{ datos.subtitulo_institucional }}</div>
                <div
                    v-for="(linea, lIdx) in dividirLineas(datos.titulo_formulario)"
                    :key="lIdx"
                    class="break-words"
                >{{ linea || '\u00A0' }}</div>
            </div>
            <div class="verif-finalidad">
                <p
                    v-for="(linea, lIdx) in dividirLineas(datos.finalidad)"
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
                v-for="(linea, lIdx) in dividirLineas(datos.nota_legal)"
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
                            <div :class="['font-bold', claseVariable]">{{ datos.destinatario_nombre }}</div>
                            <div :class="claseVariable">{{ datos.destinatario_cargo_institucion }}</div>
                        </td>
                    </tr>
                    <tr v-if="datos.via_nombre">
                        <td class="w-[12%] font-bold align-top py-0.5">VÍA:</td>
                        <td class="py-0.5">
                            <div class="font-bold">{{ datos.via_nombre }}</div>
                            <div>{{ datos.via_cargo }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-[12%] font-bold align-top py-0.5">DE:</td>
                        <td class="py-0.5">
                            <div class="font-bold">{{ datos.remitente_nombre }}</div>
                            <div>{{ datos.remitente_cargo }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-[12%] font-bold align-top py-0.5">REF.:</td>
                        <td :class="['py-0.5 font-bold uppercase', claseVariable]">{{ datos.referencia }}</td>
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
            <div :class="claseVariable">{{ datos.destinatario_nombre }}</div>
            <div :class="['font-bold uppercase', claseVariable]">{{ datos.destinatario_cargo_institucion }}</div>
            <div><u>Presente</u>. -</div>

            <div v-if="datos.referencia" class="text-right my-3 font-bold leading-[1.18]">
                REF.: <DocumentoTextoPlantilla :texto="datos.referencia" :datos="datosTexto" :clase-variable="claseVariable" />
            </div>

            <p v-if="datos.saludo" class="mb-2 mt-2">{{ datos.saludo }}</p>
        </div>

        <!-- 6. PÁRRAFO DE DISPONIBILIDAD -->
        <p v-else-if="bloque.tipo === 'parrafo_disponibilidad'" class="text-justify mb-3 text-[11pt] leading-[1.2]">
            <DocumentoTextoPlantilla :texto="datos.parrafo_disponibilidad" :datos="datosTexto" :clase-variable="claseVariable" />
        </p>

        <!-- 7. PÁRRAFO INTRO FORMALIZACIÓN -->
        <p v-else-if="bloque.tipo === 'formalizacion_intro'" class="text-justify mb-2.5 text-[11pt] leading-[1.2]">
            <DocumentoTextoPlantilla :texto="datos.parrafo_formalizacion" :datos="datosTexto" :clase-variable="claseVariable" />
        </p>

        <!-- PÁRRAFO DE TEXTO DE PLANTILLA (clave en bloque.data.clave) -->
        <p v-else-if="bloque.tipo === 'parrafo_texto'" class="text-justify text-[11pt] leading-[1.2]" :class="bloque.data.clase || 'mb-2.5'">
            <DocumentoTextoPlantilla :texto="datos[bloque.data.clave]" :datos="datosTexto" :clase-variable="claseVariable" />
        </p>

        <!-- VIÑETA DE TEXTO DE PLANTILLA (pago y garantía en la nota de Servicios Adicionales).
             Sangría colgante con estilo en línea: DomPDF no tiene flex y así navegador y PDF coinciden. -->
        <p v-else-if="bloque.tipo === 'vineta_texto'" class="text-justify mb-2.5 text-[11pt] leading-[1.18]" style="padding-left: 26pt; text-indent: -14pt">
            <span style="display: inline-block; width: 14pt; text-indent: 0">•</span><DocumentoTextoPlantilla :texto="datos[bloque.data.clave]" :datos="datosTexto" :clase-variable="claseVariable" />
        </p>

        <!-- 8. INCISO A: ANTICIPO (Con sangría izquierda institucional) -->
        <div v-else-if="bloque.tipo === 'inciso_anticipo'" class="mb-2.5 text-justify pl-4 text-[11pt] leading-[1.18]">
            <DocumentoTextoPlantilla :texto="datos.inciso_anticipo" :datos="datosTexto" :clase-variable="claseVariable" />
        </div>

        <!-- 9. INCISO B: DOCUMENTACIÓN LEGAL (INTRO) -->
        <div v-else-if="bloque.tipo === 'legal_intro'" class="mb-1 text-justify pl-4 text-[11pt] leading-[1.18]">
            <DocumentoTextoPlantilla :texto="datos.inciso_documentacion" :datos="datosTexto" :clase-variable="claseVariable" />
        </div>

        <!-- 10. REQUISITOS LEGALES GRANULARES (Permite distribución fluida entre páginas sin espacios en blanco) -->
        <div v-else-if="bloque.tipo === 'req_filtro_titulo'" class="font-bold pl-7 mt-1 mb-0.5 text-[11pt] leading-[1.15]">
            {{ bloque.data }}
        </div>
        <div v-else-if="bloque.tipo === 'req_filtro_item'" class="flex items-start gap-1.5 pl-11 mb-0.5 text-[11pt] leading-[1.15]">
            <span class="font-bold shrink-0">{{ getRomano(bloque.data.index) }}.</span>
            <span class="break-words"><template v-for="(linea, lIdx) in dividirLineas(bloque.data.texto)" :key="lIdx"><br v-if="lIdx > 0" />{{ linea }}</template></span>
        </div>

        <!-- 11. INCISO C: FACTURACIÓN (C. con punto para seguir el lineamiento oficial) -->
        <div v-else-if="bloque.tipo === 'inciso_facturacion'" class="text-justify pl-4 mt-2 mb-2 text-[11pt] leading-[1.15]">
            <DocumentoTextoPlantilla :texto="datos.inciso_facturacion" :datos="datosTexto" :clase-variable="claseVariable" />
        </div>

        <!-- 12. PÁRRAFO SALDO INTRO -->
        <p v-else-if="bloque.tipo === 'saldo_intro'" class="text-justify mb-2.5 text-[11pt] leading-[1.2]">
            <DocumentoTextoPlantilla :texto="datos.parrafo_saldo" :datos="datosTexto" :clase-variable="claseVariable" />
        </p>

        <!-- 13. INCISO A: SALDO -->
        <div v-else-if="bloque.tipo === 'inciso_saldo'" class="mb-2.5 text-justify pl-4 text-[11pt] leading-[1.18]">
            <DocumentoTextoPlantilla :texto="datos.inciso_saldo" :datos="datosTexto" :clase-variable="claseVariable" />
        </div>

        <!-- 14. INCISO B: GARANTÍA -->
        <div v-else-if="bloque.tipo === 'inciso_garantia'" class="mb-2.5 text-justify pl-4 text-[11pt] leading-[1.18]">
            <DocumentoTextoPlantilla :texto="datos.inciso_garantia" :datos="datosTexto" :clase-variable="claseVariable" />
        </div>

        <!-- 16. CANALES OFICIALES -->
        <div v-else-if="bloque.tipo === 'canales_contacto'" class="mb-3 text-justify text-[11pt] leading-[1.2]">
            <p class="mb-1">
                <DocumentoTextoPlantilla :texto="datos.canales_intro" :datos="datosTexto" :clase-variable="claseVariable" />
            </p>
            <div class="pl-4">
                <div v-if="datos.telefono"><b>Teléfono:</b> <span :class="claseVariable">{{ datos.telefono }}</span>.</div>
                <div><b>Correo electrónico:</b> <span class="underline text-blue-800">{{ datos.correo_electronico }}</span></div>
            </div>
        </div>

        <!-- 18. BLOQUE OFICIAL DE FIRMA Y CÓDIGO QR (H.R. en rojo a la izquierda y QR a la derecha) -->
        <div v-else-if="bloque.tipo === 'bloque_firma_qr'" class="pt-4 flex items-end justify-between w-full">
            <!-- Izquierda: H.R. y Moscas en Rojo Oficial (#c00000) -->
            <div class="text-[8pt] leading-tight select-text">
                <div :class="[datos?.resaltar_variables ? 'text-[#c00000]' : 'text-black', 'font-bold']">H.R. {{ datos.hoja_ruta }}</div>
                <div :class="[datos?.resaltar_variables ? 'text-[#c00000]' : 'text-black', 'uppercase font-bold']">{{ datos.moscas }}</div>
                <div v-for="(linea, lIdx) in dividirLineas(datos.pie_adjuntos)" :key="lIdx" class="text-black">{{ linea }}</div>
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

        <!-- 20. FIRMA TABULAR -->
        <div v-else-if="bloque.tipo === 'firma_tabular'" class="mt-8 text-[11pt]">
            <p class="mb-8 font-semibold">{{ datos.formula_cierre }}</p>
            <div class="text-center max-w-[260px] mx-auto pt-2 border-t border-black">
                <div class="font-bold text-[10pt] uppercase">{{ datos.remitente_nombre }}</div>
                <div class="text-[9pt] uppercase text-black/80">{{ datos.remitente_cargo }}</div>
            </div>
        </div>

        <div v-else-if="bloque.tipo === 'firma_generica'" class="text-center max-w-[260px] mx-auto pt-2 border-t border-black">
            <div class="font-bold text-[10pt] uppercase">{{ datos.cargo_firma || datos.remitente_nombre }}</div>
            <div v-if="datos.institucion_firma" class="text-[8.5pt] uppercase text-black/80">{{ datos.institucion_firma }}</div>
            <div v-if="datos.ministerio_firma" class="text-[8pt] text-black/70">{{ datos.ministerio_firma }}</div>
        </div>

        <!-- 22. ACTA DE REUNIÓN OPERATIVA (DOBLE LOGO Y TABLAS DINÁMICAS) -->
        <div v-else-if="bloque.tipo === 'acta_titulo'" class="acta-bloque" style="text-align: center; margin-bottom: 6px; line-height: 1.1;">
            <div style="font-weight: bold; font-size: 10pt; text-decoration: underline; text-transform: uppercase;">
                {{ datos.titulo_superior }}
            </div>
            <div style="font-weight: bold; font-size: 10pt; text-decoration: underline; text-transform: uppercase;">
                {{ datos.subtitulo_documento }}
            </div>
        </div>

        <div v-else-if="bloque.tipo === 'acta_cabecera_datos'" class="acta-bloque" style="font-size: 10pt; line-height: 1.1;">
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td rowspan="2" style="border: 1px solid #000000; background-color: #bfbfbf; font-weight: bold; padding: 1px 5px; vertical-align: middle; width: 10%;">Fecha:</td>
                        <td style="border: 1px solid #000000; font-weight: bold; text-align: center; padding: 1px 5px; width: 9%;">Día</td>
                        <td style="border: 1px solid #000000; font-weight: bold; text-align: center; padding: 1px 5px; width: 9%;">Mes</td>
                        <td style="border: 1px solid #000000; font-weight: bold; text-align: center; padding: 1px 5px; width: 10%;">Año</td>
                        <td rowspan="2" style="border: 1px solid #000000; background-color: #bfbfbf; font-weight: bold; padding: 1px 5px; vertical-align: middle; width: 9%;">Hora:</td>
                        <td style="border: 1px solid #000000; font-weight: bold; text-align: center; padding: 1px 5px; width: 12%;">Desde</td>
                        <td style="border: 1px solid #000000; font-weight: bold; text-align: center; padding: 1px 5px; width: 12%;">Hasta</td>
                        <td rowspan="2" style="border: 1px solid #000000; background-color: #bfbfbf; font-weight: bold; padding: 1px 5px; vertical-align: middle; width: 10%;">Lugar:</td>
                        <td rowspan="2" style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; vertical-align: middle; width: 19%;">{{ datos.lugar }}</td>
                    </tr>
                    <tr>
                        <td style="border: 1px solid #000000; text-align: center; padding: 1px 5px;">{{ datos.fecha_dia || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 1px 5px;">{{ datos.fecha_mes || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 1px 5px;">{{ datos.fecha_anio || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 1px 5px;">{{ datos.hora_inicio || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 1px 5px;">{{ datos.hora_fin || '\u00A0' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec1_header'" class="acta-bloque" style="font-size: 10pt; line-height: 1.1;">
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td style="background-color: #bfbfbf; font-weight: bold; padding: 1px 5px; text-transform: uppercase;">
                            {{ datos.titulo_info_general }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec1_fila'" class="acta-bloque" style="font-size: 10pt; line-height: 1.1;">
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td style="border-right: 1px solid #000000; text-align: center; padding: 1px 5px; width: 6%;">{{ bloque.data?.num }}</td>
                        <td style="border-right: 1px solid #000000; padding: 1px 5px; width: 26%;">{{ bloque.data?.label }}</td>
                        <td style="padding: 1px 5px; width: 68%; color: #000000; word-wrap: break-word;">{{ bloque.data?.valor }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec2_header'" class="acta-bloque" style="font-size: 10pt; line-height: 1.1;">
            <!-- Título aparte: con table-layout fixed la primera fila define el ancho de las columnas -->
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td style="background-color: #bfbfbf; font-weight: bold; padding: 1px 5px; text-transform: uppercase;">
                            {{ datos.titulo_agenda }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <thead>
                    <tr>
                        <th style="border-right: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 6%;">N°</th>
                        <th style="text-align: center; font-weight: bold; padding: 1px 5px; width: 94%;">DETALLE</th>
                    </tr>
                </thead>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec2_fila'" class="acta-bloque" style="font-size: 10pt; line-height: 1.1;">
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td style="border-right: 1px solid #000000; text-align: center; padding: 1px 5px; width: 6%; vertical-align: middle;">{{ bloque.data?.numero }}</td>
                        <td style="padding: 1px 5px; width: 94%; vertical-align: top; text-align: justify; word-wrap: break-word;">
                            <DocumentoTextoPlantilla :texto="bloque.data?.detalle_texto" :datos="datosTexto" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec3_header'" class="acta-bloque" style="font-size: 10pt; line-height: 1.1;">
            <!-- Título aparte: con table-layout fixed la primera fila define el ancho de las columnas -->
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td style="background-color: #bfbfbf; font-weight: bold; padding: 1px 5px; text-transform: uppercase;">
                            {{ datos.titulo_condiciones }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <thead>
                    <tr>
                        <th style="border-right: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 51%;">ACTIVIDAD</th>
                        <th style="border-right: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 15%;">FECHA</th>
                        <th style="border-right: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 17%;">HORARIO DE INICIO</th>
                        <th style="text-align: center; font-weight: bold; padding: 1px 5px; width: 17%;">HORARIO DE CONCLUSIÓN</th>
                    </tr>
                </thead>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_sec3_fila'" class="acta-bloque" style="font-size: 10pt; line-height: 1.1;">
            <table style="width: 100%; border-collapse: collapse; border-left: 1px solid #000000; border-right: 1px solid #000000; border-bottom: 1px solid #000000; table-layout: fixed;">
                <tbody>
                    <tr>
                        <td style="border-right: 1px solid #000000; padding: 1px 5px; width: 51%; vertical-align: middle;">{{ bloque.data?.actividad_nombre }}</td>
                        <td style="border-right: 1px solid #000000; text-align: center; padding: 1px 5px; width: 15%; vertical-align: middle;">{{ bloque.data?.fecha || '' }}</td>
                        <td style="border-right: 1px solid #000000; text-align: center; padding: 1px 5px; width: 17%; vertical-align: middle;">{{ bloque.data?.hora_inicio || '' }}</td>
                        <td style="text-align: center; padding: 1px 5px; width: 17%; vertical-align: middle;">{{ bloque.data?.hora_conclusion || '' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_nota_horarios'" class="acta-bloque" style="font-size: 7pt; margin-top: 3px; margin-bottom: 8px;">
            {{ datos.nota_horarios }}
        </div>

        <div v-else-if="bloque.tipo === 'acta_acuerdos_box'" class="acta-bloque" style="margin-bottom: 12px; font-size: 10pt; line-height: 1.1;">
            <div style="border: 1px solid #000000; padding: 4px 6px; min-height: 3.2cm;">
                <div v-if="datos.acuerdos_observaciones" style="text-align: justify; word-wrap: break-word;">
                    <p v-for="(linea, lIdx) in dividirLineas(datos.acuerdos_observaciones)" :key="lIdx" style="margin: 0;">
                        {{ linea || '\u00A0' }}
                    </p>
                </div>
                <div v-else-if="datos.resaltar_variables" style="color: #666666; font-style: italic; font-size: 10pt;">
                    Acuerdos, observaciones y compromisos operativos de la reunión...
                </div>
            </div>
        </div>

        <div v-else-if="bloque.tipo === 'acta_firmas_organizador'" class="acta-bloque" style="margin-bottom: 12px; font-size: 10pt; line-height: 1.1;">
            <div style="font-weight: bold; margin-bottom: 4px;">{{ datos.titulo_firmas_organizador }}</div>
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #000000; table-layout: fixed;">
                <thead>
                    <tr>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 27%;">NOMBRE</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 23%;">CARGO-ENTIDAD</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 18%;">TELÉFONO</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 32%;">FIRMA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, fIdx) in filasFirma(datos.asistentes_organizador)" :key="fIdx">
                        <td style="border: 1px solid #000000; padding: 1px 5px; height: 1.3cm; vertical-align: middle;">{{ fila.nombre || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; padding: 1px 5px; vertical-align: middle;">{{ fila.cargo_entidad || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 1px 5px; vertical-align: middle;">{{ fila.telefono || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; padding: 1px 5px;">&nbsp;</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-else-if="bloque.tipo === 'acta_firmas_cfcm'" class="acta-bloque" style="margin-bottom: 8px; font-size: 10pt; line-height: 1.1;">
            <div style="font-weight: bold; margin-bottom: 4px;">{{ datos.titulo_firmas_cfcm }}</div>
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #000000; table-layout: fixed;">
                <thead>
                    <tr>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 27%;">NOMBRE</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 23%;">CARGO-ENTIDAD</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 18%;">TELÉFONO</th>
                        <th style="border: 1px solid #000000; text-align: center; font-weight: bold; padding: 1px 5px; width: 32%;">FIRMA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, fIdx) in filasFirma(datos.asistentes_cfcm)" :key="fIdx">
                        <td style="border: 1px solid #000000; padding: 1px 5px; height: 1.3cm; vertical-align: middle;">{{ fila.nombre || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; padding: 1px 5px; vertical-align: middle;">{{ fila.cargo_entidad || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; text-align: center; padding: 1px 5px; vertical-align: middle;">{{ fila.telefono || '\u00A0' }}</td>
                        <td style="border: 1px solid #000000; padding: 1px 5px;">&nbsp;</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import DocumentoTextoPlantilla from './DocumentoTextoPlantilla.vue';
import BloqueInformeInicio from './BloqueInformeInicio.vue';
import BloqueMontajeDesmontaje from './BloqueMontajeDesmontaje.vue';
import { datosDerivadosNota } from '@/utils/textoPlantilla';

const props = defineProps({
    bloque: {
        type: Object,
        required: true
    },
    // Primer bloque de su hoja: las filas de tabla del acta cierran su borde superior al pasar a otra hoja
    primeroDeHoja: {
        type: Boolean,
        default: false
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

// Bloques del acta cuya tabla solo dibuja bordes izquierdo, derecho e inferior (el superior lo pone la fila anterior)
const BLOQUES_ACTA_SIN_BORDE_SUPERIOR = new Set(['acta_sec1_header', 'acta_sec1_fila', 'acta_sec2_header', 'acta_sec2_fila', 'acta_sec3_header', 'acta_sec3_fila']);
const cierraArriba = computed(() => props.primeroDeHoja && BLOQUES_ACTA_SIN_BORDE_SUPERIOR.has(props.bloque.tipo));

const claseVariable = computed(() => (props.datos?.resaltar_variables ? 'text-[#990033]' : ''));

// Datos que pueden citar los textos de la plantilla ({clave}): los del documento más los derivados
const datosTexto = computed(() => ({ ...props.datos, ...datosDerivadosNota(props.datos) }));

// Acta: una fila de firma por asistente (cada tabla por su cuenta), y al menos una para firmar a mano
const filasFirma = (asistentes) => {
    const filas = Array.isArray(asistentes) ? asistentes.filter(Boolean) : [];
    return filas.length ? filas : [{ nombre: '', cargo_entidad: '', telefono: '' }];
};

const viaPersonasLista = computed(() => {
    if (Array.isArray(props.datos?.via_personas) && props.datos.via_personas.length > 0) {
        return props.datos.via_personas.filter(p => p && (p.nombre || p.cargo));
    }
    return [];
});

// Solo depósitos reales del expediente (sin datos de ejemplo que puedan imprimirse en un documento oficial)
const depositosLista = computed(() => (Array.isArray(props.datos?.depositos_detalle) ? props.datos.depositos_detalle : []));

const facturasLista = computed(() => (Array.isArray(props.datos?.facturas_detalle) ? props.datos.facturas_detalle : []));

function dividirLineas(texto) {
    if (texto === null || texto === undefined) return [];
    return String(texto).replace(/\r\n/g, '\n').split('\n');
}

function getRomano(index) {
    const romanos = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];
    return romanos[index] || (index + 1);
}

// Opciones del catálogo `resultados_habilitacion`, provistas por quien arma los datos del documento
const opcionesResultadoVerif = computed(() => props.datos?.opciones_resultado || []);

</script>
