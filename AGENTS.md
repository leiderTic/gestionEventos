# Contexto y Reglas del Proyecto: Gestión de Eventos (CFCHM)

> **Documento de Contexto Compartido para Claude, Agentes de IA y Desarrolladores.**
> Contiene todas las decisiones de arquitectura, comandos frecuentes, integraciones, credenciales de desarrollo y el estado actual del sistema.
>
> ⚠️ **DIRECTORIO RAÍZ DEL PROYECTO ACTIVO:** `/home/r16by/Proyectos/gestionEventos`
> Todo comando, edición de código, control de versiones y ejecución Docker pertenece exclusivamente a este repositorio (`gestionEventos`). La carpeta `/home/r16by/Proyectos/CFCHM_LARAVEL` es solo un respaldo histórico de referencia externa y **NO debe ser editada ni utilizada como directorio de trabajo**.

---

## 1. Visión General y Repositorio
* **Sistema:** Plataforma comercial y operativa para el Centro de Ferias y Convenciones (CFCHM).
* **Estructura:** Monorepo unificado con Docker Compose (`docker-compose.yml` en la raíz).
  * `backend/`: Laravel 11 (PHP 8.3 + Apache).
  * `frontend/`: Vue 3 + Vite + PrimeVue (Plantilla Sakai).
* **Control de Versiones:** Repositorio Git `https://github.com/leiderTic/gestionEventos.git`.
  * Rama de trabajo diario: `leider`. Rama principal: `main`.

---

## 2. Infraestructura y Contenedores Docker

| Servicio | Contenedor | Imagen / Base | Puerto Host | Descripción / Variables |
| :--- | :--- | :--- | :--- | :--- |
| **Base de Datos** | `gestion_postgres_db` | `postgres:latest` | `5432:5432` | **PostgreSQL** (migrado desde MySQL).<br>DB: `db_events`<br>User: `cfchm_user`<br>Pass: `cfchm_password`<br>PGDATA: `/var/lib/postgresql/data/pgdata` |
| **Backend** | `gestion_backend_laravel` | PHP 8.3 + Apache (`backend/Dockerfile`) | `8081:80` | Incluye `pdo_pgsql`, `gd`, `zip`, `bcmath`.<br>Apache Rewrite habilitado.<br>Directorio de trabajo: `/var/www/html`. |
| **Frontend** | `gestion_frontend_vue` | Node 20 / Vite | `5174:5174` | Servidor de desarrollo Vite con Hot Reload (`CHOKIDAR_USEPOLLING=true`). |

* **Zona horaria:** `APP_TIMEZONE=America/La_Paz` en `backend/.env` (UTC−4, sin horario de verano). `config/app.php` y la conexión `pgsql` (`timezone`) la leen, así que "hoy", los plazos y las columnas `timestamp` (sin zona) guardan hora de Bolivia. La API serializa los instantes en UTC (`...Z`) y el navegador los muestra en hora local. Las horas guardadas antes en UTC se convirtieron con la migración `2026_12_06_000017`.

---

## 3. Comandos Habituales de Trabajo (Cheat Sheet)

```bash
# Levantar todos los servicios en segundo plano
docker compose up -d

# Ver estado de los contenedores
docker compose ps

# Ver logs de backend o frontend
docker logs -f gestion_backend_laravel
docker logs -f gestion_frontend_vue

# Ejecutar migraciones y seeders en Laravel
docker exec -it gestion_backend_laravel php artisan migrate:fresh --seed

# Limpiar caché de Laravel
docker exec -it gestion_backend_laravel php artisan optimize:clear

# Reiniciar el frontend tras cambios de configuración
docker restart gestion_frontend_vue
```

---

## 4. Configuración de Red y Conectividad Dinámica (Frontend ↔ Backend)

Para evitar problemas de CORS y permitir que el sistema funcione tanto en desarrollo local como en red local / servidores remotos (ej: `http://10.0.25.66:5174`), **NO se hardcodea la IP ni se depende obligatoriamente de `.env`**:

* **Implementación dinámica en Frontend:**
  * `frontend/src/api/axios.js` y `frontend/src/services/ApiService.js` implementan detección automática del hostname del navegador:
    ```javascript
    const defaultUrl = typeof window !== 'undefined' && window.location 
      ? `http://${window.location.hostname}:8081/api` 
      : 'http://localhost:8081/api';
    baseURL: import.meta.env.VITE_API_URL || defaultUrl;
    ```
  * Si estás en `localhost`, llama a `http://localhost:8081/api`.
  * Si estás accediendo desde otra máquina (ej. `http://10.0.25.66:5174`), automáticamente llama a `http://10.0.25.66:8081/api`.
* **`.gitignore` del Frontend:** Ignora `.env` y `.env.*` para evitar cruces accidentales entre máquinas.

---

## 5. Control de Acceso y Roles (RBAC Spatie)

* **Autenticación:** Laravel Sanctum vía Bearer Token en `POST /api/v1/auth/login`. El payload de login retorna `user`, `roles` y `permissions`.
* **Frontend:** Pinia (`stores/auth.js`), directiva `v-can` (`directives/can.js`) y `meta.permission` en rutas Vue.
* **Usuarios de Prueba (`UserSeeder.php`):**
  * Formato de Clave: Iniciales en mayúsculas + `2026!` (ej: `LT2026!`).
  * `admin` | Rol: `Administrador` | Clave: `Admin2026!`
  * `leider.ticlla` | Rol: `Administrador` | Clave: `LT2026!`
  * `jefe` (Riery Mauricio Rodríguez Reynal, cargo Jefe de la Unidad) | Rol: `Jefe` | Clave: `Jefe2026!`
  * `justo.colquehuanca` (`JC2026!`), `patricia.castillo` (`PC2026!`), `diego.condori` (`DC2026!`) | Rol: `Tecnico Comercial`
  * `valentina.choque` (`VC2026!`), `santiago.vargas` (`SV2026!`) | Rol: `Tecnico UAF`
  * `valeria.flores` (`VF2026!`), `alejandro.gutierrez` (`AG2026!`) | Rol: `Tecnico Legal`
  * `gabriela.rojas` (`GR2026!`) | Roles: `Tecnico Comercial` y `Tecnico UAF`
  * Firmantes sin acceso (inactivos, sin rol): `humberto.nina` (Jefe UAF), `jose.justiniano` (Encargado de Comercialización), `heidy.burgoa` (Profesional en Comercialización, contacto oficial).
* **Reglas de Visibilidad y Propiedad en Cotizaciones (`Cotizacion.php`, `CotizacionController.php`):**
  * **Cartera Comercial Propia (`scopePropias`, ruta `/admin/cotizacion/mias` → `?scope=propias`):** Exclusiva para el rol `Tecnico Comercial` (`cotizaciones.ver_propias` / `cotizaciones.crear`). Filtra estrictamente `user_id = Auth::id()`, mostrando en blanco si el ejecutivo aún no emitió cotizaciones propias.
  * **Bandeja Institucional de Seguimiento (`scopeBandejaInstitucional`, ruta `/admin/cotizacion` → `?scope=bandeja`):** Para roles de supervisión y revisión por área (oculta el botón `+ Nueva Cotización` y reutiliza el componente modular `TablaCotizaciones.vue`):
    * `Administrador`: Acceso total (`cotizaciones.ver_todas`) y administración de usuarios/roles (`/admin/usuarios`) y espacios/tarifas (`/admin/espacios`).
    * `Jefe`: Supervisión institucional en modo solo lectura (sin edición ni registro en bitácora).
    * `Tecnico UAF`: Ve cotizaciones a partir de Verificación Financiera (`cotizaciones.paso >= 2`, permiso `uaf.ver_con_boucher` / `uaf.subir_c21_factura`) para validar/desvalidar bouchers y cargar **C31 y Factura** en PDF.
    * `Tecnico Legal`: Ve cotizaciones desde Revisión legal (`Estado::REVISION_LEGAL` en adelante, permiso `legal.ver_pagadas`; bandeja `/admin/legal` → `?scope=legal`) para revisar el Informe de Inicio y subir el Contrato Administrativo de Arrendamiento (`legal.revisar`).
  * **Reportes (permiso `reportes.ver`: Jefe y Administrador; migración `2026_12_18_000001`):** sección **Reportes** del menú lateral, **una hoja por pregunta** y todo **por técnico comercial** (el jefe evalúa su trabajo): *Cartera por técnico* (`/admin/reportes/cartera`), *Avance de expedientes* (`avance`: curva de % que llegó a cada etapa por técnico y tabla resaltada técnico × etapa actual), *Pago del anticipo* (`anticipo`, con dispersión volumen vs. conversión) y *Cotizado y recaudado* (`recaudacion`). **Cuadre de montos** (en el servicio y en la hoja): cotizado = sin confirmar + confirmado; confirmado = recaudado de confirmadas + por cobrar; aparte, depósitos de arrendamiento pendientes de validar y garantías validadas (no son cobro del precio). Las tablas llevan fila Total con las cifras de las tarjetas (los clientes no son aditivos: una institución puede contar para dos técnicos). Los pagos cuentan en la gestión del **evento**, no en la del depósito. Período = gestión de la **fecha del evento**; filtros de gestión, técnico y tipo de evento compartidos entre hojas (`composables/useReporteComercial.js`). *Llegó a una etapa* = está en ella o más adelante (`alcanzo()`); *pagó el anticipo* = `Cotizacion::condicionOcupacion()`; *cliente atendido* = institución distinta (la persona de contacto cuenta como su institución); *recaudado* = `monto_total_pagado`. Un solo endpoint, `GET reportes/comercial` (`ReporteController` → `App\Services\ReporteComercial`); cada gráfico abre sus expedientes filtrando los `expedientes` de la misma respuesta. Frontend: `views/admin/reportes/`, `components/reportes/` (`ReporteHoja` = marco de cada hoja, `ReporteBarrasTecnico`, `ReporteCurvaAvance`, `ReporteMatrizEtapas`, `ReporteDispersionConversion`, `ReporteCuadre`, `ReporteTablaTecnicos`, `ReporteIndicadores`, `ModalExpedientesReporte`) y `composables/useColoresGrafico.js` (colores de chart.js desde los tokens del tema, un color fijo por técnico, y `PLUGINS_GRAFICO` = `chartjs-plugin-datalabels` para escribir los valores, pasado a cada `<Chart :plugins>`, no global). Librería de gráficos: solo Chart.js (decisión del cliente).
  * **Visibilidad General (`scopeVisiblePara`):** Combina alcances para el `Dashboard` y acceso al detalle de expediente.
  * **Aislamiento antes de enviar al siguiente paso y bloqueo de edición ajena:**
    * Lo que sube un usuario en **Cotización** (documentos emitidos/firmados, documentos legales, base, pagos y respaldos), lo que sube UAF en cada revisión (`C31` y `FACTURA` en `documentos_uaf_cotizacion`) y el contrato que sube Legal en **Revisión legal** **no es visible para otros usuarios** hasta enviar o devolver el expediente (`CotizacionController::show`).
    * **Solo el usuario que creó o cargó un documento** puede editarlo, reemplazarlo o subir su versión firmada.

