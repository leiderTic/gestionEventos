---
name: arquitectura-modular-cfchm
description: >-
  Estándar obligatorio de arquitectura de software, diseño modular, alta cohesión y bajo acoplamiento para el proyecto CFCHM (Laravel 11 backend, Vue 3 frontend con PrimeVue Aura, PostgreSQL).
  Úsalo siempre al crear, refactorizar, diseñar o planificar módulos, controladores, servicios, vistas o componentes en este proyecto.
---

# Estándar de Arquitectura Modular, Alta Cohesión y Bajo Acoplamiento (CFCHM)

Este estándar técnico rige el desarrollo en todo el sistema de Gestión de Eventos del Campo Ferial Chuquiago Marka (CFCHM).
Cualquier código nuevo o modificado debe cumplir de forma irrestricta con estos principios.

---

## 1. Principios Fundamentales

1. **Modularidad (Modular Architecture):**
   * El sistema está dividido en módulos de dominio autónomos (`cotizacion`, `espacios`, `usuarios`, `pagos`, `plantillas`, etc.).
   * Prohibido crear archivos monolíticos gigantescos que mezclen lógica de negocio, presentación, red y persistencia.

2. **Alta Cohesión (High Cohesion - Principio de Responsabilidad Única):**
   * Cada clase, controlador, servicio y componente de Vue debe tener **una sola razón para existir y una sola razón para cambiar**.
   * Los elementos que pertenecen al mismo dominio conceptual deben estar agrupados juntos; los elementos ajenos deben extraerse a sus propios dominios.

3. **Bajo Acoplamiento (Low Coupling):**
   * Los módulos deben interactuar entre sí a través de contratos e interfaces limpias (endpoints REST bien definidos, servicios de API desacoplados, Props y Emits en Vue).
   * Modificar la implementación interna de un módulo nunca debe romper o forzar cambios en cascada en otros módulos.

---

## 2. Arquitectura de Backend (Laravel 11 API)

### A. Estructura Canónica por Dominio
Para cada entidad o catálogo del sistema se debe mantener la estructura:
```
backend/
├── app/Models/<Modelo>.php                    # Modelo Eloquent con casts y relaciones
├── app/Http/Controllers/<Modelo>Controller.php # Controlador REST delgado (Slim Controller)
└── routes/api.php                             # Rutas agrupadas con permisos Spatie
```

### B. Reglas de Controladores (Slim Controllers)
* **Responsabilidad exclusiva del Controlador:**
  1. Recibir la petición HTTP y autenticar al usuario.
  2. Validar los datos de entrada (`$request->validate(...)`): única fuente de las reglas del formulario, con mensajes en español para mostrar bajo cada campo (ver `estandar-formularios-cfchm` §2.1).
  3. Delegar la persistencia al Modelo o Servicio de Dominio.
  4. Retornar una respuesta JSON consistente (`{ message, data }` o recurso HTTP).
* **Prohibiciones estrictas:**
  * **Cero controladores fragmentados innecesarios (Anti-patrón de micro-controladores):** **PROHIBIDO** crear controladores aislados o fragmentados por cada función puntual (ej: `DisponibilidadController.php`, `OcupacionController.php`, `CalculoTarifaController.php`). Toda funcionalidad, consulta especializada o endpoint de una entidad debe pertenecer e implementarse en su **controlador de dominio correspondiente** (`EspacioController.php`, `ServicioController.php`, `CotizacionController.php`). La fragmentación excesiva dispersa la lógica, rompe la visión integral del recurso y genera desorden arquitectónico.
  * **Cero lógica cruzada de dominios:** Un controlador de un catálogo (ej: `PlantillaDocumentoController` o `EspacioController`) jamás debe generar PDFs, manipular pagos ni procesar cotizaciones.
  * **Cero consultas SQL crudas dispersas:** Usar Eloquent (`with`, `withCount`, `findOrFail`, scopes locales).
  * **Cero mutación de roles inline:** Los permisos se verifican mediante middleware en `routes/api.php` (`middleware('permission:nombre.permiso')`), no con `if/else` manuales repetidos en cada método.

### C. Reglas de Modelos
* Definir siempre `$fillable` explícito.
* Usar `$casts` para tipos estructurados (`'parametros_default' => 'array'`, `'activo' => 'boolean'`, `'fecha' => 'date'`).
* Declarar todas las relaciones Eloquent con tipo de retorno (`hasMany`, `belongsTo`, `belongsToMany`).

---

## 3. Arquitectura de Frontend (Vue 3 + PrimeVue Aura)

