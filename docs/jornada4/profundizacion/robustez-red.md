# Informe — robustez red y concurrencia (Unidades)

**Fecha:** 2026-12-29  
**Norma:** [`mini-spec-robustez-red.md`](mini-spec-robustez-red.md) (criterios **R1–R7**)  
**Alcance auditor (este hito):** `UnidadesPanel.vue` — carga de listado y flujo **crear** (guardar alta).  
**Fuera del hito (sin cambio):** `SelectorUnidades.vue`, `ResponsablesPanel`, `SolicitudesPanel`, `SolicitudDetalle`, selectores embebidos restantes.

---

## Escenario

Tras el cierre de jornada 4 el cliente HTTP ya normalizaba `ok`, `kind` y mensajes (`httpClient.js`, calidad j4), y `UnidadesPanel` ya ramificaba `!resultado.ok` en operaciones de formulario. Quedaba el hueco de **concurrencia en lecturas de listado** (**R1**, **R2**): búsquedas, filtros o paginación rápidos podían dejar filas o errores de una consulta **anterior** si dos `listarUnidades` se solapaban. El mini-spec de profundización exige además evidencia **L1 / L2 / F1 / F2** sin escrituras reales en SQLite.

Evaluación acotada al mantenedor de unidades:

| ID     | Criterio / caso mini-spec                                                        | Foco en `UnidadesPanel`                       |
| ------ | -------------------------------------------------------------------------------- | --------------------------------------------- |
| **E1** | **R1**, **L1** — dos lecturas; gana la consulta reciente                         | Listado (búsqueda, filtro, página)            |
| **E2** | **R1**, **R2**, **L1b** — abort no revive error ni deja `cargando`               | Listado tras nueva carga que cancela la lenta |
| **E3** | **R3**, **F1** — fallo de guardado conserva campos                               | Crear / editar (crear verificado en alcance)  |
| **E4** | **R4** — sin éxito ni cierre de formulario si `ok: false`                        | Crear                                         |
| **E5** | **R5**, **F2** — un solo envío; sin retry automático                             | Crear                                         |
| **E6** | **R2**, **R6**, **R7** — `guardando` liberado; reintento manual; mensaje español | Crear                                         |

---

## Evidencia inicial

| ID                   | Hallazgo                                                                                                                                                                                                                                                                                                                                                         | Fuente / nota                                                                                                                                             |
| -------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **E1–E2**            | **Carrera en listado confirmada** en revisión del panel: `cargarListado()` invocaba `listarUnidades` sin versión de consulta ni cancelación; la promesa que terminaba última podía aplicar datos obsoletos. `listarUnidades` no reenviaba `AbortSignal` a `fetch`. Un `AbortError` podía clasificarse como `connection` en lugar de descartarse en concurrencia. | Lectura de `UnidadesPanel.vue` / `unidadesApi.js` previa al hito; checklist **R1** pendiente en [`mini-spec-robustez-red.md`](mini-spec-robustez-red.md). |
| **E3–E6**            | **Formulario ya conforme** con mini-spec UI y confirmaciones: `guardar()` usa `if (!resultado.ok)` antes de éxito o cierre; asigna `erroresCampo` en 422; registra `reintento` manual; no hay segundo `POST` automático.                                                                                                                                         | [`revision-correcciones.md`](../revision-correcciones.md) (paneles y `protocol`); `UnidadesPanel.vue` (`guardar`, ~L195–217).                             |
| **Regresión previa** | Línea base documentada: Pest **124**, Node **34** en `composer ci:check`.                                                                                                                                                                                                                                                                                        | [`informe-auditoria.md`](../informe-auditoria.md), [`resultado-ci.md`](../resultado-ci.md).                                                               |
| **Otros paneles**    | `SelectorUnidades` sigue con `cargar()` secuencial sin `signal` ni control de generación (riesgo **R1** local al selector, fuera de este incremento).                                                                                                                                                                                                            | `SelectorUnidades.vue` L38–46.                                                                                                                            |

---

## Corrección