---

## 6. Flujo del Módulo Comercial (Reglamento Institucional CFCHM)

El reglamento define 14 etapas; el cliente las agrupó en **8 estados de trabajo, el último Montaje y desmontaje** (entrega y devolución de ambientes e informe de cierre son documentos de esa etapa), más el estado final **Concluido**, al que el expediente pasa solo al subir firmado el Informe de Cierre. **El catálogo `estados` contiene: Cotización, Verificación UAF, Acta, En espera, Liquidación, Informe de inicio, Revisión legal, Montaje y desmontaje y Concluido**. Una etapa nueva se agrega al catálogo (seeder + migración) y a `PRESENTACION_ESTADOS`. Están **normalizados en base de datos** (skill `diseno-bd-idioms-cfchm`, Idiom Catálogo):

* **Modelo:** `estados ──< cotizaciones` (`cotizaciones.estado_id`, reemplazó a la antigua columna `paso`) y `areas ──< users` (`users.area_id`). **Estados no se relaciona con áreas**: qué área actúa en cada estado es regla de negocio (código), no dato. `cotizacion_estado_historial` registra entrada/salida de cada estado y quién lo movió. Seeder idempotente: `AreaEstadoSeeder`.
* **Datos vs. reglas:** nombre, descripción y orden viven solo en BD (se muestran desde la API, nunca se escriben en el código). Las reglas referencian un estado por su `codigo` (llave estable, como los permisos Spatie). **Solo existe una constante si una regla la usa; prohibido replicar el catálogo en el código.** Nunca comparar por `id` ni por número de orden fijo.
* **Backend:** constantes `Estado::` solo para los códigos que usa una regla; helpers de `Cotizacion`: `estaEn()`, `alcanzo()`, scopes `enEstado()`, `desdeEstado()`, `antesDeEstado()` y `cambiarEstado($codigo, $user, $observacion)` (única forma de mover el expediente; registra el historial).
* **Frontend:** el catálogo se carga desde `GET /api/estados` en `stores/estados.js` (guard del router). Dashboard y panel "Flujo de Aprobación" se generan desde ese catálogo y el historial. Usar `obtenerEstado()`, `enEstado()`, `alcanzoEstado()`, `filtrarPorEstado()` y `ESTADO` (solo códigos usados por reglas) de `utils/cotizacionProcesos.js`. **Color e ícono no se guardan en BD**: viven solo en `PRESENTACION_ESTADOS` (por `codigo`).

* **Naturaleza jurídica:** `clientes.naturaleza_juridica_id` es la única referencia (no hay columna de texto ni constante en el código). Catálogo `naturalezas_juridicas` (`GET cliente/naturalezas-juridicas` → `{id, codigo, nombre}`) y requisitos solo en `requisitos_legales_naturaleza` (`GET cliente/naturalezas-juridicas/requisitos` → naturalezas con `inciso`, `titulo` y `requisitos`, formato de `NaturalezaJuridica::requisitosNota()`; sin pantalla de administración, se cargan por `NaturalezaJuridicaSeeder`). Sin naturaleza, una persona se trata como `PERSONA_NATURAL`. Frontend: `utils/naturalezaJuridica.js`.
* **Catálogos con reglas como datos:** `resultados_habilitacion` (`texto_dictamen`, `permite_avanzar`, `requiere_justificacion`; FK `verificaciones_habilitacion.resultado_id`, `GET resultados-habilitacion`) y `tipos_documento_uaf` (`nombre`, `nombre_corto`, `obligatorio`; FK `documentos_uaf_cotizacion.tipo_documento_uaf_id`, `GET tipos-documento-uaf`). El código no nombra resultados ni documentos: decide por las columnas del catálogo. Color e ícono por `codigo` solo en el frontend (`presentacionResultadoHabilitacion()`).
* **Firmantes (nada de nombres en código ni plantillas):** catálogo `cargos` + `users.cargo_id` y `users.telefono`. `Cargo::titular(Cargo::JEFE_UNIDAD|ENCARGADO_COMERCIALIZACION|JEFE_UAF|JEFE_SEGURIDAD|DIRECTOR_GENERAL)` devuelve quién ocupa hoy el cargo; el remitente es el usuario autenticado. **Canales oficiales** (teléfono y correo que citan todas las notas e informes): los del usuario con `users.contacto_oficial = true` (uno solo, índice único parcial; se marca en Usuarios y al marcar otro se desmarca el anterior), vía `User::canalesOficiales()`; no se deducen del cargo porque varios usuarios comparten `PROFESIONAL_COMERCIALIZACION`, ni del usuario que emite la nota. Se congelan en el documento al guardarlo; `GET firmantes` los devuelve en `canales_oficiales` para el diseñador. Las moscas se calculan con `User::moscas(...)` (iniciales de la cadena de firmantes). Las autoridades sin acceso son usuarios inactivos sin rol (`UserSeeder`, que las registra con `UserSeeder::registrar()`; así la migración de una etapa puede agregar una, como el Jefe de Seguridad o el Director General Ejecutivo, destinatario del Informe de Cierre). `reservas.jefe_user_id` + `jefe_nombre` congelan la firma al crear la reserva (`Reserva::firmaJefe()`); la Nota de Emisión de Factura congela sus firmantes en `snapshot_datos.firmantes`. API: `GET cargos`, `GET firmantes`. Catálogos con seeder idempotente invocado también desde su migración (`EstadoPagoSeeder`, `ResultadoHabilitacionSeeder`, `TipoDocumentoUafSeeder`, `CargoSeeder`).
* **Asesoría Jurídica:** actúa en Revisión legal (`RevisionLegalController`). Bandeja `scope=legal` y visibilidad desde ese estado; la campana le avisa los expedientes en Revisión legal sin contrato (`NotificacionController`).
* **Regla de nombres:** actividad en curso, máximo 3 palabras, misma forma gramatical (excepciones decididas por el cliente: `Acta` y `Concluido`).
* **Regla de color (Tag `severity`):** `warn` = trámite a cargo de Comercial · `info` = revisión de área de control (UAF / Legal) · `primary` = evento en curso · `success` = concluido.