### A. Capa de Red Desacoplada (API Services Layer)
* **Regla de Oro:** **PROHIBIDO** invocar `axios` o `fetch` directamente dentro de componentes `.vue`.
* Toda interacción HTTP debe encapsularse en un archivo dedicado dentro de `src/services/<dominio>.services.js`:
  ```javascript
  // frontend/src/services/<modulo>.services.js
  import { Api } from "./ApiService";

  export default {
      listar: () => Api().get('<recurso>'),
      mostrar: (id) => Api().get(`<recurso>/${id}`),
      guardar: (data) => Api().post('<recurso>', data),
      actualizar: (id, data) => Api().put(`<recurso>/${id}`, data),
      eliminar: (id) => Api().delete(`<recurso>/${id}`)
  };
  ```

* **No fragmentar servicios innecesariamente:** Toda función de red de un dominio (incluyendo consultas especializadas como `disponibilidad` u `ocupacion`) debe residir en su archivo de servicio correspondiente (`espacio.services.js`, `servicio.services.js`). Prohibido crear micro-servicios por endpoint individual.

### B. Separación Estricta entre Vistas y Componentes
El frontend divide su interfaz en dos capas bien diferenciadas:

1. **Vistas Contenedoras (`src/views/admin/<dominio>/`):**
   * Son las páginas a las que apunta el Router (`<Dominio>List.vue` o `<Dominio>Detalle.vue`).
   * **Responsabilidades:**
     * Conectar con el servicio para cargar los datos del módulo.
     * Mantener el estado general de la página (filtros, paginación, búsqueda).
     * Renderizar el layout principal (Header Sakai, Toolbar, Tabla/Tarjetas).
     * Gestionar la visibilidad de los modales y escuchar sus eventos.

2. **Componentes y Modales Hijos (`src/components/<dominio>/`):**
   * Son piezas atómicas reutilizables (`Modal<Dominio>Form.vue`, `Seccion<Dominio>.vue`).
   * **Responsabilidades:**
     * Gestionar exclusivamente el formulario interno, validación de inputs o visualización puntual.
     * No hacen llamadas de red globales que pertenezcan al padre.
     * Se comunican con el padre mediante el patrón unidireccional: **Props Down, Events Up**.

### C. Patrón Unidireccional: Props Down, Events Up
* **Entrada de Datos:** El hijo recibe datos mediante `defineProps({ modelo: { type: Object, default: null } })`.
* **Prohibido:** El hijo **nunca** debe mutar una prop directamente (`props.modelo.nombre = '...'` es un anti-patrón). Debe clonar los datos a un estado reactivo local (`form = reactive(...)`).
* **Salida de Datos / Notificaciones:** El hijo notifica al padre exclusivamente mediante `defineEmits(['update:visible', 'saved', 'deleted'])`.
* **El padre actualiza su propio estado:** Al recibir `@saved="cargarDatos"`, la vista padre refresca la lista.

---

## 4. Estándar de Rutas y Menú

1. **Router (`frontend/src/router/index.js`):**
   * Cada ruta nueva debe registrarse dentro de `/admin` con su correspondiente guard `meta: { permission: '...' }`.
   * Usar importación limpia y nombres de ruta en camelCase (`plantillasDocumentos`, `cotizacionDetalle`).
2. **Menú de Navegación (`frontend/src/layout/AppMenu.vue`):**
   * Las opciones de menú deben agregarse bajo su categoría conceptual correspondiente (`SEGUIMIENTO Y CONTROL`, `ÁREA COMERCIAL`, `ADMINISTRACIÓN`, `MI CUENTA`).
   * Siempre condicionar la visibilidad al permiso del usuario con `authStore.can('...')`.

---

## 5. Checklist Obligatorio de Verificación de Arquitectura

Antes de dar por finalizada la creación o modificación de cualquier módulo, verifica:

- [ ] **Cohesión:** ¿Cada controlador y componente tiene una única responsabilidad y una sola razón para cambiar?
- [ ] **Cero Fragmentación Innecesaria:** ¿Las funciones especializadas residen dentro de su controlador correspondiente (`EspacioController`, `ServicioController`, etc.) en lugar de haberse creado controladores o micro-servicios fragmentados por cada pequeña acción?
- [ ] **Desacoplamiento:** ¿Las llamadas HTTP están confinadas exclusivamente a `src/services/`?
- [ ] **Modularidad UI:** ¿Los modales y formularios están extraídos a componentes independientes en `src/components/<dominio>/` en lugar de estar incrustados en la vista padre?
- [ ] **Props & Emits:** ¿La comunicación entre padre e hijo sigue estrictamente el flujo *Props Down, Events Up* sin mutar props?
- [ ] **Seguridad de Backend:** ¿Las rutas en `api.php` están protegidas por su respectivo middleware de permiso Spatie?
- [ ] **Integridad de Base de Datos:** ¿Las eliminaciones verifican dependencias foráneas antes de borrar para no romper la integridad referencial?
