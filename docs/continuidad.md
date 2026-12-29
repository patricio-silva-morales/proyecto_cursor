# Continuidad

Punto de retoma del laboratorio. Reglas globales en [`AGENTS.md`](../AGENTS.md). Detalle técnico en [`arquitectura.md`](arquitectura.md) y `diseno.md`.

**Última actualización:** 2026-12-29 — profundización j4 (P1–P3) en working tree; **sin commit** salvo indicación del orquestador.

## Jornada 4 (línea base actual)

- **Repositorio canónico:** carpeta `proyecto1`, rama **`j4/calidad-modernizacion`** (merge a **`main`** pendiente del orquestador).
- **HEAD commiteado:** `f252206` (ajuste bitácora tras `9d2cb42`).
- **Origen de la base:** etiqueta **`j4-base`** (commit `6fc8203`); ver [`integracion-j3.md`](integracion-j3.md).
- **Incrementos j4 ya en git:** protocol `kind: 'protocol'` (`648e0f3`), CI Node en `ci:check` (`9bc0cca`), `httpClient.requestJson` (`75b1f75`), cierre documental (`9d2cb42`, `f252206`).
- **Alcance funcional:** Inicio, Unidades, Responsables, Solicitudes (contratos API sin cambio en j4).
- **Documentación j4:** [`jornada4/informe-auditoria.md`](jornada4/informe-auditoria.md), [`jornada4/estado-orquestacion.md`](jornada4/estado-orquestacion.md).

## Profundización (post Bloque 12)

Informes en [`jornada4/profundizacion/`](jornada4/profundizacion/). Modo: un rol activo; Composer 2.5 en subagentes; sin push por defecto.

| Actividad                                     | Informe                                                                                                                                                                                    | Código / pruebas                                                                                                                                                             | Auditoría                                     |
| --------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------- |
| Detección de errores por mutaciones           | [`calidad-pruebas.md`](jornada4/profundizacion/calidad-pruebas.md)                                                                                                                         | Refuerzo **A6** (`assertJsonPath` mensaje solicitud cerrada) en `tests/Feature/test-ResponsableApiTest.php`                                                                  | ACEPTADO                                      |
| Robustez listados/formularios ante red        | [`robustez-red.md`](jornada4/profundizacion/robustez-red.md) + [`mini-spec-robustez-red.md`](jornada4/profundizacion/mini-spec-robustez-red.md)                                            | `src/lib/cargaListado.js`, `UnidadesPanel` + `signal` en `listarUnidades`, `kind: 'aborted'` en `httpClient`; tests `test-cargaListado.test.mjs`, `test-httpClient.test.mjs` | ACEPTADO (núcleo); UI navegador **pendiente** |
| Arquitectura transiciones Solicitudes         | [`arquitectura-transiciones.md`](jornada4/profundizacion/arquitectura-transiciones.md), [`resultado-transiciones-refactor.md`](jornada4/profundizacion/resultado-transiciones-refactor.md) | `TransicionarEstadoSolicitud`; `updateEstado` delega; Pest **ST1**                                                                                                           | Implementado; informe P3                      |
| Coherencia contratos Responsables↔Solicitudes | [`coherencia-contratos.md`](jornada4/profundizacion/coherencia-contratos.md)                                                                                                               | Solo análisis (asignación + listado filtrado); sin cambio de código                                                                                                          | P4 — detener para revisión                    |

**Working tree (sin commit al retomar):**

- Código: `app/Actions/TransicionarEstadoSolicitud.php`, `SolicitudController.php`; además P1/P2 (`cargaListado`, `UnidadesPanel`, `httpClient`, `unidadesApi`)
- Tests: `test-SolicitudApiTest.php` (**ST1**), `test-cargaListado.test.mjs`, `test-httpClient.test.mjs`, `test-ResponsableApiTest.php` (A6 — commits separados recomendados por tema)
- Docs: carpeta `docs/jornada4/profundizacion/*` (incl. P3 transiciones), cambios en `estado-orquestacion.md`
- Ignorar para commits: `docs/.preparacion-j3-local.patch` (untracked local)

