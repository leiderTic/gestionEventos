# Reglas de Arquitectura Modular, Alta Cohesión y Bajo Acoplamiento (CFCHM)

En este proyecto (CFCHM Laravel + Vue 3), rige de forma permanente e inviolable la arquitectura modular limpia:

1. **Modularidad Estricta:**
   - Todo módulo nuevo o refactorizado debe separarse por dominios en backend y frontend.
   - Prohibido crear archivos monolíticos con múltiples responsabilidades cruzadas.

2. **Alta Cohesión (Responsabilidad Única y Cero Fragmentación Innecesaria):**
   - **Backend:** Los controladores (`*Controller.php`) deben ser delgados (Slim Controllers). Solo validan la petición HTTP, delegan y responden JSON. Cero mezcla de dominios.
   - **PROHIBIDO crear controladores fragmentados innecesarios:** Jamás generar un micro-controlador o controlador aislado por cada función puntual (ej: prohibido crear `DisponibilidadController.php`, `OcupacionController.php`). Toda consulta, endpoint o lógica especializada de una entidad debe pertenecer y residir en su **controlador de dominio correspondiente** (`EspacioController.php`, `ServicioController.php`, etc.).
   - **Frontend:** Las vistas (`src/views/admin/<dominio>/`) solo orquestan la página y su estado macro. Los modales y formularios se extraen a componentes atómicos en `src/components/<dominio>/`. Prohibido fragmentar los servicios de red (`src/services/<dominio>.services.js`) en micro-archivos por acción individual.

3. **Bajo Acoplamiento (Contratos Limpios):**
   - **Capa de Red:** PROHIBIDO llamar a `axios` o `fetch` dentro de vistas o componentes `.vue`. Toda llamada a la API debe vivir en `src/services/<dominio>.services.js`.
   - **Flujo Unidireccional:** Comunicación padre-hijo estrictamente mediante **Props Down, Events Up** (`emits`). Jamás mutar `props` directamente en el hijo.
   - **Permisos:** Enrutamiento seguro en `routes/api.php` mediante middlewares de Spatie (`permission:*`).

4. **Referencia de Skill:**
   - Para detalles, patrones de implementación y checklist de verificación, consulta la skill:
     `.agents/skills/arquitectura-modular-cfchm/SKILL.md`