| ID        | Cambio                                                                                                                                                                                                                                                                                                                             |
| --------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **E1–E2** | Nuevo módulo [`src/lib/cargaListado.js`](../../../src/lib/cargaListado.js): `crearControlCargaListado()` — incremento de generación, `AbortController` que aborta la petición anterior, descarte de resultados si `gen !== generation`, ignorar `kind: 'aborted'`, y `onFinally` solo para la generación vigente (**R1**, **R2**). |
| **E1–E2** | [`UnidadesPanel.vue`](../../../src/components/UnidadesPanel.vue): `cargarListado()` delega en `controlListado.ejecutar` con hooks `cargando` / `errorListado` / filas.                                                                                                                                                             |
| **E1–E2** | [`unidadesApi.js`](../../../src/services/unidadesApi.js): `listarUnidades(..., { signal })` → `requestJson(..., { signal })`.                                                                                                                                                                                                      |
| **E1–E2** | [`httpClient.js`](../../../src/services/httpClient.js): captura `AbortError` → `{ ok: false, kind: 'aborted', message: '' }` (no `connection`).                                                                                                                                                                                    |
| **E3–E6** | Sin diff funcional en formulario; evidencia reforzada con prueba de patrón **F1–F2** (véase resultado).                                                                                                                                                                                                                            |
| **Tests** | [`tests/Unit/test-cargaListado.test.mjs`](../../../tests/Unit/test-cargaListado.test.mjs): **L1**, **L1b**, **F1–F2** (patrón guardar). [`tests/Unit/test-httpClient.test.mjs`](../../../tests/Unit/test-httpClient.test.mjs): `aborted`, HTTP 500/429, reenvío de `signal` en `listarUnidades`.                                   |

No se añadieron paquetes npm ni se alteraron rutas API, Form Requests ni SQLite de laboratorio (`AGENTS.md`).

---

## Resultado

### Pruebas automatizadas (evidencia en árbol principal, 2026-12-29)

| Comando                             | Salida observada                                                                                                           |
| ----------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| `node --test tests/Unit/*.test.mjs` | **40** tests, **0** fallos (incluye 3 en `test-cargaListado.test.mjs`, 3 nuevos/reforzados en `test-httpClient.test.mjs`). |
| `php artisan test`                  | Pest **124** tests, **124** pasados (**821** aserciones).                                                                  |

### Cierre por escenario

| ID     | Estado                                           | Evidencia                                                                             |
| ------ | ------------------------------------------------ | ------------------------------------------------------------------------------------- |
| **E1** | Cerrado en listado Unidades + prueba **L1**      | Aserciones: filas de consulta reciente (`NUEVA`), `cargando === false`.               |
| **E2** | Cerrado en listado + **L1b** + `kind: 'aborted'` | Petición lenta abortada no vacía filas ni fija `errorListado` tras consulta ganadora. |
| **E3** | Cerrado (sin cambio de panel) + **F1** en patrón | Tras fallo HTTP simulado, valores de formulario intactos en test de patrón.           |
| **E4** | Cerrado (sin cambio de panel) + **F1**           | Sin `mensajeExito` ni cierre de formulario en primer intento fallido.                 |
| **E5** | Cerrado + **F2**                                 | Una llamada en primer guardado; segunda solo tras `reintento()` manual.               |
| **E6** | Cerrado en código panel + **F1–F2**              | `guardando` en `false` tras error; `reintento` función; mensaje de error visible.     |

### Regresión

Conteos acordados para este hito: **124** Pest + **40** Node (antes **34** Node; delta acorde a archivos `test-cargaListado` y ampliación `test-httpClient`).

### Pendiente

| Ítem                                 | Nota                                                                                                                   |
| ------------------------------------ | ---------------------------------------------------------------------------------------------------------------------- |
| **Verificación visual en navegador** | No ejecutada en este informe (latencia percibida, reintento en UI, textos **R7**).                                     |
| **R1 en otros listados**             | Responsables, solicitudes, `SelectorUnidades` / `SelectorResponsables` sin `cargaListado.js`.                          |
| **Checklist mini-spec**              | Criterios **R1–R7** a nivel laboratorio completo siguen parcialmente abiertos en la tabla de aceptación del mini-spec. |

---

## Limitaciones

- **Alcance del incremento:** solo el listado de `UnidadesPanel`; no extiende serialización a selectores ni a otros mantenedores.
- **Pruebas Node:** validan el helper `cargaListado`, el cliente HTTP y un **patrón** F1–F2 isomórfico a `guardar()`; no montan Vue ni simulan el DOM del panel.
- **Pest 124:** confirma regresión backend y contratos API existentes; no sustituye prueba de carrera en UI.
- **Navegador:** escenarios **L2** (fetch rechazado → mensaje español y botón reintento en pantalla) quedan para pasada manual o informe posterior con capturas.
- **Datos:** laboratorio con SQLite ficticio; sin throttling 429 real ni caos de red en producción (explícitamente fuera de alcance en mini-spec).
- **Auditoría independiente:** este documento registra hechos de implementación y salidas de comandos citadas; no sustituye fila **ACEPTADO** en un `revision-*.md` dedicado si el orquestador la exige.

## Trazabilidad

- Especificación: [`mini-spec-robustez-red.md`](mini-spec-robustez-red.md)
- Carpeta profundización: [`README.md`](README.md)
- Estado orquestación (mini-spec aún marcado pendiente en tabla global): [`../estado-orquestacion.md`](../estado-orquestacion.md)
