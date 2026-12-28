# Continuidad

Punto de retoma del laboratorio. Reglas globales en [`AGENTS.md`](../contexto-j3/AGENTS.md). Detalle técnico en `arquitectura.md` y `diseno.md`.

## Jornada 4 (línea base actual)

- **Repositorio canónico:** carpeta `proyecto1`, rama **`main`**.
- **Origen de la base:** integración de `j3/integracion` registrada en [`integracion-j3.md`](integracion-j3.md); etiqueta git **`j4-base`** (mismo commit que `j3-integrado-main`).
- **Alcance heredado:** Inicio, Unidades, **Responsables**, Solicitudes (asignación, filtros, menú de cuatro módulos).
- **Siguiente incremento:** definir mini-spec y plan en `contexto-j3/` o `docs/` antes de codificar; mantener monolito Laravel + Inertia + API JSON según [`AGENTS.md`](../contexto-j3/AGENTS.md).

## Base experimental

SQLite **`database/jornada3.sqlite`**. Esquema: unidades, responsables, solicitudes (`responsables`, `solicitudes.responsable_id`).

- Esquema: `php artisan migrate` (sin `migrate:fresh` ni borrar datos de laboratorio).
- Datos ficticios: `php artisan db:seed` (`LaboratorioSeeder`) — manual.

## Funcionalidades terminadas (jornada 3 cerrada en `main`)

- **Inicio** (`/`): acceso a unidades y solicitudes; sin enlace directo a responsables.
- **Unidades** (`/unidades`): catálogo según `mini-spec-unidades.md`.
- **Responsables** (`/responsables`): catálogo y activar/desactivar (`mini-spec-responsables.md`).
- **Solicitudes** (`/solicitudes`, detalle): filtro y columna responsable, `PATCH …/responsable` (`mini-spec-solicitudes.md`).
- **Navegación:** Inicio → Unidades → Responsables → Solicitudes; `confirmacion.js` incluye `/responsables`.
- **Seguridad de laboratorio:** CORS, throttle en tres APIs, origen en mutaciones, escape de `q`. Sin login.

## Contratos API

Mini-specs en `especificaciones/` (espejo de `contexto-j3/especificaciones/`).

- **Unidades:** `/api/unidades`
- **Responsables:** `/api/responsables`; asignación `PATCH /api/solicitudes/{id}/responsable`; reglas en [`reglas-asignacion.md`](reglas-asignacion.md)
- **Solicitudes:** listado con `estado` y `responsable`; listados inválidos → **422**; recurso inexistente en URL → **404**

## Pruebas (`main`, 28 dic 2026)

- SQLite en memoria en automatizados (`phpunit.xml`, `force="true"`).
- `php artisan test`: **124/124**
- `node --test tests/Unit/*.test.mjs`: **33/33**
- `composer ci:check`: verde tras `--memory-limit=512M` en PHPStan (ver `integracion-j3.md`)
- Planes: `pruebas/test-unidades.md`, `test-solicitudes.md`, `test-inicio.md`, `test-responsables.md`
- **Pendiente manual:** aceptación UI **A1–A12** e **IUS6** (foco/teclado)

## Histórico multiagente (j3)

Worktrees y ramas `j3/*`: [`preparacion-j3.md`](preparacion-j3.md), [`comparacion-jornada3.md`](comparacion-jornada3.md), [`plan-multiagente.md`](plan-multiagente.md).

## Arranque

Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`

Verificación: `composer ci:check`

Aplicación: `http://127.0.0.1:8000/` — `/unidades`, `/responsables`, `/solicitudes`
