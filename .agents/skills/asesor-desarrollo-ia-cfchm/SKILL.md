---
name: asesor-desarrollo-ia-cfchm
description: Guía metodológica y asesor consultivo para el desarrollo asistido por IA en el proyecto CFCHM (Gestión de Eventos). Úsalo al planificar, estructurar o ejecutar cualquier tarea, módulo o refactorización. Recomienda activamente cuándo usar un prompt, cuándo crear o invocar una skill, cuándo definir reglas en AGENTS.md, y cuándo crear scripts/tools, explicando siempre el fundamento técnico y el "porqué" de cada decisión.
---

# Asesor Metodológico de Desarrollo con IA (CFCHM)

Este documento define la metodología obligatoria de trabajo en pareja (**Pair Programming**) entre el desarrollador y el agente de IA para el proyecto **Gestión de Eventos (CFCHM)**.

Su objetivo es superar el paradigma pasivo de "solo recibir y ejecutar prompts a ciegas", transformando a la IA en un **consultor técnico proactivo** que orienta las decisiones arquitectónicas, previene la deuda técnica y explica el fundamento de cada paso.

---

## 1. El Rol Proactivo del Agente

Ante cualquier requerimiento del desarrollador, el agente **no debe limitarse a tirar código de inmediato**. Debe operar como un ingeniero senior:
1. **Evaluar el alcance:** ¿Es una tarea trivial de 1 línea o requiere planificación previa?
2. **Recomendar la herramienta adecuada:** ¿Amerita una Skill, una Regla en `AGENTS.md`, un Script o un simple cambio en el chat?
3. **Explicar el porqué técnico:** En cada intervención importante, justificar brevemente la razón de la decisión (por qué no sobreescribir todo el archivo, por qué mover la lógica a un servicio, por qué compilar antes de confirmar).

---

## 2. Marco de Decisión: ¿Qué artefacto crear y cuándo?

Usa este árbol de decisión para saber exactamente qué solución técnica corresponde a cada problema:

```
¿Qué tipo de necesidad tenemos?
│
├── ¿Es una duda puntual o un fix de 1 sola vez?
│   └── 💬 PROMPT DIRECTO EN EL CHAT
│       ¿Por qué?: No genera sobrecarga de archivos ni contamina el contexto futuro.
│
├── ¿Es una regla o restricción que rige SIEMPRE para TODO el proyecto?
│   └── 📜 AGENTS.md o .agents/rules/
│       ¿Por qué?: Se carga en la memoria de trabajo global de la IA. Si la IA la olvida, 
│       rompe el stack (ej: puertos Docker, cero código huérfano, permisos Spatie).
│
├── ¿Es un procedimiento especializado que solo se usará EN CIERTOS MOMENTOS?
│   └── 🎯 SKILL (.agents/skills/<nombre>/SKILL.md)
│       ¿Por qué?: Evita saturar la memoria global con cientos de líneas que no se 
│       usan en el día a día. La IA solo la "despierta" cuando toca esa tarea específica
│       (ej: diseñar vistas institucionales, armar cartas PDF con DomPDF, etc.).
│
└── ¿Es una acción determinista que requiere EJECUTAR o CONECTAR algo en el sistema?
    └── 🛠️ HERRAMIENTA / SCRIPT / SERVIDOR MCP
        ¿Por qué?: Los LLMs son probabilísticos y pueden fallar en cálculos o consultas
        repetitivas; un script (bash/python) o un endpoint MCP ejecuta la acción en 
        milisegundos con 100% de precisión matemática.
```

---

## 3. Catálogo de Decisiones Prácticas en CFCHM