1. **Cotización (Paso 1 — Área Comercial · `warn`):** Creación de cotización (fechas del evento y, antes de elegir los espacios, las **fases de ocupación**, temporada alta/baja, espacios con tarifas oficiales, servicios adicionales y clientes) junto con los documentos requeridos del Paso 1 (`SOLICITUD`, `VERIFICACION_HABILITACION`, `RESPUESTA_ARRENDAMIENTO`, `RESPUESTA_SERVICIOS_ADICIONALES` si hay servicios, `EMISION_FACTURA`, documentos legales según naturaleza jurídica, respaldo y anticipo). Todos los documentos generados requieren su PDF firmado adjunto antes de enviar a UAF.
   * **Fases de ocupación:** catálogo `fases_ocupacion` (`codigo`, `nombre`, `orden`, `respecto_evento` = `antes`|`despues`, `obligatoria` = se exige al generar el Acta: hoy Montaje y Desmontaje; `FaseOcupacionSeeder`: Premontaje, Montaje, Desmontaje, Postmontaje; `GET fases-ocupacion`) y detalle `cotizacion_fases` (`cotizacion_id`, `fase_ocupacion_id`, `fecha_inicio`, `fecha_fin`, único por cotización y fase). Las reglas viven solo en `FaseOcupacion::validar()` (todas pueden quedar vacías al cotizar, pero no a medias; cada fase empieza cuando termina la anterior o después; las de `antes` terminan a más tardar el día que empieza el evento y las de `despues` empiezan desde el día que termina; errores `fases.N.campo`). Las aplican `POST/PUT cotizaciones` (`Cotizacion::guardarFases()`) y las consultas de disponibilidad (`espacios/disponibilidad`, `servicios/ocupacion`, parámetro opcional `fases`), que el formulario llama antes de elegir espacios y que devuelven el 422 que `CampoFasesOcupacion.vue` pinta en cada fecha (`utils/fasesOcupacion.js`). Las obligatorias se exigen al guardar el Acta (`DocumentoCotizacionController::fasesDesdeActa()`), que además registra en la cotización las fechas de montaje y desmontaje del Acta: si cambian los días bloqueados comprueba que el espacio siga libre (`Cotizacion::choqueDeEspacios()`). Premontaje y Postmontaje pueden quedar vacías hasta Concluido. La ocupación va de la primera fase de antes a la última de después, y el lado del evento sin fases bloquea un día de margen (`Cotizacion::ventanaSolicitada()`, `sqlVentanaOcupacion()`, `consultaEspaciosOcupados()`). Precargan la nota de arrendamiento (`fecha_montaje` = inicio del Montaje, `fecha_desmontaje` = fin del Desmontaje) y las actividades del Acta (`ActaCondicion::FASE_COTIZACION`: entrega de ambientes = inicio del Premontaje o, sin él, del Montaje; montaje y desmontaje de inicio a fin; devolución = fin del Postmontaje o, sin él, del Desmontaje); ambos documentos se pueden corregir.
   * **Edición de la cotización ("Gestionar Cotización"):** solo el técnico a cargo (propietario). Los datos base (evento, nombre, descripción, fechas, espacios, días, servicios) se editan en Cotización y hasta el primer archivo subido o documento generado (`Cotizacion::documentoQueCierraDatos()`: solicitud, verificación o cualquier `cotizacion_documentos`). Desde ahí solo se editan las 4 fases, también en Verificación UAF y Acta, hasta que exista el Acta (`puedeEditarFases()`); Montaje y Desmontaje deben estar registrados antes de generarla (`fasesPendientes()`, que el detalle recibe en `fases_pendientes`: al pulsar Llenar Acta sin ellas, un diálogo lleva a Fechas de Ocupación). La regla está en `PUT cotizaciones/{id}`; el detalle recibe `documento_cierra_datos` y `puede_editar_fases`. Editar conserva el `precio_aplicado` de cada espacio.
   * **Almacenamiento Físico:** `storage/app/public/expedientes/{cotizacion_id}/documentos/` expuesto vía symlink `/storage/expedientes/{id}/documentos/...`.
   * **Endpoints:** En creación `POST /api/cotizaciones` (`multipart/form-data`), y en actualización posterior `POST /api/cotizaciones/{id}/documentos-base`.
2. **Verificación UAF (Paso 2 — Tesorería y Finanzas · `info`):** Reserva/bloqueo del espacio (`ReservaController`), validación/desvalidación de bouchers por UAF (`PagoController`, con confirmación `useConfirmar`) y carga separada en PDF de **C31** y **Factura** (`DocumentoUafController::subirDocumento`).
3. **Acta (Paso 3 — Área Comercial · `warn`, código `REUNION_OPERATIVA`; nombre definido por el cliente en `estados.nombre`, migración `2026_12_06_000022`):** UAF devuelve el expediente a Comercial (`DocumentoUafController::devolverAComercial`, con confirmación `useConfirmar`) una vez validados todos los bouchers y cargados C31 y Factura. Comercial registra el **Acta de Reunión Operativa** (en esta etapa no se registran pagos). No se programan reuniones: fecha, horas, lugar y modalidad se llenan en el acta.
   * **El acta es un documento de la cotización** (`cotizacion_documentos.codigo_tipo = ACTA_REUNION_OPERATIVA`, sin CITE): esa fila lleva fecha, autor, `html_canvas`, PDF firmado y bloqueo; `actas` (1:1 por `cotizacion_documento_id`) guarda horas, lugar y acuerdos, con sus detalles `acta_condiciones` (copia del texto + `codigo` de la plantilla, `fecha_desde`/`fecha_hasta` tipo date: una actividad puede durar varios días) y `acta_asistentes` (`ActaAsistente::ORGANIZADOR|CFCM`, con `cliente_id` o `user_id` de quien firma y copia congelada de nombre, cargo y teléfono). Los temas de la agenda son texto fijo de la plantilla (sin anotaciones por tema ni copia en BD: quedan en el `html_canvas`). Sin modalidad (no se imprime; el catálogo `modalidades` se eliminó).
   * API: `GET cotizaciones/{id}/acta-reunion-operativa/formulario` (plantilla, información general de solo lectura y valores guardados o precargados: fechas de montaje/desmontaje de la nota de arrendamiento por `FECHA_CONDICION_ACTA`, y `firmantes` por grupo, resueltos por `firmantesActa()` también al guardar: `precargado` = contacto del cliente / usuario que registra el acta, primera fila, solo lectura, `acta_asistentes.precargado`; `opciones` = contactos de la institución del expediente / personal activo. El formulario solo envía el `id` de cada persona elegida en el combo con búsqueda y el backend rechaza ids fuera de la lista), `POST cotizaciones/{id}/acta-reunion-operativa` y el firmado por el genérico `documentos/acta-reunion-operativa/subir-firmado`. Cada tipo se edita solo en su estado (`TIPOS_DOCUMENTO[...]['editable_en']`, por defecto Cotización; `bloqueoEdicion()`).
4. **En espera (Paso 4 — Área Comercial · `warn`, código `EN_ESPERA`):** al subir el Acta firmada el expediente pasa solo a esta etapa (`TIPOS_DOCUMENTO['ACTA_REUNION_OPERATIVA']['al_firmar']`, queda en el historial). El propietario registra el saldo del arrendamiento y la garantía, obligatorios al 100 % (`ModalRegistrarDeposito.vue` → `POST cotizaciones/{id}/registrar-pago`, una o varias cuotas; `DELETE cotizaciones/{id}/pagos/{pagoId}` anula un pendiente de la etapa), genera la **segunda Nota de Emisión de Factura** solo con esos depósitos y la sube firmada (con la nota firmada ya no se registran más depósitos). `POST cotizaciones/{id}/enviar-liquidacion` (`PagoController::enviarALiquidacion`) exige precio y garantía cubiertos, la nota firmada y todos los depósitos de la etapa remitidos en ella.
5. **Liquidación (Paso 5 — UAF · `info`, código `LIQUIDACION`):** UAF valida los depósitos de En espera (no los de la reserva), carga su propio C31 y Factura y devuelve el expediente a Comercial (mismo `devolverAComercial`).
6. **Informe de inicio (Paso 6 — Comercial · `warn`, código `INFORME_INICIO`):** destino de la devolución de Liquidación. El propietario llena el **Informe de Inicio** (`ModalInformeInicio.vue` → `GET/POST cotizaciones/{id}/informe-inicio[/formulario]`), que se entrega en **Word** (ver §10, plantillas Word): a la izquierda solo se escriben fecha, CITE, hoja de ruta y moscas, a la derecha la vista previa. Lo que sale del expediente se muestra de solo lectura y no viaja en el formulario (evento, fechas, espacios, arrendatario y su CI/NIT, contacto, solicitud, nota de respuesta, montos con su literal `NumeroLiteral::bolivianos()`, garantía y cuentas de `tipos_pago`, horarios del Acta por `CONDICIONES_INFORME`, depósitos validados de todas las etapas) se recalcula hasta firmar y se congela en `snapshot_datos.datos_sistema`. Se descarga con `GET cotizaciones/{id}/documentos/{documentoId}/docx` y el PDF firmado se sube por el genérico `documentos/informe-inicio/subir-firmado` (bloquea). **Enviar al área legal** (`POST cotizaciones/{id}/enviar-legal`) exige el informe firmado y solo lo usa el propietario.
7. **Revisión legal (Paso 7 — Legal · `info`, código `REVISION_LEGAL`):** Legal revisa el Informe de Inicio firmado y sube el **Contrato Administrativo de Arrendamiento** (N°, fecha y PDF; `ModalContratoArrendamiento.vue` → `POST cotizaciones/{id}/contrato-arrendamiento`, permiso `legal.revisar`). Es un documento de la cotización (`codigo_tipo = CONTRATO_ARRENDAMIENTO`, `cite` = N° de contrato, `pdf_firmado_path`); solo quien lo subió lo reemplaza o lo ve hasta devolver. **Volver a Comercial** (`POST cotizaciones/{id}/legal-devolver-comercial`) exige el contrato y solo lo usa quien lo subió; bloquea el contrato. No hay validación aparte del informe: subir el contrato y devolver el expediente son el visto bueno de Legal.
8. **Montaje y desmontaje (Paso 8, último — Comercial · `warn`, código `MONTAJE_DESMONTAJE`):** destino de la devolución de Legal; el expediente ya no pasa a otra área. El propietario registra en **orden estricto** (`MontajeDesmontajeController::SECUENCIA`; cada documento exige el anterior con su PDF firmado, regla solo en el backend, `controlRegistro()`): **Logística Interna del Evento**, **Nota Interna a Seguridad** y **Formulario de Registro de Vehículos** (Word: formulario a la izquierda, vista previa a la derecha, `ModalDocumentoMontaje.vue`; se suben firmados por el genérico `documentos/{logistica-evento|nota-seguridad|registro-vehiculos}/subir-firmado`, que los bloquea) y después las **Actas de Entrega y de Devolución** de ambientes (solo PDF con fecha, `ModalActaAmbientes.vue` → `POST cotizaciones/{id}/acta-ambientes/{entrega|devolucion}`; un acta se reemplaza mientras no exista el documento siguiente) y al final el **Informe de Cierre** (Word, mismo modal; `GET/POST cotizaciones/{id}/informe-cierre[/formulario]`, firmado por el genérico `documentos/informe-cierre/subir-firmado`, cuyo `al_firmar` pasa el expediente a **Concluido**). `GET cotizaciones/{id}/montaje-desmontaje` devuelve los pasos (`habilitado`, `completo`; un documento sin firmar solo lo ve su autor) y `SeccionMontajeDesmontaje.vue` los dibuja sin repetir la regla. Formularios: `GET/POST cotizaciones/{id}/{logistica-evento|nota-seguridad|registro-vehiculos}[/formulario]`. Lo que se escribe se guarda en tablas propias de cada documento (1:1 o detalle por `cotizacion_documento_id`): `logisticas_evento` (registro y difusión, panelería, parqueo, accesos) + `logistica_elementos` (cantidades del catálogo `elementos_logistica`: basureros, extintores…, `ElementoLogisticaSeeder`), `horarios_seguridad` (filas por grupo de la plantilla, precargadas de las actividades del Acta; el lugar de ingreso se precarga con los accesos de la Logística) `vehiculos_autorizados` (placa, fechas) e `informes_cierre` (novedades, detalle de montaje/desmontaje/actas, daños y multas solo texto, cantidades de visitantes y organizadores, sugerencias; los textos llegan precargados de los `defecto_*` de la plantilla) + `informe_cierre_evaluaciones` (Anexo 2: calificación por `codigo` de `preguntas_evaluacion` de la plantilla, dentro de `escala_evaluacion`, con copia del texto de la pregunta; el promedio se calcula, no se guarda). Las fotos del Anexo 1 se pegan en Word (el sistema solo genera los títulos). El destinatario de la Nota es `Cargo::titular(Cargo::JEFE_SEGURIDAD)`; el Informe de Cierre va al `DIRECTOR_GENERAL` vía Jefe de Unidad y Encargado de Comercialización. Lo que sale del expediente (evento, institución, responsable y CI, horarios del Acta por `CONDICIONES_LOGISTICA`) se recalcula hasta firmar y se congela en `snapshot_datos.datos_sistema`.
9. **Concluido (estado final — `success`, código `CONCLUIDO`):** sin acciones; la sección de Montaje y desmontaje queda de solo lectura con la etiqueta Concluido (los documentos de esa etapa solo se editan en ella).

