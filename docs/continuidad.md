# Continuidad

Punto de retoma del laboratorio. Reglas globales en [`AGENTS.md`](../AGENTS.md). Detalle técnico en `arquitectura.md` y `diseno.md`.

## Funcionalidades terminadas

- **Inicio** (`/`): explicación breve y acceso a unidades y solicitudes (`mini-spec-navegacion.md`).
- **Unidades** (`/unidades`): listar, crear, editar, buscar, paginar, filtrar por estado en API, activar y desactivar. Sin baja de registros (`mini-spec-unidades.md`, `mini-spec-ui.md`).
- **Solicitudes** (`/solicitudes`, `/solicitudes/{id}`): alta, listado paginado, detalle, transiciones de estado, selector de unidades activas, asignación de responsable en detalle, filtro por responsable y cierre con diálogo propio (`mini-spec-solicitudes.md`, `mini-spec-responsables.md`).
- **Responsables** (`/responsables`): alta, listado, búsqueda, paginación, activar y desactivar (`mini-spec-responsables.md`).
- **Navegación común**: `AppLayout`, menú escritorio/móvil, sección actual, protección ante cambios sin guardar (`mini-spec-navegacion.md`, `mini-spec-confirmaciones.md`).
- **Seguridad de laboratorio**: CORS local, throttle en unidades y solicitudes, verificación de origen en mutaciones, escape de comodines en `q`. Sin login.

Las mini-specs en `docs/especificaciones/` remiten a `AGENTS.md` para stack, SQLite, validación en Laravel y restricciones de paquetes.

## Contratos API

- **Unidades:** `docs/especificaciones/mini-spec-unidades.md` — `GET/POST/PUT/PATCH` bajo `/api/unidades` con `q`, `estado`, `page`, `per_page`; respuestas `data` (+ `meta` en listado); 422/404 según spec.
- **Solicitudes:** `docs/especificaciones/mini-spec-solicitudes.md` — `GET/POST` y `GET/PATCH` de estado y responsable bajo `/api/solicitudes`; listado con `meta` y filtro `responsable`; folio y estado asignados en Laravel al crear.
- **Responsables:** `docs/especificaciones/mini-spec-responsables.md` — `GET/POST` y `PATCH` de estado bajo `/api/responsables`; `PATCH` de asignación en solicitudes abiertas.

## Pruebas

- API y Feature en SQLite en memoria (`phpunit.xml` con `force="true"`).
- **Pest:** 109 pruebas, 660 aserciones (incluye unidades, paginación, seguridad, solicitudes, responsables e inicio).
- **Node:** 27 casos en `test-unidadesApi.test.mjs`, `test-solicitudesApi.test.mjs`, `test-responsablesApi.test.mjs` e `test-inicio.test.mjs` (registro con `await test(...)` en el módulo).
- **Análisis:** `composer ci:check` en verde (lint frontend, `vue-tsc`, Pint, PHPStan nivel 7, Pest).
- **Planes:** `pruebas/test-unidades.md`, `test-solicitudes.md`, `test-responsables.md`, `test-inicio.md`. Usabilidad manual pendiente para responsables (**RUS1–RUS17**, **A8** y flujos **RI21–RI22**); en inicio sigue **IUS6** en **Parcial** en `test-inicio.md`.

## Pendientes

- Confirmar **IUS6** con navegador enfocado (Tab y anillo de foco en menú y accesos de Inicio).
- Revisión manual opcional de teclado/foco en unidades (US9, UA3) y solicitudes (SUS14), si se quiere paridad con el criterio de UI.
- La migración de unidades conserva 12 y 80 como literales. La API sigue sin autenticación, acorde al laboratorio.

## Arranque

Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`

Verificación local: `composer ci:check`

Aplicación: `http://127.0.0.1:8000/` (Inicio), `/unidades`, `/solicitudes`.
