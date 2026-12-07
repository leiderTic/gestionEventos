---
name: diseno-bd-idioms-cfchm
description: >-
  Estándar oficial de diseño de base de datos relacional para CFCHM (PostgreSQL + Laravel 11) basado en "Idioms en E-R" (Juan Marcelo Flores Soliz, MEMI-UMSS) y buenas prácticas de normalización, nomenclatura y relaciones.
  Úsalo obligatoriamente al diseñar nuevas tablas, migraciones, modelos Eloquent, relaciones y catálogos en el proyecto.
---

# Estándar de Diseño de Base de Datos CFCHM (Idioms en E-R)

Este estándar adopta los **Idioms en E-R** (Juan Marcelo Flores Soliz, Programa MEMI - UMSS) como lenguaje modular de diseño conceptual y lógico para **PostgreSQL + Laravel 11**, garantizando modelos normalizados, navegables (sin `JOIN`s innecesarios) y consistentes en todo el sistema.

---

## 1. Catálogo de los 8 Idioms en E-R Aplicados a CFCHM

Antes de crear cualquier tabla o migración, identifica qué **Idiom** describe la realidad del negocio:

| Idiom | Cuándo usarlo | Cómo se implementa en Laravel / PostgreSQL | Ejemplo real en CFCHM |
| :--- | :--- | :--- | :--- |
| **1. Básico** | Entidad raíz independiente sobre la cual giran otras observaciones. | Tabla plural `snake_case`, PK `id()`, `timestamps()`, atributos requeridos (`nullable(false)`) u opcionales (`nullable()`). | `cotizaciones`, `clientes`, `eventos`, `espacios` |
| **2. Clasificación o Catálogo** | Un atributo tiene valores predecibles/reutilizables y se quiere evitar texto libre o multivaluados. | Tabla catálogo (`codigo` único, `nombre`, `activo`) + FK `<catalogo>_id` con `nullOnDelete()` o `restrictOnDelete()`. | `naturalezas_juridicas` clasifica a `clientes`; `bancos` clasifica a `pagos`; `tipo_respaldos` clasifica a `respaldos`. |
| **3. Maestro - Detalle** | Una entidad `M` es detallada por `N` entidades subordinadas del mismo tipo. | Tabla detalle con FK `<maestro>_id` + `cascadeOnDelete()` + campo `orden` si aplica. | `naturalezas_juridicas` $\rightarrow$ `requisitos_legales_naturaleza`; `actas` $\rightarrow$ `acta_asistentes`. |
| **4. Composición** | Entidad nueva cuya existencia depende de combinar dos o más entidades (`A` y `C`) y requiere historial o atributos propios. | Tabla puente/compuesta con FKs a ambas entidades + atributos propios (`monto`, `archivo_path`, `estado`, `user_id`). | `documentos_legales_cotizacion` (compone `cotizaciones` + `requisitos_legales_naturaleza`); `cotizacion_tarifa`. |
| **5. Reflexión Simple** | Relación jerárquica o de orden entre registros de la **misma** entidad (ej. padre/hijo). | FK nullable a la misma tabla (ej. `padre_id` $\rightarrow$ `id`, `nullOnDelete()`) para tener condición de parada (`NULL`). | Jerarquía de unidades/sub-espacios o categorías padre. |
| **6. Reflexión Compuesta** | Relación N:M entre registros de la misma entidad que además requiere historial o atributos propios. | Tabla puente con `origen_id` y `destino_id` apuntando a la misma tabla + atributos calificadores. | Dependencias o equivalencias entre requisitos/tarifas. |
| **7. IS A (Generalización / Especialización)** | Una entidad extiende características específicas sin obligar a las demás entidades similares. | Tabla base común + tablas especializadas con FK `1:1` (`unique`) hacia la base, o catálogo de tipo + campos opcionales si la variación es mínima. | `clientes` (Persona Natural vs Institución). |

---

## 2. Reglas Prácticas de los Idioms

1. **Evitar relaciones rígidas innecesarias:** No forzar `NOT NULL` en relaciones opcionales o reflexivas (la opcionalidad permite evolución del sistema y evita entidades ficticias).
2. **Normalización implícita (1FN - 3FN):** Todo atributo repetitivo o lista cerrada debe convertirse en **Clasificación (Catálogo)** o **Maestro-Detalle**, nunca guardarse como texto separado por comas o JSON cuando requiera trazabilidad o archivos individuales.
3. **Rendimiento y navegabilidad práctica:** Siguiendo la reflexión del documento sobre campos calculados en entornos web, se permite almacenar totales consolidados (ej. `monto_total` en `cotizaciones`) siempre que exista una fuente de verdad clara en el detalle para recalcularlos de forma consistente.
4. **Prohibido comparar por texto libre:** Si una entidad apunta a un catálogo (como `requisitos_legales_naturaleza` o `naturalezas_juridicas`), la relación debe hacerse por **FK (`*_id`)**, dejando el texto solo como respaldo histórico si el catálogo cambia en el futuro.

---

## 3. Convenciones Obligatorias de Nombres y Relaciones

### Tablas y Columnas (PostgreSQL + Eloquent)
* **Tablas:** En español, plural y `snake_case` (ej. `requisitos_legales_naturaleza`, `documentos_legales_cotizacion`, `verificaciones_habilitacion`).
* **Tablas pivote puras (N:M sin entidad propia):** Orden alfabético o dominio-dependiente en singular (`cotizacion_pago`, `cotizacion_servicio`). Si tiene entidad/ciclo de vida propio (**Idiom Composición**), usar nombre sustantivo descriptivo.
* **Llaves primarias:** Siempre `$table->id();`.
* **Llaves foráneas:** `<entidad_singular>_id` usando `$table->foreignId('...')->constrained('...')`.
* **Campos de estado / tipo:** `string(30)` en MAYÚSCULAS (`ANTICIPO`, `GARANTIA`, `CARGADO`, `HABILITADO`) con `->index()`.
* **Campos de auditoría:** `user_id` (quien registra) y `timestamps()`.

### Integridad Referencial
* **Dependencia existencial fuerte (Maestro-Detalle):** `->cascadeOnDelete()` (si se borra el maestro, sus detalles dependientes no tienen sentido).
* **Catálogos o referencias históricas (Clasificación / Auditoría):** `->nullOnDelete()` o `->restrictOnDelete()` para nunca perder historial de pagos, facturas o usuarios.

### Índices y Unicidad
* Indexar toda FK y columnas de filtro frecuente (`estado`, `tipo_pago`, `codigo`).
* Usar restricciones `unique()` para códigos de catálogo (`codigo`) o combinaciones únicas (ej. `nro_comprobante` + `banco_id` o `cotizacion_id` + `requisito_legal_id` cuando aplique reemplazo).

---

## 4. Checklist Antes de Crear una Migración

1. ¿Identificaste qué **Idiom** aplica (Catálogo, Maestro-Detalle, Composición, etc.)?
2. ¿Los nombres de tabla, columnas y FKs siguen `snake_case` en español y `<entidad>_id`?
3. ¿Las FKs tienen su acción `onDelete` correcta (`cascadeOnDelete` vs `nullOnDelete`)?
4. ¿El modelo Eloquent tiene `$table`, `$fillable`, `$casts` y sus relaciones (`belongsTo`, `hasMany`) declaradas en ambos sentidos?
5. ¿Existe un `Seeder` idempotente (`updateOrCreate`) si la tabla es un **Catálogo** o **Maestro-Detalle** base?
