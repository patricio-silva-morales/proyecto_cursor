# Continuidad

Punto de retoma del **laboratorio jornada 3** con incremento **Responsables**. Reglas globales en [`AGENTS.md`](../contexto-j3/AGENTS.md). Detalle técnico en `arquitectura.md` y `diseno.md`.

## Worktrees multiagente

Varias copias locales (`j3/integracion`, `j3-calidad`, ramas de especialistas). Entorno y ramas: [`preparacion-j3.md`](preparacion-j3.md). Comparación de ramas: [`comparacion-jornada3.md`](comparacion-jornada3.md).

## Base experimental

SQLite dedicado **`database/jornada3.sqlite`**. Esquema: Inicio, Unidades, Solicitudes y **Responsables** (`responsables`, `solicitudes.responsable_id`).

- Esquema: `php artisan migrate` (sin `migrate:fresh` en bases ajenas).
- Datos ficticios: `php artisan db:seed` (`LaboratorioSeeder`) — manual.

## Funcionalidades terminadas

- **Inicio** (`/`): acceso a unidades y solicitudes; sin enlace a responsables (`mini-spec-navegacion.md`).
- **Unidades** (`/unidades`): catálogo según `mini-spec-unidades.md`.
- **Responsables** (`/responsables`): alta, listado, búsqueda, filtro de actividad, paginación, activar/desactivar (`mini-spec-responsables.md`, `mini-spec-ui.md`).
- **Solicitudes** (`/solicitudes`, `/solicitudes/{id}`): incremento con columna y filtro **responsable**, asignación en detalle (`mini-spec-solicitudes.md`).
- **Navegación:** menú Inicio → Unidades → **Responsables** → Solicitudes; `confirmacion.js` incluye `/responsables` (`mini-spec-navegacion.md`, `mini-spec-confirmaciones.md`).
- **Seguridad de laboratorio:** CORS, throttle en **unidades**, **responsables** y **solicitudes**, origen en mutaciones, escape de `q`. Sin login.

## Contratos API (activos)

Mini-specs operativas en `especificaciones/` (espejo de `contexto-j3/especificaciones/`).

- **Unidades:** `especificaciones/mini-spec-unidades.md` — `/api/unidades`.
- **Responsables:** `especificaciones/mini-spec-responsables.md` — `/api/responsables`; asignación `PATCH /api/solicitudes/{id}/responsable`. Reglas: [`reglas-asignacion.md`](reglas-asignacion.md).
- **Solicitudes:** `especificaciones/mini-spec-solicitudes.md` — listado con `estado` y `responsable`; parámetros de listado inválidos → **422**; recurso inexistente en URL → **404**.

## Pruebas

- Feature/Unit API: SQLite en memoria (`phpunit.xml`, `force="true"`).
- **`j3/integracion` (28 dic 2026):** `php artisan test` **124/124**; `node --test tests/Unit/*.test.mjs` **33/33** (responsables, solicitudes, inicio, unidades).
- **Informe A5 (`j3-calidad`):** histórico de desalineación de contratos antes de cerrar A3 — ver [`pruebas/pruebas-aceptacion-jornada3.md`](pruebas/pruebas-aceptacion-jornada3.md).
- **Planes:** `pruebas/test-unidades.md`, `test-solicitudes.md`, `test-inicio.md`, **`test-responsables.md`**.
- **Archivo:** `tests/evaluacion-responsables/` (referencia histórica; no corre en CI).
- **Aceptación UI A1–A12:** **pendiente** (recorrido manual; Node solo valida fuentes).
- **`composer ci:check`:** ejecutar tras Pest verde; puede requerir `vp check` en markdown.

## Pendientes

- Recorrido manual **A1–A12** (mínimo A8, query al volver, responsive, teclado).
- Confirmar **IUS6** y foco en menú (inicio / unidades / responsables / solicitudes).

## Arranque

Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`

Verificación: `composer ci:check` o `composer test` + `node --test tests/Unit/*.test.mjs`

Aplicación: `http://127.0.0.1:8000/` — `/unidades`, `/responsables`, `/solicitudes`