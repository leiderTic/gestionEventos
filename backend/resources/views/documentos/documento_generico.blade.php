@extends('documentos.plantilla_base')

@section('titulo', $titulo ?? 'Documento Institucional - UCPP')

@section('estilos_adicionales')
<style>
    body {
        line-height: 1.15;
    }
    p {
        margin-top: 0;
        margin-bottom: 5px;
    }
    .seccion-inciso {
        margin-left: 16px;
        margin-bottom: 4px;
        text-align: justify;
        font-size: 10pt;
    }
    .parrafo-doc {
        margin-bottom: 6px;
        text-align: justify;
        white-space: pre-line;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
</style>
@endsection

@section('contenido')
@php
    $tipoEstructura = $tipo_estructura ?? 'en_blanco';
    $esTabular = in_array($tipoEstructura, ['nota_interna', 'informe_tecnico', 'memorandum']);
@endphp

{{-- ENCABEZADO: FECHA Y CITE --}}
<div style="text-align: right; margin-bottom: 6px;">
    <span>La Paz, {{ $fecha_formateada ?? date('d/m/Y') }}</span><br>
    <span class="bold">{{ $prefijo_cite ?? 'MEFP/UCPP/ UCFCM/NE N°' }} {{ $cite ?? '001' }}/{{ $anio ?? date('Y') }}</span>
</div>

@if($tipoEstructura === 'memorandum')
    <div style="text-align: center; margin: 6px 0 10px 0;">
        <span style="font-size: 13pt; font-weight: bold; letter-spacing: 2px;">MEMORÁNDUM</span>
    </div>
@elseif($tipoEstructura === 'informe_tecnico')
    <div style="text-align: center; margin: 6px 0 10px 0;">
        <span style="font-size: 12pt; font-weight: bold; letter-spacing: 1px;">INFORME TÉCNICO</span>
    </div>
@endif

@if($esTabular)
    {{-- ENCABEZADO TABULAR OFICIAL BOLIVIANO (NI, INF, MEM) --}}
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 9.5pt; border-bottom: 1.5px solid #222; padding-bottom: 5px;">
        <tr>
            <td style="width: 12%; font-weight: bold; vertical-align: top; padding: 2px 0;">A:</td>
            <td style="padding: 2px 0;">
                <span class="bold">{{ $destinatario_nombre ?? 'DESTINATARIO INTERNO' }}</span><br>
                <span>{{ $destinatario_cargo_institucion ?? ($destinatario_cargo ?? 'CARGO DEL DESTINATARIO') }}</span>
            </td>
        </tr>
        @if(!empty($via_nombre))
        <tr>
            <td style="width: 12%; font-weight: bold; vertical-align: top; padding: 2px 0;">VÍA:</td>
            <td style="padding: 2px 0;">
                <span class="bold">{{ $via_nombre }}</span><br>
                <span>{{ $via_cargo ?? 'CARGO' }}</span>
            </td>
        </tr>
        @endif
        <tr>
            <td style="width: 12%; font-weight: bold; vertical-align: top; padding: 2px 0;">DE:</td>
            <td style="padding: 2px 0;">
                <span class="bold">{{ $remitente_nombre ?? ($cargo_firma ?? 'REMITENTE') }}</span><br>
                <span>{{ $remitente_cargo ?? ($institucion_firma ?? 'CARGO DEL REMITENTE') }}</span>
            </td>
        </tr>
        <tr>
            <td style="width: 12%; font-weight: bold; vertical-align: top; padding: 2px 0;">REF.:</td>
            <td style="padding: 2px 0; font-weight: bold;" class="uppercase">{{ $referencia ?? ($titulo ?? 'ASUNTO OFICIAL') }}</td>
        </tr>
        <tr>
            <td style="width: 12%; font-weight: bold; vertical-align: top; padding: 2px 0;">FECHA:</td>
            <td style="padding: 2px 0;">La Paz, {{ $fecha_formateada ?? date('d/m/Y') }}</td>
        </tr>
    </table>
@else
    {{-- DESTINATARIO EXTERNO (NE / CARTA) --}}
    <div style="margin-bottom: 6px; line-height: 1.12;">
        Señor(a):<br>
        <span style="color: #000;">{{ $destinatario_nombre ?? 'DESTINATARIO' }}</span><br>
        <span class="bold uppercase" style="color: #000;">{{ $destinatario_cargo_institucion ?? 'INSTITUCIÓN' }}</span><br>
        <span style="text-decoration: underline;">Presente</span>. -
    </div>

    {{-- REFERENCIA --}}
    <div style="text-align: right; margin: 5px 0 7px 0; font-weight: bold; line-height: 1.12;">
        REF.: <span class="uppercase">{{ $referencia ?? ($titulo ?? 'COMUNICACIÓN OFICIAL') }}</span>
    </div>

    {{-- SALUDO --}}
    @if(!empty($saludo))
    <p class="text-justify" style="margin-bottom: 5px;">{{ $saludo }}</p>
    @endif
@endif

{{-- CUERPO DEL DOCUMENTO --}}
<div class="content-body-generico">
    @if($tipoEstructura === 'informe_tecnico')
        @if(!empty($seccion_antecedentes))
        <div style="margin-bottom: 7px;">
            <b>I. ANTECEDENTES</b>
            <p class="parrafo-doc" style="margin-top: 2px;">{{ $seccion_antecedentes }}</p>
        </div>
        @endif
        @if(!empty($seccion_analisis))
        <div style="margin-bottom: 7px;">
            <b>II. ANÁLISIS / DESARROLLO TÉCNICO</b>
            <p class="parrafo-doc" style="margin-top: 2px;">{{ $seccion_analisis }}</p>
        </div>
        @endif
        @if(!empty($seccion_conclusiones))
        <div style="margin-bottom: 7px;">
            <b>III. CONCLUSIONES</b>
            <p class="parrafo-doc" style="margin-top: 2px;">{{ $seccion_conclusiones }}</p>
        </div>
        @endif
        @if(!empty($seccion_recomendaciones))
        <div style="margin-bottom: 7px;">
            <b>IV. RECOMENDACIONES</b>
            <p class="parrafo-doc" style="margin-top: 2px;">{{ $seccion_recomendaciones }}</p>
        </div>
        @endif
    @endif

    @if(!empty($parrafo_intro))
        <p class="parrafo-doc">{{ $parrafo_intro }}</p>
    @endif

    {{-- Párrafos dinámicos configurados en la plantilla --}}
    @if(isset($parrafos_adicionales) && is_array($parrafos_adicionales) && count($parrafos_adicionales) > 0)
        @foreach($parrafos_adicionales as $p)
            <div style="margin-bottom: 6px;">
                @if(!empty($p['titulo']))
                    <b style="display: block; margin-bottom: 2px;">{{ $p['titulo'] }}:</b>
                @endif
                <p class="parrafo-doc" style="margin-bottom: 0;">{{ $p['texto'] ?? '' }}</p>
            </div>
        @endforeach
    @elseif(empty($parrafo_intro) && !empty($cuerpo))
        <p class="parrafo-doc">{{ $cuerpo }}</p>
    @endif

    {{-- Cláusula opcional de cuentas bancarias si fueron especificadas --}}
    @if(!empty($cuenta_anticipo_numero))
    <div class="seccion-inciso" style="margin-top: 6px;">
        <b>Cuenta Bancaria Fiscal:</b> Depósito bancario o transferencia a la Cuenta Corriente Fiscal del {{ $cuenta_anticipo_banco ?? 'Banco Unión S.A.' }} N° {{ $cuenta_anticipo_numero }} “{{ $cuenta_anticipo_titular ?? 'MEFP-UCPP' }}”.
    </div>
    @endif
</div>

{{-- DESPEDIDA --}}
@if(!$esTabular && !empty($despedida))
<p class="text-justify" style="margin-top: 10px; margin-bottom: 8px;">
    {{ $despedida }}
</p>
@endif

<p style="margin-bottom: 0;">{{ $formula_cierre ?? ($esTabular ? 'Es cuanto informo para fines consiguientes.' : 'Atentamente,') }}</p>

{{-- FIRMA INSTITUCIONAL --}}
<div style="margin-top: 65px; margin-bottom: 20px; text-align: center; max-width: 280px; border-top: 1px solid #333; padding-top: 4px; font-size: 8.5pt;">
    <b>{{ $remitente_nombre ?? ($cargo_firma ?? 'FIRMA AUTORIZADA') }}</b><br>
    @if(!empty($remitente_cargo) || !empty($institucion_firma))
    <span>{{ $remitente_cargo ?? $institucion_firma }}</span><br>
    @endif
    @if(!empty($ministerio_firma))
    <span>{{ $ministerio_firma }}</span>
    @endif
</div>

{{-- PIE DE HOJA: HOJA DE RUTA, MOSCAS, QR Y ANEXOS --}}
<div style="margin-top: 20px;">
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 50%; vertical-align: bottom; font-size: 8pt; line-height: 1.15; color: #222;">
                @if(!empty($hoja_ruta))
                <span>H.R. {{ $hoja_ruta }}</span><br>
                @endif
                @if(!empty($moscas))
                <span>{{ $moscas }}</span><br>
                @endif
                <span>cc.: Archivo</span>
            </td>
            <td style="width: 50%; vertical-align: bottom; text-align: right;">
                @if(!empty($qr_base64))
                <img src="data:image/svg+xml;base64,{{ $qr_base64 }}" style="width: 2.2cm; height: 2.2cm;" alt="Código QR" />
                @endif
            </td>
        </tr>
    </table>
</div>
@endsection