* **Etapas de cobro y revisiones de UAF (reglas en código, `Estado::ETAPAS_COBRO` y `Estado::REVISIONES_UAF`; frontend `REVISIONES_UAF`):** los depósitos y la Nota de Emisión de Factura se registran en Cotización y En espera. Cada revisión de UAF valida solo los depósitos de la etapa de cobro que revisa (Verificación UAF → Cotización; Liquidación → En espera), carga su par C31/Factura y devuelve el expediente a su etapa (Acta; Informe de inicio).
* **Documentos por etapa:** `cotizacion_documentos.estado_id` y `documentos_uaf_cotizacion.estado_id` guardan la etapa en que se registró el documento (únicos por cotización + tipo + etapa; `CotizacionDocumento` lo toma del expediente al crearse). Un tipo puede repetirse en otra etapa (la Emisión de Factura, el C31 y la Factura de UAF): el que se edita o firma es siempre el de la etapa actual (`Cotizacion::emisionFacturaDe()`, frontend `documentoDeEtapa()`). Los de UAF de la revisión en curso solo los ve quien los cargó hasta devolver el expediente.
* **Depósitos por etapa:** `pagos.etapa_id` (etapa en que se registró; `pagosDeEtapa()` en el frontend) y `pagos.emision_factura_id` (nota que lo remitió: al guardar la nota se ligan los depósitos no rechazados de su etapa, así nada se factura dos veces). El anticipo y la garantía de la reserva son los de Cotización.

*La firma del contrato quedó dentro de Revisión legal, y la entrega y devolución de ambientes y el informe de cierre dentro de Montaje y desmontaje.*

---

### Reglas financieras (Art. 39 - 41)
* **Todo en BD, nada en el código:** `tipos_pago` (`codigo`, `nombre`, `porcentaje_requerido`, `porcentaje_minimo_inicial`, `cubre_precio`, `permite_parcial`, `dias_limite_antes_evento`, `cuenta_bancaria_id`, `activo`) y `cuentas_bancarias` (`banco_id`, `numero`, `nombre`, `titular`, `activo`). Seeder idempotente: `TipoPagoSeeder`. Prohibido escribir porcentajes, plazos o números de cuenta en el código. La antigua tabla `porcentajes` fue eliminada.
* **Plantillas ≠ tipos de pago:** porcentajes, plazos y cuentas que cita una nota viven en `parametros_default` de su plantilla (editables en el diseñador, `PlantillaDocumento::condicionesPago()`), separados a propósito de `tipos_pago`, que gobierna la validación de pagos. Un cambio en uno se replica a mano en el otro; no unificarlos ni convertir el diseñador en CRUD de tipos de pago. Sin valores de respaldo en el código.
* **Tipos:** `ARRENDAMIENTO` (precio, 100%, en cuotas) y `GARANTIA` (depósito independiente, 20%, en cuotas). No existe "saldo" como tipo: son las cuotas siguientes del arrendamiento. El **anticipo** es el primer pago de arrendamiento no rechazado (`Cotizacion::pagoAnticipo()`, frontend `pagoAnticipo()`), con mínimo `porcentaje_minimo_inicial`.
* **`pagos` es detalle de la cotización:** `cotizacion_id`, `tipo_pago_id`, `nro_cuota` (único por cotización y tipo), `user_id` + `username` (quién lo registró), `estado_id` (catálogo `estados_pago`: `EstadoPago::PENDIENTE|VERIFICADO|RECHAZADO`, helper `Pago::estaEn()`; frontend `ESTADO_PAGO`, `pagoEn()`, `presentacionEstadoPago()`) y `motivo_rechazo`. Cada depósito es una fila: un pago rechazado se conserva y el correcto se registra como nueva cuota. Registrar siempre con `Cotizacion::registrarPago()` y validar con `Cotizacion::validarMontoPago()` (ni por debajo del mínimo inicial ni por encima de lo requerido).
* **Devolver a Comercial** exige que no quede ningún pago `PENDIENTE` (los rechazados son historial y no bloquean) y que estén cargados, en la revisión en curso, los `tipos_documento_uaf` con `obligatorio = true`.
* **`monto_total_pagado`** suma solo pagos validados de tipos con `cubre_precio` (`recalcularPagado()`).
* **Ocupación de espacios:** solo cuando UAF validó al menos el anticipo mínimo (`Cotizacion::condicionOcupacion()`); registrar el boucher no bloquea el espacio. El calendario (`EspacioController::calendario`, `CalendarioEspacios.vue`) muestra todo expediente no vencido desde que se crea, de la primera a la última fase según `Cotizacion::periodoOcupacion()` (devuelve también `tramos`: cada día fuera del evento lleva rayado, tono claro y una franja inferior del color de su fase, `presentacionFase()` en `utils/fasesOcupacion.js`, con leyenda desde el catálogo; el tooltip y `ModalDetalleOcupacion.vue` las listan; el lado sin fases: actividades del Acta por `ActaCondicion::FASE`, si no la nota de arrendamiento, si no el día de margen como "Sin fecha definida"), con solo dos colores (decisión del cliente): **verde** = sin anticipo validado, no bloquea el espacio; **rojo** = `reservada` (cumple `condicionOcupacion()`), bloquea. El ícono de la barra indica la etapa. Todos ven el calendario y su ventana de detalle; el botón al expediente solo sale si `puede_abrir` (`scopeVisiblePara`). La consulta de disponibilidad al cotizar (`EspacioController`/`ServicioController`) usa la misma ventana (fases; el lado sin ellas, un día de margen).
* **Desde el estado Acta** todos los tipos son obligatorios aunque antes se hayan pagado en cuotas parciales (`resumen_financiero.pagos_obligatorios` / `completo`). El frontend usa solo `cotizacion.resumen_financiero`.

## 7. Contrato de Integración: Envío a UAF / Confirmación de Reserva (`CotizacionDetalle.vue`)

Al pulsar **"Confirmar Reserva / Enviar a UAF"** (cuando todos los documentos requeridos cuentan con su PDF firmado), el flujo registra el respaldo y el anticipo para pasar al **Paso 2**:

1. **Respaldo Legal / Comercial (Art. 40):**
   * Endpoint: `POST /api/cotizaciones/{id}/subir-respaldo`
   * Body (`multipart/form-data`):
     * `id_tipo_respaldo`: ID del tipo de respaldo (Carta, Contrato, etc.).
     * `archivo`: Archivo digital (PDF o imagen).
   * Almacenamiento: `storage/app/public/expedientes/{id}/respaldos`.

