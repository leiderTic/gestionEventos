<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha de Reserva - {{ $datos['codigo_reserva'] ?? 'S/N' }}</title>
    <style>
        @page {
            margin: 18mm 14mm 22mm 14mm;
            size: A4 portrait;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            border-bottom: 2px solid #0b192c;
            padding-bottom: 8px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo {
            max-width: 160px;
            max-height: 48px;
        }
        .header-center {
            text-align: center;
        }
        .header-center h1 {
            font-size: 11pt;
            color: #0b192c;
            margin: 0;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-center h2 {
            font-size: 7.5pt;
            color: #64748b;
            margin: 2px 0 0 0;
            font-weight: 600;
            text-transform: uppercase;
        }
        .header-right {
            text-align: right;
            font-size: 7pt;
            color: #475569;
        }
        .code-badge {
            display: inline-block;
            background-color: #0b192c;
            color: #ffffff;
            font-size: 9pt;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 4px;
            letter-spacing: 0.5px;
        }
        .banner {
            background-color: #f1f5f9;
            border-left: 4px solid #134b70;
            padding: 8px 12px;
            margin-bottom: 14px;
            border-radius: 3px;
        }
        .banner-title {
            font-size: 11pt;
            font-weight: 800;
            color: #0b192c;
            text-transform: uppercase;
        }
        .banner-sub {
            font-size: 8pt;
            color: #475569;
            margin-top: 2px;
        }
        .section-header {
            font-size: 8.5pt;
            font-weight: 800;
            color: #0b192c;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 3px;
            margin: 12px 0 6px 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .info-table td {
            padding: 4px 6px;
            vertical-align: top;
            font-size: 8pt;
        }
        .label {
            font-weight: 700;
            color: #475569;
            width: 22%;
            text-transform: uppercase;
            font-size: 7.5pt;
        }
        .value {
            color: #0f172a;
            font-weight: 600;
            width: 28%;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            margin-bottom: 12px;
        }
        .data-table th {
            background-color: #0b192c;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            padding: 5px 6px;
            text-align: left;
        }
        .data-table td {
            padding: 5px 6px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 8pt;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-right {
            text-align: right;
        }
        .badge-success {
            color: #15803d;
            background-color: #dcfce7;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: 700;
            font-size: 7pt;
            display: inline-block;
        }
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 36px;
        }
        .signatures-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 20px;
        }
        .sign-line {
            border-top: 1px solid #334155;
            width: 80%;
            margin: 0 auto 5px auto;
        }
        .sign-name {
            font-weight: 700;
            font-size: 8pt;
            color: #0b192c;
        }
        .sign-cargo {
            font-size: 7pt;
            color: #64748b;
            text-transform: uppercase;
        }
        .footer-fixed {
            position: fixed;
            bottom: -15mm;
            left: 0;
            right: 0;
            height: 12mm;
        }
        .brand-stripes {
            height: 3px;
            width: 100%;
            display: table;
            margin-top: 3px;
        }
        .stripe {
            display: table-cell;
            height: 3px;
            width: 33.333%;
        }
        .stripe-red { background-color: #dc2626; }
        .stripe-yellow { background-color: #f59e0b; }
        .stripe-green { background-color: #10b981; }
        .footer-text {
            font-size: 7pt;
            color: #64748b;
            display: table;
            width: 100%;
        }
        .footer-left { display: table-cell; text-align: left; }
        .footer-center { display: table-cell; text-align: center; }
        .footer-right { display: table-cell; text-align: right; }
    </style>
</head>
<body>
    <!-- Encabezado Oficial -->
    <table class="header-table">
        <tr>
            <td style="width: 25%;">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" class="logo" alt="Logo CFCHM">
                @else
                    <b style="font-size: 11pt; color: #0b192c;">CFCHM</b>
                @endif
            </td>
            <td class="header-center" style="width: 50%;">
                <h1>Campo Ferial Chuquiago Marka</h1>
                <h2>Unidad de Coordinación de Programas y Proyectos - UCPP</h2>
                <div style="font-size: 7.5pt; color: #134b70; font-weight: 700; margin-top: 3px;">
                    FICHA TÉCNICA Y ADMINISTRATIVA DE RESERVA
                </div>
            </td>
            <td class="header-right" style="width: 25%;">
                <div class="code-badge">{{ $datos['codigo_reserva'] ?? 'RES-S/N' }}</div>
                <div style="margin-top: 4px;">Cotización: <b>{{ $datos['codigo_cotizacion'] ?? '-' }}</b></div>
                <div>Emisión: {{ $datos['fecha_emision'] ?? date('d/m/Y') }}</div>
            </td>
        </tr>
    </table>

    <!-- Banner Principal del Evento -->
    <div class="banner">
        <div class="banner-title">{{ $datos['nombre_evento'] ?? 'EVENTO' }}</div>
        <div class="banner-sub">
            <b>Categoría / Tipo:</b> {{ $datos['tipo_evento'] ?? 'General' }} &nbsp;•&nbsp; 
            <b>Fechas Programadas:</b> {{ $datos['fechas_evento'] ?? '-' }}
        </div>
    </div>

    <!-- Información del Arrendatario / Cliente -->
    <div class="section-header">1. Información del Solicitante / Arrendatario</div>
    <table class="info-table">
        <tr>
            <td class="label">Entidad / Cliente:</td>
            <td class="value" style="width: 40%;">{{ $datos['cliente_nombre'] ?? '-' }}</td>
            <td class="label">NIT / CI:</td>
            <td class="value" style="width: 20%;">{{ $datos['nit'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Contacto Oficial:</td>
            <td class="value">{{ $datos['contacto_nombre'] ?? '-' }}</td>
            <td class="label">Teléfono:</td>
            <td class="value">{{ $datos['telefono'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Ejecutivo Asignado:</td>
            <td class="value" colspan="3">{{ $datos['ejecutivo_comercial'] ?? 'Patricia Castillo Santander' }}</td>
        </tr>
    </table>

    <!-- Espacios y Ambientes Reservados -->
    <div class="section-header">2. Instalaciones y Espacios Concedidos</div>
    <div style="padding: 6px 10px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; margin-bottom: 10px; font-size: 8.5pt;">
        <b>Espacios comprometidos:</b> {{ $datos['espacios'] ?? 'Según cotización' }}<br>
        <span style="font-size: 7.5pt; color: #64748b;">(Incluye jornada oficial con margen reglamentario de montaje y desmontaje asignado)</span>
    </div>

    @if(!empty($datos['descripcion']))
    <div style="margin-bottom: 10px; padding: 6px 10px; background-color: #f8fafc; border-left: 3px solid #134b70; border-radius: 4px; font-size: 7.5pt; color: #334155;">
        <b style="color: #0b192c;">Observaciones y Requerimientos de la Reserva:</b>
        <div style="margin-top: 2px; white-space: pre-line;">{{ $datos['descripcion'] }}</div>
    </div>
    @endif

    <!-- Estado Financiero y Cumplimiento del 20% Obligatorio -->
    <div class="section-header">3. Liquidación Económica y Habilitación de Reserva</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 35%;">Concepto</th>
                <th style="width: 20%;" class="text-right">Porcentaje</th>
                <th style="width: 25%;" class="text-right">Monto (Bs)</th>
                <th style="width: 20%;" class="text-right">Estado</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><b>Anticipo de Reserva (Habilitación)</b><br><small style="color: #64748b;">{{ $datos['anticipo_comprobante'] ?? 'Comprobante verificado' }}</small></td>
                <td class="text-right">{{ $datos['anticipo_porcentaje'] ?? 20 }}%</td>
                <td class="text-right"><b>Bs {{ number_format($datos['anticipo_monto'] ?? 0, 2, ',', '.') }}</b></td>
                <td class="text-right"><span class="badge-success">{{ strtoupper($datos['anticipo_estado'] ?? 'VERIFICADO') }}</span></td>
            </tr>
            <tr>
                <td><b>Saldo Restante de Arrendamiento</b><br><small style="color: #64748b;">Previo al ingreso al campo ferial</small></td>
                <td class="text-right">{{ $datos['saldo_porcentaje'] ?? 80 }}%</td>
                <td class="text-right">Bs {{ number_format($datos['saldo_monto'] ?? 0, 2, ',', '.') }}</td>
                <td class="text-right" style="color: #64748b;">{{ strtoupper($datos['saldo_estado'] ?? 'PENDIENTE') }}</td>
            </tr>
            <tr>
                <td><b>Depósito en Garantía (Custodia)</b><br><small style="color: #64748b;">Reembolsable post-evento</small></td>
                <td class="text-right">20%</td>
                <td class="text-right">Bs {{ number_format($datos['garantia_monto'] ?? 0, 2, ',', '.') }}</td>
                <td class="text-right" style="color: #64748b;">REGLAMENTARIO</td>
            </tr>
            <tr style="background-color: #f1f5f9; font-weight: 800;">
                <td colspan="2">TOTAL COTIZADO ARRENDAMIENTO</td>
                <td class="text-right" style="color: #0b192c; font-size: 9pt;">Bs {{ number_format($datos['total_cotizacion'] ?? 0, 2, ',', '.') }}</td>
                <td class="text-right" style="color: #15803d;">AUTORIZADO</td>
            </tr>
        </tbody>
    </table>

    <!-- Bloque de Firmas y Validación Institucional -->
    <table class="signatures-table">
        <tr>
            <td>
                <div style="height: 40px;"></div>
                <div class="sign-line"></div>
                <div class="sign-name">{{ $datos['ejecutivo_comercial'] ?? 'Patricia Castillo Santander' }}</div>
                <div class="sign-cargo">Ejecutivo Comercial - UCFCM</div>
            </td>
            <td>
                <div style="height: 40px;"></div>
                <div class="sign-line"></div>
                <div class="sign-name">{{ $datos['jefe_ucfchm'] ?? 'Sergio N. Rivera Céspedes' }}</div>
                <div class="sign-cargo">Jefe de Unidad - UCFCM / UCPP</div>
            </td>
        </tr>
    </table>

    <!-- Pie de página fijo -->
    <div class="footer-fixed">
        <div class="footer-text">
            <span class="footer-left">Campo Ferial Chuquiago Marka - Gestión {{ date('Y') }}</span>
            <span class="footer-center">Ficha Oficial de Reserva • Documento Administrativo Interno</span>
            <span class="footer-right">{{ $datos['codigo_reserva'] ?? 'RES' }}</span>
        </div>
        <div class="brand-stripes">
            <div class="stripe stripe-red"></div>
            <div class="stripe stripe-yellow"></div>
            <div class="stripe stripe-green"></div>
        </div>
    </div>
</body>
</html>
