# Plan de orquestación — Jornada 4

## Objetivo de la jornada

Auditar **calidad y seguridad**, corregir **defectos demostrados**, mejorar **verificaciones automáticas** y **modernizar el cliente HTTP**, conservando las funcionalidades existentes (Inicio, Unidades, Responsables, Solicitudes).

## Punto de partida verificado (29 dic 2026)

| Elemento                              | Valor                                                                                                                      |
| ------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| Carpeta canónica                      | `C:/Proyectos/Cursor-ia/proyecto1`                                                                                         |
| Rama `HEAD`                           | `main` (tracking `origin/main`)                                                                                            |
| Base git                              | Etiqueta `j4-base` (mismo commit que integración j3; ver `docs/integracion-j3.md`)                                         |
| Árbol de trabajo                      | Modificaciones locales previas: `docs/continuidad.md`, `proyecto.zip`; sin seguimiento: `docs/.preparacion-j3-local.patch` |
| Suite documentada en `continuidad.md` | 124 Pest, 33 Node, `composer ci:check` verde en línea base                                                                 |

**Fuera de alcance j4:** repetir integración Responsables, checkout de `j4-base` como trabajo activo, worktrees históricos `j3/*`.

## Roles y capacidades

| Rol               | Identificador               | Capacidades                                                                                 | Herramienta de delegación                                                 |
| ----------------- | --------------------------- | ------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------- |
| **Orquestador**   | conversación con el usuario | Prioriza, serializa escritores, auditorías sobre revisión estable, único que decide commits | —                                                                         |
| **Implementador** | `j4-implementador`          | Comandos, código, pruebas automatizadas                                                     | Task `generalPurpose` + prompt del agente; modelo `composer-2.5`          |
| **Auditor**       | `j4-auditor`                | Lectura, hallazgos, pendientes; **no** escribe                                              | Task `generalPurpose` con restricción solo lectura; modelo `composer-2.5` |
| **Documentador**  | `j4-documentador`           | `docs/**`, mini-specs, continuidad                                                          | Task `generalPurpose`; modelo `composer-2.5`                              |

Definiciones persistentes: `.cursor/agents/j4-*.md` (local, gitignored). Espejo versionable: [`especialistas/`](especialistas/README.md).

### Modelos (política clase j4)

| Actor                       | Slug Task                     | Notas                                                                                                                             |
| --------------------------- | ----------------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| Orquestador (sesión actual) | _(sesión padre Composer 2.5)_ | El usuario fijó solo Composer 2.5 en j4                                                                                           |
| Subagentes delegados        | `composer-2.5`                | Parámetro `model` explícito en Tool Task                                                                                          |
| Agentes `.cursor/agents/`   | —                             | El formato de subagente **no** incluye campo `model` en frontmatter; el orquestador debe fijar `composer-2.5` al delegar vía Task |

**Limitación:** no existe subagente nativo `Implementador`/`Auditor`/`Documentador`; se mapean a Task + prompts de proyecto (`j4-*`).

## Reglas de coordinación

1. **Un solo escritor activo** a la vez (Implementador o Documentador en su ámbito).
2. **Auditorías** solo sobre una revisión estable (sin cambios concurrentes del Implementador).
3. **Commits:** solo el orquestador, tras verificación acordada.
4. **Prohibido:** paquetes nuevos, secretos, migraciones destructivas, push/merge/deploy, eliminar worktrees.
5. **No** afirmar pruebas ejecutadas sin salida real.

## Flujo de trabajo propuesto (sin codificar aún)

```mermaid
flowchart TD
  O[Orquestador]
  A[Auditor: inventario / re-auditoría]
  P[Priorizar P1..Pn]
  I[Implementador: hito acotado]
  V[Verificación CI / pruebas]
  D[Documentador: continuidad e informe]
  O --> A
  A --> P
  P --> I
  I --> V
  V --> D
  D --> O
```

### Backlog inicial (auditoría de arranque)

Pendientes identificados por el Auditor en la prueba de delegación — ver [`informe-auditor-inicial.md`](informe-auditor-inicial.md):

| Id  | Tema                                                                           | Rol sugerido siguiente                                 |
| --- | ------------------------------------------------------------------------------ | ------------------------------------------------------ |
| P1  | Paridad pruebas seguridad API (origen/CORS/LIKE) en responsables y solicitudes | Implementador (pruebas)                                |
| P2  | Cliente HTTP compartido (`requestUnidades` → módulo común)                     | Implementador (frontend) + Documentador (arquitectura) |
| P3  | Tests throttle 120/min (429) en tres grupos API                                | Implementador (pruebas)                                |

Orden sugerido para minimizar conflictos: **P2** (refactor cliente) o **P1/P3** (solo tests) primero según acuerdo con el usuario; P1 y P3 pueden ir en un mismo hito de pruebas.

## Entregables documentales j4

- Este plan y [`estado-orquestacion.md`](estado-orquestacion.md)
- Informes de auditoría e integración por hito
- Actualización de `docs/continuidad.md` al cerrar incrementos (vía Documentador)

## Mini-specs vigentes (lectura obligatoria antes de codificar)

- `docs/especificaciones/mini-spec-unidades.md`
- `docs/especificaciones/mini-spec-responsables.md`
- `docs/especificaciones/mini-spec-solicitudes.md`
- `docs/especificaciones/mini-spec-ui.md`, `mini-spec-navegacion.md`, `mini-spec-confirmaciones.md`

Pendiente manual heredado: aceptación UI A1–A12 e IUS6 (`docs/continuidad.md`).