2. **Anticipo de Reserva (20% a 100%):**
   * Endpoint: `POST /api/cotizaciones/{id}/registrar-pago`
   * Body (`multipart/form-data`):
     * `banco_id`: ID del banco receptor.
     * `nro_comprobante`: Cadena única por banco.
     * `monto_pagado`: Importe depositado (validado entre el 20% mínimo y el 100% máximo del `monto_total`).
     * `fecha_deposito`: Fecha en formato `YYYY-MM-DD`.
     * `boucher`: Imagen del comprobante (`jpeg,png,jpg`).
   * Estado inicial: `pendiente` (UAF valida o desvalida en Paso 2 con auditoría de usuario y fecha).

*(El **Acta de Reunión Operativa** se registra en el estado Acta con `POST /api/cotizaciones/{id}/acta-reunion-operativa`; sus temas y actividades fijos viven en la plantilla del acta.)*

---

## 8. Mapa de Archivos Clave

* **Backend (`backend/`):**
  * Rutas API: `backend/routes/api.php`
  * Controladores: `backend/app/Http/Controllers/` (`CotizacionController.php`, `DocumentoCotizacionController.php`, `DocumentoUafController.php`, `RevisionLegalController.php`, `MontajeDesmontajeController.php`, `PlantillaDocumentoController.php`, `BitacoraComercialController.php`, `TipoInteraccionComercialController.php`, `EspacioController.php`, `PagoController.php`, `ReservaController.php`, `RespaldoController.php`)
  * Modelos: `backend/app/Models/` (`Cotizacion.php`, `Estado.php`, `Area.php`, `CotizacionEstadoHistorial.php`, `CotizacionDocumento.php`, `DocumentoUafCotizacion.php`, `PlantillaDocumento.php`, `BitacoraComercial.php`, `TipoInteraccionComercial.php`, `Espacio.php`, `Tarifa.php`, `Pago.php`, `Acta.php`, `ActaAgendaDetalle.php`, `ActaAsistente.php`, `ActaCondicion.php`, `EspacioEvento.php`, `LogisticaEvento.php`, `LogisticaElemento.php`, `ElementoLogistica.php`, `HorarioSeguridad.php`, `VehiculoAutorizado.php`, `InformeCierre.php`, `InformeCierreEvaluacion.php`, `FaseOcupacion.php`, `CotizacionFase.php`, `User.php`)
  * Trait `backend/app/Http/Controllers/Concerns/DocumentosDeCotizacion.php`: `bloqueoEdicion()`, `resolverSujetoJuridico()` y `datosSistemaInforme()` (datos del expediente que citan los informes de Inicio y de Cierre, con `CONDICIONES_INFORME`), compartidos por `DocumentoCotizacionController` y `MontajeDesmontajeController`.
  * Servicios: `backend/app/Services/DocumentoWord.php` (HTML del canvas → `.docx` con PhpWord).
  * Vistas Blade PDF (solo documentos sin `html_canvas` y ficha/cotización): `backend/resources/views/cotizaciones/pdf.blade.php`, `backend/resources/views/documentos/plantilla_base.blade.php`, `backend/resources/views/documentos/respuesta_arrendamiento.blade.php`, `backend/resources/views/documentos/respuesta_servicios_adicionales.blade.php`
  * Seeders: `backend/database/seeders/` (`UserSeeder.php`, `RolePermissionSeeder.php`, `DataSeeder.php`, `PlantillaDocumentoSeeder.php`, `TarifarioSeeder.php`, `CrmReunionSeeder.php`)
* **Frontend (`frontend/`):**
  * Vistas:
    * Cotizaciones: `frontend/src/views/admin/cotizacion/` (`CotizacionNuevo.vue`, `CotizacionDetalle.vue`, `Cotizacion.vue`)
    * Espacios y Tarifas: `frontend/src/views/admin/espacios/EspacioList.vue`
    * Usuarios y Roles: `frontend/src/views/admin/usuarios/UsuarioList.vue`
  * Componentes Modulares de Cotización (`frontend/src/components/cotizacion/`):
    * `SeccionDocumentosPaso1.vue`: Documentos base, notas CITE, emisión de factura, previsualización de bouchers (con confirmación `useConfirmar` al validar y botón Desvalidar en Paso 2) y respaldos.
    * `SeccionDocumentosUaf.vue`: Sección exclusiva de UAF para **C31 y Factura** en PDF con miniaturas, una por revisión (prop `etapa`: Verificación UAF o Liquidación), confirmación `useConfirmar` al reemplazar archivos o devolver a Comercial, oculta para otros usuarios hasta la devolución.
    * `SeccionEnEspera.vue`: depósitos de En espera (registrar y anular para Comercial; validar y desvalidar para UAF en Liquidación), su Nota de Emisión de Factura (pendiente → pendiente de firma → firmada) y el botón **Enviar a UAF**. `ModalRegistrarDeposito.vue`: formulario del depósito (errores del backend en cada campo).
    * `BitacoraComercial.vue`: Historial y registro de interacciones comerciales habilitado para Comercial, UAF, Legal y Administrador en cualquier paso (solo lectura para Jefe).
    * `SeccionActaReunion.vue`: Sección del estado Acta (nombre y descripción desde el catálogo `estados`) con la tarjeta de 3 estados del Acta de Reunión Operativa (pendiente → pendiente de firma → firmada); las actas antiguas solo con escaneo no muestran "Original".
    * `ModalActaReunionOperativa.vue`: Formulario del acta (consume su plantilla: temas, actividades y títulos fijos; información general de solo lectura; fecha, horas con selector, lugar, condiciones con selector de fecha o rango, acuerdos y firmantes: todos como texto, el primero precargado y los demás elegidos con un `Select` con filtro) con vista previa en vivo del canvas; cada tabla de firmas dibuja una fila por asistente (mínimo una).
    * `SeccionInformeInicio.vue` (informe: Word, firmado y **Enviar al área legal**), `ModalInformeInicio.vue` (formulario + vista previa) y `BloqueInformeInicio.vue` (bloques `inf_*` del canvas, también del Informe de Cierre: fila Vía, viñetas `inf_vineta`, tabla simple `inf_tabla_fila`, cuadro de servicios dentro de la fila y títulos de anexo `inf_anexo_titulo`).
    * `SeccionRevisionLegal.vue` (contrato y **Volver a Comercial**) y `ModalContratoArrendamiento.vue`.
    * `SeccionMontajeDesmontaje.vue` (los 6 documentos en orden), `ModalDocumentoMontaje.vue` (un modal para los 4 Word, prop `documento`), `BloqueMontajeDesmontaje.vue` (bloques `mon_*` del canvas) y `ModalActaAmbientes.vue`.
    * `CampoHora.vue`: hora `HH:MM` con selector o teclado (Acta y Nota a Seguridad). Usarlo siempre en lugar de `DatePicker timeOnly`: PrimeVue 4.5.5 no lee lo tecleado en formato de 24 horas.
    * `CampoFasesOcupacion.vue`: inicio y fin de cada fase de ocupación (cotización nueva y modal de edición del detalle; catálogo desde `GET fases-ocupacion`).
    * `ModalDocumentosBase.vue`, `ModalRespuestaArrendamiento.vue`, `DocumentoHojaCanvas.vue`, `DocumentoBloqueItem.vue`, `ModalVisorPdf.vue`.
  * Componentes Modulares de Espacios (`frontend/src/components/espacios/`):
    * `ModalEspacioForm.vue` y `ModalEspacioTarifas.vue`.
  * Servicios: `frontend/src/services/` (`cotizacion.services.js`, `documento.services.js`, `documentoUaf.services.js`, `bitacoraComercial.services.js`, `tipoInteraccionComercial.services.js`, `espacio.services.js`, `bloque.services.js`, `tipoespacio.services.js`, `evento.services.js`, `temporada.services.js`, `pago.services.js`, `banco.services.js`, `tiporespaldo.services.js`)
  * Configuración HTTP: `frontend/src/api/axios.js` y `frontend/src/services/ApiService.js`

---

## 9. Tareas en Curso y Puntos de Atención

1. **Generación de Códigos de Cotización (`COT-{ALIAS}-NNN/YYYY`):**
   * `CotizacionController::store()` consulta `Cotizacion::withTrashed()` filtrando tanto por `user_id` como por `codigo LIKE "COT-{$alias}-%/{$anioActual}"` y verifica en un bucle `do ... while` la unicidad del código antes de insertar, evitando violaciones del índice único `cotizaciones_codigo_unique` en PostgreSQL incluso cuando existen registros eliminados lógicamente (`SoftDeletes`) o usuarios con las mismas iniciales.
2. **Permisos de DomPDF (Generación de PDF en Backend):**
   * DomPDF requiere la carpeta `storage/fonts` con permisos de escritura para el usuario del servidor web (`www-data`). Al llamar a `setOptions([...])` en Laravel-DomPDF (`DocumentoCotizacionController::crearInstanciaPdf()`), es mandatorio incluir siempre:
     ```php
     'font_dir' => storage_path('fonts'),
     'font_cache' => storage_path('fonts'),
     ```
     pues de lo contrario `setOptions()` sobreescribe la configuración y apunta por defecto al directorio interno `vendor/dompdf/dompdf/lib/fonts` provocando error `fopen() Permission denied`.
   * Comandos de permisos en el contenedor Docker:
     ```bash
     docker exec -it gestion_backend_laravel mkdir -p storage/fonts
     docker exec -it gestion_backend_laravel chown -R www-data:www-data storage bootstrap/cache
     docker exec -it gestion_backend_laravel chmod -R 777 storage bootstrap/cache
     docker exec -it gestion_backend_laravel chmod -R 777 vendor/dompdf/dompdf/lib/fonts
     ```

