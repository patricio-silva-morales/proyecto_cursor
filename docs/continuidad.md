# Continuidad

Punto de retoma del laboratorio. Reglas globales en [`AGENTS.md`](../AGENTS.md). Detalle técnico en [`arquitectura.md`](arquitectura.md) y `diseno.md`.

## Jornada 4 (línea base actual)

- **Repositorio canónico:** carpeta `proyecto1`, rama de trabajo **`j4/calidad-modernizacion`** (integración pendiente de merge a **`main`** por el orquestador).
- **Origen de la base:** etiqueta git **`j4-base`** (commit `6fc8203`, mismo que `j3-integrado-main`); ver [`integracion-j3.md`](integracion-j3.md).
- **Incrementos j4 cerrados en rama:** calidad cliente HTTP (`kind: 'protocol'`, commit `648e0f3`), CI con Node en `ci:check` (`9bc0cca`), modernización `httpClient.requestJson` (`75b1f75`).
- **Alcance funcional:** Inicio, Unidades, **Responsables**, Solicitudes (sin cambio de contratos API en j4).
- **Documentación j4:** [`jornada4/informe-auditoria.md`](jornada4/informe-auditoria.md) (cierre), [`jornada4/estado-orquestacion.md`](jornada4/estado-orquestacion.md) (bitácora).

## Base experimental

SQLite **`database/jornada3.sqlite`**. Esquema: unidades, responsables, solicitudes (`responsables`, `solicitudes.responsable_id`).

- Esquema: `php artisan migrate` (sin `migrate:fresh` ni borrar datos de laboratorio).
- Datos ficticios: `php artisan db:seed` (`LaboratorioSeeder`) — manual.

## Funcionalidades terminadas (jornada 3 + j4 en rama de trabajo)

- **Inicio** (`/`): acceso a unidades y solicitudes; sin enlace directo a responsables.
- **Unidades** (`/unidades`): catálogo según `mini-spec-unidades.md`.
- **Responsables** (`/responsables`): catálogo y activar/desactivar (`mini-spec-responsables.md`).
- **Solicitudes** (`/solicitudes`, detalle): filtro y columna responsable, `PATCH …/responsable` (`mini-spec-solicitudes.md`).
- **Navegación:** Inicio → Unidades → Responsables → Solicitudes; `confirmacion.js` incluye `/responsables`.
- **Cliente HTTP (j4):** transporte en `src/services/httpClient.js`; dominio en APIs por módulo; ver `mini-spec-calidad-j4.md` y `mini-spec-modernizacion-http-j4.md`.
- **Seguridad de laboratorio:** CORS, throttle en tres APIs, origen en mutaciones (con mutaciones sin `Origin` permitidas — SEC-02), escape de `q`. Sin login.

## Contratos API

Mini-specs en `especificaciones/` (j4: `mini-spec-calidad-j4.md`, `mini-spec-ci-j4.md`, `mini-spec-modernizacion-http-j4.md`).

- **Unidades:** `/api/unidades`
- **Responsables:** `/api/responsables`; asignación `PATCH /api/solicitudes/{id}/responsable`; reglas en [`reglas-asignacion.md`](reglas-asignacion.md)
- **Solicitudes:** listado con `estado` y `responsable`; listados inválidos → **422**; recurso inexistente en URL → **404**

## Pruebas (rama `j4/calidad-modernizacion`, verificado local Bloques 9/11)

- SQLite en memoria en automatizados (`phpunit.xml`, `force="true"`).
- `php artisan test`: **124/124**
- `node --test tests/Unit/*.test.mjs`: **34/34**
- **`composer ci:check`:** comando único de verificación — incluye lint front, `vue-tsc`, PHPStan, Pint, Pest y la suite Node anterior (ver `mini-spec-ci-j4.md`).
- Planes: `pruebas/test-unidades.md`, `test-solicitudes.md`, `test-inicio.md`, `test-responsables.md`
- **Pendiente:** GitHub Actions remoto tras push/PR (j4 sin push); aceptación UI **A11** exhaustiva, **Shift+Tab**, parciales A3/A9 documentados en [`jornada4/aceptacion-ui.md`](jornada4/aceptacion-ui.md).

## Histórico multiagente

- J3: [`preparacion-j3.md`](preparacion-j3.md), [`comparacion-jornada3.md`](comparacion-jornada3.md), [`plan-multiagente.md`](plan-multiagente.md).
- J4: [`jornada4/`](jornada4/).

## Arranque

Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`

Verificación: `composer ci:check` (Pest 124 + Node 34)

Aplicación: `http://127.0.0.1:8000/` — `/unidades`, `/responsables`, `/solicitudes`