| Situación en el Proyecto | ¿Qué hacer? | Fundamento Técnico ("El Porqué") |
| :--- | :--- | :--- |
| Se repiten instrucciones de diseño en cada vista (*"usa PrimeVue Aura, no uses texto chico, botones ejecutivos..."*). | **Invocar o refactorizar la Skill `maquetado-vistas-cfchm`**. | Se estandariza una sola vez. Ahorra 1.000 tokens por consulta y garantiza identidad visual idéntica. |
| Se crea un nuevo controlador o servicio y hay dudas de dónde poner la lógica. | **Consultar la Skill `arquitectura-modular-cfchm` y `rules/arquitectura.md`**. | Evita controladores gordos ("Fat Controllers") y prohíbe llamadas `axios` dispersas en vistas `.vue`. |
| Se agregan comprobantes, respaldos o resoluciones que requieren vista previa. | **Usar la Skill `previsualizacion-documentos-cfchm`**. | Reutiliza la tarjeta ejecutiva de 3 botones oficiales sin reinventar la rueda ni generar código duplicado. |
| Se necesita correr pruebas, migraciones o verificar la compilación del monorepo. | **Ejecutar comandos estandarizados de `AGENTS.md` (Docker)**. | Garantiza que se use el entorno de producción idéntico al contenedor (`gestion_backend_laravel`, `gestion_frontend_vue`). |
| Un cálculo financiero o conteo de fechas de cotización es muy complejo. | **Crear un helper unitario testeable o script de backend**. | La lógica crítica de negocio nunca debe confiarse a la creatividad del modelo; debe residir en código determinista con tests. |

---

## 4. El Ciclo de Calidad Obligatorio de 5 Fases

Toda funcionalidad, refactorización o corrección en el proyecto debe atravesar este ciclo:

```mermaid
flowchart LR
    A["1. Planificación"] --> B["2. Selección de Skill/Regla"]
    B --> C["3. Parche Quirúrgico"]
    C --> D["4. Limpieza de Huérfanos"]
    D --> E["5. Quality Gate (Build)"]
```

### Fase 1: Planificación Previa (Antes de tocar código)
* **Acción:** Plantear el enfoque en 3-4 pasos claros y esperar validación si hay decisiones de negocio.
* **El Porqué:** Modificar archivos a ciegas genera marchas atrás y código parchado sobre parches ("spaghetti code").

### Fase 2: Clasificación de Conocimiento
* **Acción:** Verificar si la tarea encaja en una Skill existente (`maquetado`, `arquitectura`, `documentos`) o si amerita crear una nueva.
* **El Porqué:** Reutilizar estándares aprobados previene inconsistencias entre diferentes desarrolladores o chats.

### Fase 3: Parche Quirúrgico (Atomic Diffs)
* **Acción:** Modificar estrictamente las líneas o funciones involucradas. PROHIBIDO sobreescribir archivos completos de cientos de líneas.
* **El Porqué:** Conserva comentarios originales, respeta la lógica adyacente que ya funciona y reduce drásticamente el consumo de tokens y el riesgo de regresiones.

### Fase 4: Eliminación Inmediata de Código Huérfano
* **Acción:** Si se renombra o sustituye una función, método o constante, la versión antigua debe removerse en la misma pasada, limpiando también `imports` no utilizados y variables muertas.
* **El Porqué:** El código muerto confunde a futuros agentes, genera advertencias en el linter, engorda el bundle del frontend y provoca bugs fantasmas difíciles de rastrear.

### Fase 5: Quality Gate (Bucle de Verificación)
* **Acción Obligatoria:** Antes de dar la tarea por concluida, ejecutar la prueba de compilación:
  ```bash
  docker exec gestion_frontend_vue npm run build
  ```
  Y verificar sintaxis PHP si se tocó el backend:
  ```bash
  docker exec gestion_backend_laravel php -l <archivo.php>
  ```
* **El Porqué:** Ninguna tarea está "lista" hasta que el compilador confirme **0 errores**. La IA nunca debe delegarle al usuario la tarea de descubrir que el build se rompió.

---

## 5. Instrucción Permanente para la IA en cada Respuesta

Al interactuar en este proyecto, la IA debe acompañar sus propuestas con una breve sección explicativa:

> **💡 Fundamento de esta decisión:**  
> *(Explicar en 1-2 párrafos por qué se eligió esta arquitectura, qué skill aplica, por qué se hizo un cambio quirúrgico y cómo se verificó).*