---

## 10. Sistema de Plantillas de Documentos (diseño en el canvas, DomPDF solo imprime)

* **Renderizado (una sola fuente):** todo el diseño del documento se hace en el frontend. `DocumentoHojaCanvas.vue` arma la lista de bloques y la pagina en el navegador, y `DocumentoBloqueItem.vue` dibuja cada bloque. Vista previa, descarga e impresión usan el mismo HTML:
  * `POST /api/plantillas-documentos/html-a-pdf` (`PlantillaDocumentoController::htmlAPdf` → `construirPdfDesdeHtml`) recibe el HTML de las hojas y DomPDF solo lo imprime (`Pdf::loadHTML`, sin vista Blade). Las imágenes solo se aceptan desde `public/image` y `storage/app/public` y se embeben en base64; cualquier otra ruta se descarta. Opciones: `isRemoteEnabled => false`, `isPhpEnabled => false`, `chroot` en `public` y `storage`. La numeración `Página X de Y` la escribe el canvas en el HTML.
  * Al guardar una nota, el frontend envía `html_canvas` (obligatorio en respuestas, verificación y emisión de factura) y se congela en `snapshot_datos.html_canvas`. `GET /api/cotizaciones/{id}/documentos/{documentoId}/pdf` imprime ese HTML congelado.
  * **Blade solo para documentos antiguos:** `plantilla_base.blade.php` y las vistas `respuesta_*`/`documento_generico` solo se usan en `verPdf` cuando un documento guardado no tiene `html_canvas`. No agregar vistas Blade para documentos nuevos.
* **Plantillas Word (`plantillas_documentos.formato_salida = 'docx'`, por defecto `'pdf'`; `INFORME_INICIO`, `LOGISTICA_EVENTO`, `NOTA_SEGURIDAD`, `REGISTRO_VEHICULOS`):** mismo mecanismo, otra impresora. El canvas arma el documento con estilos en línea que Word entiende (bordes `1px #000000 solid`, ancho y letra en cada celda, `margin-top`/`margin-bottom` por separado, `background-color` de celda para los títulos azules de la Logística, `colspan` para celdas combinadas; sin clases de Tailwind que cambien el aspecto; el alto de una celda no pasa a Word: el espacio de firma se deja con renglones en blanco) y `capturarHtmlWord()` toma los bloques sin paginar (Word pagina solo; las filas de una tabla con el mismo `data-grupo` se unen). `POST plantillas-documentos/html-a-docx` (diseñador) y `GET cotizaciones/{id}/documentos/{documentoId}/docx` (documento guardado, desde `snapshot_datos.html_canvas` + `hoja`) llaman a `DocumentoWord::construir()`, que normaliza el HTML del navegador (rgb → hex, orden de bordes, comillas de la fuente, imágenes solo de la lista blanca `PlantillaDocumentoController::rutaImagenPermitida()`) y arma encabezado (logo; franja `hoja.banner_url` de borde a borde detrás del texto con el título `hoja.banner_titulo` en blanco, como la Logística; marca de agua `hoja.fondo_agua_url` centrada detrás), pie ("Página X de Y" e imágenes) y márgenes como partes reales de Word. En el canvas, `esWord` cambia Descargar PDF/Imprimir por **Descargar Word**; el diseñador oculta marca de agua y logos adicionales. Dependencia: `phpoffice/phpword`.
* **Datos de la plantilla (`plantillas_documentos`):**
  * `contenido_estatico.tipo_estructura` es la única forma de saber el tipo: `arrendamiento`, `servicios`, `nota_externa`, `nota_interna`, `informe_tecnico`, `memorandum`, `en_blanco`, `formulario_verificacion`, `emision_factura`, `acta_reunion_operativa`, `informe_inicio`, `logistica_evento`, `nota_seguridad`, `registro_vehiculos`. Prohibido deducirlo buscando fragmentos del `codigo`.
  * Lo dinámico de cada documento se captura en el formulario de emisión; lo estático (textos, logos, marca de agua) vive en `contenido_estatico` y se edita en el diseñador. Porcentajes, plazos y cuentas en `parametros_default` (ver "Plantillas ≠ tipos de pago").
  * **Sin textos en el código:** el canvas no tiene textos de respaldo; todo párrafo, inciso, referencia, saludo, fórmula de cierre, adjuntos/copia (factura) y lugar/nota de horarios (acta) sale de `contenido_estatico` (claves en la skill 3). Los textos admiten marcas `{clave}`, `**negrita**` y `[tramo opcional]` (`utils/textoPlantilla.js`, `DocumentoTextoPlantilla.vue`). El backend las envía al formulario de la nota con `...$estatico`. Arrendamiento (`TEXTOS_NOTA_RESPUESTA`, formato oficial 4A) y Servicios Adicionales (`TEXTOS_NOTA_SERVICIOS`, formato 4B) tienen cada una sus textos; el canvas recorre la unión de ambas secuencias y cada plantilla llena solo los bloques que usa (sin texto, no hay bloque). El sufijo del evento en la referencia también es texto de la plantilla (`[ - {evento_nombre_mayusculas}]`).
  * **Requisitos legales:** solo en `requisitos_legales_naturaleza` (la misma tabla que exige los documentos legales de la cotización). La nota los recibe como `requisitos_filtrados` desde `NaturalezaJuridica::requisitosNota()`. Las plantillas no guardan copia.
* **Diseñador (`/admin/plantillas`, `PlantillaDocumentoStudio.vue`, permiso `catalogos.gestionar`):** pestañas según `tipo_estructura`; la vista previa es 100% en el cliente (sin llamadas al teclear) con firmantes reales (`GET firmantes`). Los textos de las notas de respuesta se editan con `components/plantillas/EditorTextosRespuesta.vue` (v-model sobre `contenido_estatico`); al crear una plantilla de respuesta se copia el contenido de la existente. El Acta tiene sus pestañas (Información General, Agenda, Condiciones, Firmas; `components/plantillas/EditorActaReunion.vue`), y la pestaña Membrete de toda plantilla edita los logos a la derecha del principal (`logos_adicionales`, lista ordenada) y los márgenes propios (`EditorMargenesHoja.vue`). La pestaña Requisitos es de solo lectura (`GET cliente/naturalezas-juridicas/requisitos`) y el selector "Simular" usa ese catálogo. Avisa antes de descartar cambios sin guardar (cambio de plantilla, crear plantilla, salir o cerrar la pestaña).
* **Activos Institucionales:**
  * **Plantilla base = solo la hoja** (carta, márgenes por defecto, paginación y numerador, en el canvas; `utils/hojaCarta.js`). Una plantilla cuyo formato oficial trae otros márgenes los guarda en `contenido_estatico.margenes` (hoy solo el Acta, con los del Word: 1,75 / 1,27 cm). Logos, marca de agua (base por defecto, cada tipo puede apagarla o cambiarla), imágenes del pie y todo el contenido son de cada plantilla (`contenido_estatico`: `logo_url`, `fondo_agua_*`, `mostrar_pie_pagina`, `pie_logo_izquierdo_url`, `pie_logo_derecho_url`) y se editan en el diseñador. El canvas no tiene imágenes por defecto (ver skill 3, §1.1).
  * Imágenes institucionales vigentes (`backend/public/image/plantilla/`), valores iniciales de una plantilla nueva:
    * `logo-ucpp-oficial.png` / `logo-ucpp.jpg`: logo del encabezado (Escudo de Bolivia + UCPP).
    * `logo-ministerio.png`, `logo-ucpp-nuevo.png`, `logo-cfchm-nuevo.png`: fila de tres logos del encabezado del Acta (Ministerio como principal, UCPP y Campo Ferial en `logos_adicionales`).
    * `fondo-agua.png`: marca de agua (Escudo de Bolivia atenuado).
    * `logo-mefp.png`: imagen izquierda del pie (Ministerio de Economía con línea tricolor).
    * `info-oficina.png`: imagen derecha del pie (Chuquiago Marka Oficina Central).
    * Cada imagen de plantilla existe en `backend/public/image/plantilla/` (la lee DomPDF) y en `frontend/public/image/plantilla/` (la muestra el canvas): al agregar una, copiarla en ambas.
  * Fuentes Tipográficas: `backend/public/fonts/`
    * `CenturyGothic.ttf`, `CenturyGothic-Bold.ttf`, `CenturyGothic-Italic.ttf`, `CenturyGothic-BoldItalic.ttf` (fuentes TrueType que garantizan renderizado perfecto en DomPDF sin caracteres corruptos ni advertencias).
* **Parámetros Oficiales:**
  * Tamaño: Carta (`letter`).
  * Márgenes de página por defecto: Superior `3,76 cm`, Inferior `3,35 cm`, Izquierdo `2,55 cm`, Derecho `2,55 cm` (los del canvas, `MARGENES_BASE`). El Acta usa los suyos (skill 3, §1.2).
  * Tipografía: Century Gothic tamaño 11pt.