**Worktree desechable (opcional eliminar):** `C:/Proyectos/Cursor-ia/proyecto1-eval-mutaciones` @ `f252206` (evaluación mutaciones E1–E4). No borrar worktrees `j3/*` históricos.

**Al retomar — sugerido (orquestador):**

1. Commits en orden lógico: (a) A6 + `calidad-pruebas.md`; (b) robustez red código + tests + informes; (c) `continuidad.md` / bitácora si no van en (b).
2. Opcional: extender `crearControlCargaListado` a `ResponsablesPanel`, `SolicitudesPanel`, `SelectorUnidades` (misma carrera documentada en `robustez-red.md`).
3. Aceptación UI en navegador: US3 / recuperación en `/unidades` (complemento a pruebas Node).
4. Merge `j4/calidad-modernizacion` → `main`, push y archivo de run GA (`mini-spec-ci-j4.md`).

## Base experimental

SQLite **`database/jornada3.sqlite`**. Esquema: unidades, responsables, solicitudes.

- Esquema: `php artisan migrate` (sin `migrate:fresh` ni borrar datos de laboratorio).
- Datos ficticios: `php artisan db:seed` (`LaboratorioSeeder`) — manual.

## Funcionalidades terminadas (j3 + j4 en rama)

- **Inicio** (`/`): acceso a unidades y solicitudes; sin enlace directo a responsables.
- **Unidades** (`/unidades`): catálogo según `mini-spec-unidades.md`; listado con control de carreras **solo en UnidadesPanel** (profundización).
- **Responsables** (`/responsables`): catálogo y activar/desactivar (`mini-spec-responsables.md`).
- **Solicitudes** (`/solicitudes`, detalle): filtro y columna responsable, `PATCH …/responsable` (`mini-spec-solicitudes.md`).
- **Navegación:** Inicio → Unidades → Responsables → Solicitudes; `confirmacion.js` incluye `/responsables`.
- **Cliente HTTP:** `src/services/httpClient.js` (`validation`, `http`, `connection`, `protocol`, **`aborted`** tras profundización); dominio en `*Api.js`; ver `mini-spec-calidad-j4.md` y `mini-spec-modernizacion-http-j4.md`.
- **Concurrencia listados (parcial):** `src/lib/cargaListado.js` — `AbortController` + generación; ver `mini-spec-robustez-red.md`.
- **Seguridad de laboratorio:** CORS, throttle, origen en mutaciones (SEC-02), escape de `q`. Sin login.

## Contratos API

Mini-specs en `especificaciones/` (j4: calidad, CI, modernización HTTP).

- **Unidades:** `/api/unidades`
- **Responsables:** `/api/responsables`; asignación `PATCH /api/solicitudes/{id}/responsable`; reglas en [`reglas-asignacion.md`](reglas-asignacion.md)
- **Solicitudes:** listado con `estado` y `responsable`; listados inválidos → **422**; recurso inexistente en URL → **404**

## Pruebas

- SQLite en memoria en automatizados (`phpunit.xml`, `force="true"`).
- **`composer ci:check`:** lint front, `vue-tsc`, PHPStan, Pint, Pest, `node --test tests/Unit/*.test.mjs` (`mini-spec-ci-j4.md`).
- **Verificado local 2026-12-29 (working tree profundización + P3):** Pest **125/125**, Node **40/40**.
- Planes: `pruebas/test-unidades.md`, `test-solicitudes.md`, `test-inicio.md`, `test-responsables.md`
- **Pendiente:** GitHub Actions remoto tras push/PR; aceptación UI **A11**, **Shift+Tab**, parciales en [`jornada4/aceptacion-ui.md`](jornada4/aceptacion-ui.md).

## Histórico multiagente

- J3: [`preparacion-j3.md`](preparacion-j3.md), [`comparacion-jornada3.md`](comparacion-jornada3.md), [`plan-multiagente.md`](plan-multiagente.md).
- J4: [`jornada4/`](jornada4/).

## Arranque

Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`

Verificación: `composer ci:check` (Pest 125 + Node 40 en estado actual)

Aplicación: `http://127.0.0.1:8000/` — `/unidades`, `/responsables`, `/solicitudes`
