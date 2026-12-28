# Continuidad

Punto de retoma del **laboratorio jornada 3** (base experimental). Reglas globales en [`AGENTS.md`](../AGENTS.md). Detalle técnico en `arquitectura.md` y `diseno.md`.

## Base experimental

Esta copia usa **SQLite dedicado** `database/jornada3.sqlite` (no reutiliza el archivo de la aplicación de referencia). El esquema incluye Inicio, Unidades y Solicitudes **sin** tablas ni APIs de Responsables.

- Crear o actualizar esquema: `php artisan migrate` (solo sobre `jornada3.sqlite`; no usar `migrate:fresh` en bases ajenas).
- Datos ficticios de laboratorio: `php artisan db:seed` (`LaboratorioSeeder`: unidades y solicitudes de ejemplo).

El módulo **Responsables** (catálogo, asignación en solicitudes, filtros y menú) **no está implementado**; está **pendiente de reconstrucción** en un incremento posterior. Las pruebas archivadas para evaluar esa reconstrucción están en `tests/evaluacion-responsables/` (no corren en el CI habitual).

## Funcionalidades terminadas (jornada 3)

- **Inicio** (`/`): explicación breve y acceso a unidades y solicitudes (`mini-spec-navegacion.md`).
- **Unidades** (`/unidades`): listar, crear, editar, buscar, paginar, filtrar por estado en API, activar y desactivar. Sin baja de registros (`mini-spec-unidades.md`, `mini-spec-ui.md`).
- **Solicitudes** (`/solicitudes`, `/solicitudes/{id}`): alta, listado paginado, detalle, transiciones de estado, selector de unidades activas y cierre con diálogo propio (`mini-spec-solicitudes.md`).
- **Navegación común**: `AppLayout`, menú escritorio/móvil (Inicio, Unidades, Solicitudes), sección actual, protección ante cambios sin guardar (`mini-spec-navegacion.md`, `mini-spec-confirmaciones.md`).
- **Seguridad de laboratorio**: CORS local, throttle en unidades y solicitudes, verificación de origen en mutaciones, escape de comodines en `q`. Sin login.

## Pendiente de reconstrucción

- **Responsables**: ruta `/responsables`, API `/api/responsables`, asignación `PATCH …/responsable`, filtro y columna en solicitudes. Mini-spec y plan de pruebas activos se volverán a redactar al implementar el incremento; criterios de evaluación: `tests/evaluacion-responsables/`.

Las mini-specs en `docs/especificaciones/` remiten a `AGENTS.md` para stack, SQLite, validación en Laravel y restricciones de paquetes.

## Contratos API (activos)

- **Unidades:** `docs/especificaciones/mini-spec-unidades.md` — `GET/POST/PUT/PATCH` bajo `/api/unidades` con `q`, `estado`, `page`, `per_page`; respuestas `data` (+ `meta` en listado); 422/404 según spec.
- **Solicitudes:** `docs/especificaciones/mini-spec-solicitudes.md` — `GET/POST` y `GET/PATCH` de estado bajo `/api/solicitudes`; listado con `meta` y filtro `estado`; folio y estado asignados en Laravel al crear.

## Pruebas (módulos activos)

- API y Feature en SQLite en memoria (`phpunit.xml` con `force="true"`).
- **Pest:** 88 pruebas en `tests/Feature` y `tests/Unit` (unidades, paginación, seguridad, solicitudes e inicio). Ejecutar `composer test` o `composer ci:check`.
- **Node:** 15 casos en `test-unidadesApi.test.mjs`, `test-solicitudesApi.test.mjs` y `test-inicio.test.mjs` (`node --test tests/Unit/*.test.mjs`).
- **Archivadas:** `tests/evaluacion-responsables/` para el futuro módulo Responsables.
- **Planes activos:** `pruebas/test-unidades.md`, `test-solicitudes.md`, `test-inicio.md`. Usabilidad manual pendiente: **IUS6** en `test-inicio.md` (Parcial).

## Pendientes menores

- Confirmar **IUS6** con navegador enfocado (Tab y anillo de foco en menú y accesos de Inicio).
- Revisión manual opcional de teclado/foco en unidades (US9, UA3) y solicitudes (SUS14).

## Arranque

Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`

Verificación local: `composer ci:check`

Aplicación: `http://127.0.0.1:8000/` (Inicio), `/unidades`, `/solicitudes`