* **Arquitectura Modular de Documentos:**
  * **Tipos Soportados (`PlantillaDocumentoSeeder.php`):**
    1. `RESPUESTA_ARRENDAMIENTO` (`respuesta-arrendamiento`, `tipo_estructura` `arrendamiento`): anticipo, saldo, garantía y cuentas en `parametros_default` de la plantilla.
    2. `RESPUESTA_SERVICIOS_ADICIONALES` (`respuesta-servicios-adicionales`, `tipo_estructura` `servicios`): pago total (`cuenta_pago_*`) y garantía con su propio % en `parametros_default`, glosa `"SERVICIOS ADICIONALES – {EVENTO}"`. Su plazo de formalización (3 días hábiles desde la recepción de la nota) es `parametros_default.plazo_formalizacion_dias` y manda sobre el del tipo de evento; no es `tipos_pago.dias_limite_antes_evento` (eso cuenta hacia atrás desde el evento). La nota no cita fecha de solicitud ni montaje/desmontaje (el formulario los oculta).
    3. `VERIFICACION_HABILITACION` (`verificacion-habilitacion`): Criterios administrativos y dictamen (`HABILITADO`, `INHABILITADO`, `OBSERVADO`).
    4. `EMISION_FACTURA` (`emision-factura`): Nota Interna de Remisión de Depósito y Emisión de Factura.
    5. Documentos financieros UAF (`documentos_uaf_cotizacion`): `C31` y `FACTURA` cargados en PDF en Paso 2 antes de devolver a Comercial (Paso 3).
    6. `ACTA_REUNION_OPERATIVA` (`acta-reunion-operativa`, `tipo_estructura` `acta_reunion_operativa`): sin CITE, márgenes propios del Word; temas, actividades, títulos y filas de firma fijos en su `contenido_estatico` (skill 3, §1.2). Se registra en el estado Acta (ver §6, paso 3).
    7. `INFORME_INICIO` (`informe-inicio`, `tipo_estructura` `informe_inicio`, `formato_salida` `docx`): textos con marcas `{clave}` en `contenido_estatico` (antecedentes, desarrollo, cuadro del evento `filas_resumen`, conclusiones, recomendaciones, contacto, pie), editados en el diseñador con `EditorInformeInicio.vue`. Sembrado por `PlantillaDocumentoSeeder::sembrarInformeInicio()` desde su migración. Se registra en Informe de inicio (ver §6, paso 6).
    8. `LOGISTICA_EVENTO`, `NOTA_SEGURIDAD`, `REGISTRO_VEHICULOS` (`formato_salida` `docx`, `tipo_estructura` `logistica_evento` / `nota_seguridad` / `registro_vehiculos`): sembrados por `PlantillaDocumentoSeeder::sembrarMontajeDesmontaje()` desde la migración `2026_12_09_000001`. Textos en `contenido_estatico` con marcas `{clave}`: la Logística (franja `banner_url` + `banner_titulo`, sin marca de agua ni pie; `filas_cliente`, `filas_evento` de 1–2 pares, `areas` A–E cuyo ítem `{elementos}` se expande con `texto_elemento` por cada elemento entregado; el encabezado es `titulo_documento`, porque `datos.titulo` es el nombre del archivo en el canvas), la Nota (`grupos_horarios` por `codigo` de actividad del Acta, `por_dia` = una fila por día, columnas, párrafos) y Vehículos (`lineas`, `columnas`). Se registran en Montaje y desmontaje (ver §6, paso 8). Sin editor propio en el diseñador todavía: muestran su vista previa.
    9. `INFORME_CIERRE` (`informe-cierre`, `tipo_estructura` `informe_cierre`, `formato_salida` `docx`): sembrado por `PlantillaDocumentoSeeder::sembrarInformeCierre()` desde la migración `2026_12_09_000002`. Reusa los antecedentes del Informe de Inicio; desarrollo, cuadro del evento `filas_resumen` (la fila con `tabla: servicios` dibuja el cuadro de servicios o `parrafos_sin_servicios`), garantía, conclusiones y recomendaciones con viñetas, y anexos (cada uno con `salto_pagina_manual`, que en Word es `page-break-after`; `DocumentoWord` convierte el `break-after: page` que escribe el navegador). Sin editor propio en el diseñador todavía.
  * **Ciclo de Vida, Almacenamiento e Inmutabilidad (`cotizacion_documentos`):**
    * **PDF sin firmar (Generación al vuelo):** Al guardar el formulario (`POST /api/cotizaciones/{id}/documentos/{tipo}`), solo se persisten los datos y `snapshot_datos` (con `html_canvas`) en la base de datos (**no se guarda archivo en disco**). Cada vez que un usuario necesita ver, descargar o imprimir el documento sin firmar (`GET /api/cotizaciones/{id}/documentos/{documentoId}/pdf`), DomPDF imprime en memoria el HTML congelado.
    * **PDF Firmado (Único almacenado en disco):** Cuando el usuario imprime, hace firmar y sube el PDF escaneado (`POST /api/cotizaciones/{id}/documentos/{tipo}/subir-firmado`), el archivo se guarda físicamente en `storage/app/public/expedientes/{cotizacion_id}/documentos/` (junto a la Solicitud de Arrendamiento y la Verificación de Habilitación).
    * **Bloqueo permanente:** Al subir el PDF firmado se registra `pdf_firmado_path`, `fecha_firma` y `bloqueado = true`, impidiendo cualquier edición posterior tanto en Frontend como en Backend (`422`).
    * **Requisito para Enviar a UAF / Confirmar Reserva (Paso 2):** Tanto `CotizacionDetalle.vue` como `ReservaController::confirmarReserva()` exigen que `VERIFICACION_HABILITACION`, `RESPUESTA_ARRENDAMIENTO`, `EMISION_FACTURA` y `RESPUESTA_SERVICIOS_ADICIONALES` (si `cotizacion.servicios.length > 0`) cuenten con su **PDF firmado adjunto**.
    * **Confirmaciones Frontend:** usar siempre el `ConfirmDialog` de PrimeVue mediante `useConfirmar()` (`src/composables/useConfirmar.js`, devuelve una promesa: `if (!(await confirmar({ titulo, mensaje, detalle, aceptar, severity }))) return;`). Existe **un único `<ConfirmDialog />` global en `AppLayout.vue`**: no agregar otro en las vistas (se abrirían diálogos duplicados). SweetAlert2 fue retirado del proyecto.
    * **Avisos visibles:** el éxito de un registro y los errores de guardado se muestran con `useAvisar()` (`src/composables/useAvisar.js`), no con toast ni con el ConfirmDialog: lo dibuja `components/AvisoGlobal.vue` (un `Dialog` de PrimeVue montado **una sola vez** en `AppLayout.vue`) con un solo botón "Aceptar"; el de éxito se cierra solo a los 4 s (`CIERRE_AUTOMATICO_MS`) y los de error o advertencia esperan al usuario. El ConfirmDialog queda solo para preguntas (`useConfirmar`). Igual que el diálogo, existe **un único `<Toast />` global en `AppLayout.vue`**: no agregarlo en las vistas (cada aviso saldría duplicado).
    * **Validación en una sola fuente (backend):** las reglas de los formularios viven solo en el `validate()` del controlador, con mensajes en español que no repiten el nombre del campo (`DocumentoCotizacionController::MENSAJES_VALIDACION`). El frontend no repite reglas: `useErroresValidacion(() => payload)` toma el 422, pinta en rojo cada campo (`:invalid` + `<small data-error-campo="clave">`, misma clave que Laravel, p. ej. `facturas_detalle.0.nit`), quita el error cuando el usuario cambia el valor y lleva lo que no tiene campo en pantalla al diálogo. Al guardar bien, el modal se cierra y se avisa con `useAvisar()`. Aplicado en los modales de Respuesta, Emisión de Factura, Verificación y Acta.

---

## 11. Gestión Modular de Espacios y Tarifarios (`/admin/espacios`)

* **Separación de Responsabilidades en Backend (`EspacioController.php`):**
  * **CRUD de Espacio:** `POST /api/espacios` (`store`) y `PUT /api/espacios/{id}` (`update`) gestionan exclusivamente los campos propios de la tabla `espacios` (`nombre`, `descripcion`, `dias_max`, `area_m2`, `aforo`, `tipo_espacio_id`, `bloque_id`).
  * **Asignación de Costos:** `PUT /api/espacios/{id}/tarifas` (`actualizarTarifas`, body `{ eventos: [{evento_id, requiere_evaluacion}], tarifas: [{evento_id, temporada_id, precio_dia}] }`) gestiona en una transacción la disponibilidad y la matriz de costos: cada tipo de evento disponible lleva precio mayor a cero en todas las temporadas; al quitar uno, `Espacio::retirarEvento()` borra su disponibilidad y las tarifas que ninguna cotización usa.
  * **Tipos de evento por espacio (`espacio_evento`, modelo `EspacioEvento`, relación `Espacio::eventosDisponibles`):** sin fila, el espacio no se ofrece para ese tipo de evento: no admite tarifas, la cotización lo muestra "No disponible para este evento" y `CotizacionController` rechaza guardarlo (`Tarifa::espaciosFueraDeOferta()`: tarifa de otro tipo de evento o espacio no ofrecido). `requiere_evaluacion` = "sujeto a evaluación técnica, operativa y normativa previa" (aviso en la tarjeta, se puede cotizar).
  * **Tarifario oficial (`TarifarioSeeder`, gestión 2027):** superficie, tipos de evento y precios de los 13 espacios del Anexo; lo aplican la migración `2026_12_08_000004` y `DataSeeder`. Las cotizaciones guardan su precio en `cotizacion_tarifa.precio_aplicado`, así que cambiar tarifas no las altera. `Tarifa::espacio()` incluye espacios eliminados (las cotizaciones que los usaron siguen mostrando su nombre).
* **Arquitectura Frontend Modular (`frontend/src/components/espacios/`):**
  * `EspacioList.vue`: Vista de listado limpia con buscador, filtros por `Bloque` y `Tipo`, resumen de rango de costos y acciones separadas.
  * `ModalEspacioForm.vue`: Ventana dedicada a crear o editar los datos del espacio. Al registrar un espacio nuevo, abre automáticamente la ventana de costos para completar su configuración.
  * `ModalEspacioTarifas.vue`: Ventana de costos: por cada Tipo de Evento, interruptor **Disponible**, marca "Sujeto a evaluación técnica" y precio diario por temporada (sin precio por defecto: nada se guarda en 0).

---

## 12. Estándar de Maquetado y Diseño Frontend (PrimeVue Aura + Tailwind)

> **Skill de Proyecto:** Definida formalmente en `.agents/skills/maquetado-vistas-cfchm/SKILL.md`.

* **Calibración Tipográfica:**
  * La raíz del frontend tiene `html { font-size: 14px; }`.
  * `text-sm` (~13px) y `text-base` (~14px) son los tamaños estándar de lectura para textos principales, ítems y tablas.
  * `text-xs` (10.5px) se reserva para labels y badges, SIEMPRE con peso `font-semibold` o `font-bold` y contraste visible (`text-surface-600` / `dark:text-surface-400`).
  * **Prohibido:** No usar `text-[9px]`, `text-[10px]` o `text-[11px]` en la interfaz.
  * **Cero `font-mono` en identificadores institucionales:** Códigos de expedientes (`COT-LT-005/2026`) y CITEs usan la fuente sans-serif corporativa (`text-xs font-bold tracking-wide`).
* **Tokens de Color Semánticos:**
  * **Prohibido:** NUNCA usar valores hexadecimales inline (`#06352c`, `#581c87`, `#4a148c`, etc.).
  * Usar exclusivamente tokens del tema: `bg-surface-0..900`, `text-surface-0..900`, `text-primary`, `bg-primary`, `border-surface-200..800`, `severity="primary"|"secondary"`.
* **Arquitectura Modular (Alta Cohesión, Bajo Acoplamiento):**
  * Descomponer vistas complejas en subcomponentes limpios en `frontend/src/components/<modulo>/`.
* **Patrón de Pantallas de Detalle:**
  * Encabezado institucional con código, nombre de cliente/institución, titular/contacto y Tag oficial de estado.
  * Barra superior de acciones ejecutivas con botones en tamaño estándar.
  * Cuadrícula Bento de metadatos (4 métricas clave).
  * Desglose contable tabular y total institucional.

---

## 13. Protocolo de Ingeniería Agéntica y Bucle de Calidad (Quality Gate)

Cualquier agente de IA o desarrollador que opere en este repositorio debe cumplir obligatoriamente las siguientes 4 reglas de trabajo:

1. **Protocolo de Edición Quirúrgica (Atomic Diffs):**
   * PROHIBIDO reescribir archivos completos de cientos de líneas cuando solo se necesita cambiar una función, un bloque de estilos o un endpoint.
   * Modificar únicamente el bloque exacto para preservar comentarios, lógica adyacente y minimizar el riesgo de regresiones.

2. **Regla Inviolable: CERO CÓDIGO HUÉRFANO:**
   * Al reemplazar una función (ej: sustituir `getSpaceMinPrice` por `getSpacePriceLabel`), la función antigua debe eliminarse por completo en la misma pasada.
   * Prohibido dejar variables no leídas, imports muertos o endpoints abandonados.
   * Al eliminar archivos de soporte o constantes obsoletas, verificar exhaustivamente que ningún componente o servicio mantenga importaciones hacia ellos.

3. **Bucle de Verificación Obligatorio antes de dar por buena una tarea:**
   * **Frontend:** Correr siempre dentro del contenedor:
     ```bash
     docker exec gestion_frontend_vue npm run build
     ```
     Verificar que la salida sea `✓ built in Xs` con **cero errores** de compilación o de tipado.
   * **Backend:** Si se tocaron controladores o modelos PHP, verificar sintaxis:
     ```bash
     docker exec gestion_backend_laravel php -l <ruta-del-archivo.php>
     ```
     Y si se agregaron rutas nuevas:
     ```bash
     docker exec gestion_backend_laravel php artisan route:list
     ```
   * **No ejecutar `php artisan test`:** `phpunit.xml` no define una base de pruebas y varios tests usan `RefreshDatabase`, así que vaciarían la base. Probar con scripts PHP o llamadas a la API sobre la base local.

4. **Principio Human-in-the-Loop:**
   * En refactorizaciones de impacto o migraciones de base de datos (`migrate:fresh`), explicar primero el impacto y solicitar la confirmación del usuario antes de ejecutar acciones destructivas.

5. **El cliente usa el sistema en producción (desde diciembre de 2026) con sus propios datos:**
   * La base local (`db_events`) es solo de desarrollo: en ella se puede probar libremente.
   * Lo que se sube debe poder aplicarse sobre la base del cliente con `git pull` + `php artisan migrate` **sin borrar ni alterar lo que ya registró**: las migraciones solo agregan o hacen cambios acotados, sin perder información, y no llaman a seeders que reescriban filas (p. ej. `PlantillaDocumentoSeeder`). Probar cada migración nueva contra datos existentes y comprobar que las filas ya cargadas no cambien.
   * Nunca pedir al cliente `migrate:fresh`, `migrate:rollback`, `db:wipe` ni `db:seed`. Las guías de actualización llevan respaldo (`pg_dump`) antes de migrar y vuelven atrás solo el código: restaurar el respaldo borra lo registrado después.
   * Antes de proponer un commit, explicar cómo afecta a los datos ya cargados del cliente; preguntar por el commit y el push por separado.

---

## 14. Catálogo de Skills Oficiales del Proyecto (`.agents/skills/`)

El repositorio cuenta con 8 skills especializadas y modulares en `.agents/skills/`. Los agentes deben invocarlas según el tipo de tarea:

1. **Metodología y Asesor de Desarrollo con IA:**
   * Archivo: [`.agents/skills/asesor-desarrollo-ia-cfchm/SKILL.md`](file:///.agents/skills/asesor-desarrollo-ia-cfchm/SKILL.md)
   * Uso: Guía metodológica para el agente y el desarrollador, árbol de decisión y ciclo de calidad.
2. **Arquitectura Modular y Reglas de Dominio:**
   * Archivo: [`.agents/skills/arquitectura-modular-cfchm/SKILL.md`](file:///.agents/skills/arquitectura-modular-cfchm/SKILL.md)
   * Uso: Crear o refactorizar controladores (Slim Controllers), servicios de red (`src/services/`), separación de vistas y componentes modulares.
3. **Creación de Plantillas de Documentos:**
   * Archivo: [`.agents/skills/creacion-plantillas-documentos-cfchm/SKILL.md`](file:///.agents/skills/creacion-plantillas-documentos-cfchm/SKILL.md)
   * Uso: Plantillas institucionales, diseñador (Studio), canvas de documentos, impresión DomPDF desde HTML y calibración de hojas físicas.
4. **Diseño de Base de Datos (Idioms E-R):**
   * Archivo: [`.agents/skills/diseno-bd-idioms-cfchm/SKILL.md`](file:///.agents/skills/diseno-bd-idioms-cfchm/SKILL.md)
   * Uso: Nuevas tablas, migraciones, modelos Eloquent, relaciones y catálogos normalizados.
5. **Estándar de Formularios y Validación:**
   * Archivo: [`.agents/skills/estandar-formularios-cfchm/SKILL.md`](file:///.agents/skills/estandar-formularios-cfchm/SKILL.md)
   * Uso: Tipado estricto de inputs, sanitización (`trim`), validación con reglas solo en el backend y errores pintados en cada campo (`useErroresValidacion`), y avisos de éxito/error en el diálogo global (`useAvisar`). Consultarla al crear cualquier formulario o modal con guardado.
6. **Flujo de Documentos de Cotización:**
   * Archivo: [`.agents/skills/flujo-documentos-cotizacion-cfchm/SKILL.md`](file:///.agents/skills/flujo-documentos-cotizacion-cfchm/SKILL.md)
   * Uso: Ciclo de vida de documentos vinculados a cotizaciones, descarga PDF y bloqueo por firma.
7. **Maquetado y Estándar Visual Institucional:**
   * Archivo: [`.agents/skills/maquetado-vistas-cfchm/SKILL.md`](file:///.agents/skills/maquetado-vistas-cfchm/SKILL.md)
   * Uso: Maquetación de vistas, tipografía (14px base, cero `text-[10px]`), paleta semántica PrimeVue Aura y diseño ejecutivo.
8. **Previsualización Interactiva de Documentos:**
   * Archivo: [`.agents/skills/previsualizacion-documentos-cfchm/SKILL.md`](file:///.agents/skills/previsualizacion-documentos-cfchm/SKILL.md)
   * Uso: Carga, visualización y descarga de comprobantes, vouchers de pago, respaldos, C31/Factura y resoluciones.
