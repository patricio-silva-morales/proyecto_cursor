# Mini-spec: responsables de solicitudes

Reglas comunes del laboratorio en [`AGENTS.md`](../../AGENTS.md). Solicitudes base en [`mini-spec-solicitudes.md`](mini-spec-solicitudes.md). Navegación, confirmaciones e interfaz compartida: `mini-spec-navegacion.md`, `mini-spec-confirmaciones.md`, [`mini-spec-ui.md`](mini-spec-ui.md). Implementación acorde a [`arquitectura.md`](../arquitectura.md) (Inertia + paneles, API JSON, reglas en Laravel; asignación no trivial en **Action** de aplicación).

## Objetivo

Catálogo de responsables y asignación a solicitudes abiertas para que el coordinador (actor de negocio, sin login en este incremento) identifique quién atiende cada caso.

## Historias

- **HU1.** Registrar y consultar responsables.
- **HU2.** Activar y desactivar responsables (controlar nuevas asignaciones; conservar asociaciones previas).
- **HU3.** Asignar o reasignar en solicitudes **pendiente** o **en_proceso**.
- **HU4.** Filtrar solicitudes por **responsable** y **estado**.

## Datos

**Tabla `responsables`:** `id`, `nombre` (obligatorio, trim, máx. 100), `activo` (booleano, default `true`), `created_at`, `updated_at`. Nombres repetidos permitidos; identidad por `id`.

**Solicitud:** columna `responsable_id` nullable, FK sin borrado en cascada de solicitudes ni de asociaciones al desactivar. Tras migrar, solicitudes existentes quedan sin responsable.

## Reglas de negocio

- Solo responsables **activos** aceptan **nuevas** asignaciones o reasignaciones.
- Asignación permitida solo en `pendiente` o `en_proceso`; **cerrada** rechaza cambios de responsable.
- Asignar o reasignar no modifica `estado` ni otros campos de la solicitud.
- Repetir la misma asignación válida es idempotente (sin efectos adicionales).
- Desactivar conserva `responsable_id` y visibilidad en consultas.
- Sin edición de nombre, eliminación, **desasignación** (`responsable_id` → null), notificaciones ni historial.

## API — responsables

Ruta Inertia: `/responsables`. Grupo `throttle` propio (misma política que unidades/solicitudes).

```
GET  /api/responsables?q=&activo=todos&page=1&per_page=10
POST /api/responsables
PATCH /api/responsables/{id}/estado
```

**Listado:** `q` búsqueda parcial en `nombre` (case-insensitive); `activo`: `todos` | `activos` | `inactivos`; `page` ≥ 1; `per_page`: 10, 25 o 50 (defaults: `todos`, 1, 10). Orden estable: `nombre`, luego `id`. Respuesta 200 con `data` y `meta` como unidades. Parámetros de listado inválidos: **422** con `message` y `errors` (mismo criterio que unidades y solicitudes).

**POST:** cuerpo `{ "nombre": "..." }` → 201, `data` con responsable creado (`activo: true`). Validación: 422.

**PATCH estado:** cuerpo `{ "activo": true|false }` → 200, `data`. Responsable inexistente: 404.

Cada responsable en `data`: `id`, `nombre`, `activo`.

## API — integración con solicitudes

Extiende [`mini-spec-solicitudes.md`](mini-spec-solicitudes.md) sin alterar reglas de creación, folio ni transiciones de estado.

```
PATCH /api/solicitudes/{id}/responsable   body: { "responsable_id": <id> }
GET   /api/solicitudes?...&responsable=todos   (además de estado, page, per_page)
```

**Asignación:** `responsable_id` obligatorio, entero, responsable existente y **activo**. 200 con `data` (solicitud actualizada). Incumplimiento de reglas o validación: 422 (`message`, `errors`); solicitud o responsable inexistente en URL/recurso: 404. Un rechazo no persiste cambios.

**Listado de solicitudes — filtro `responsable`:** `todos` | `sin_asignar` | id numérico de responsable **existente** (incluye inactivos con asignación). Combinar con `estado` **antes** de paginar. Cualquier parámetro de listado inválido (incluido `responsable`, `estado`, `page` o `per_page`): **422** con `message` y `errors`.

**Representación:** en listado y detalle, `responsable`: `{ id, nombre, activo }` o `null`. Unidad y demás campos según spec de solicitudes.

## Interfaz

- Menú y layout: entrada **Responsables**; extender `confirmacion.js` y rutas internas protegidas.
- **`/responsables`:** alta, listado, `q`, filtro `activo` (todos / activos / inactivos), paginación, activar/desactivar con confirmación propia al desactivar.
- **Solicitudes:** columna responsable (“Sin asignar” si `null`); filtro `todos` / `sin_asignar` / cada responsable (etiquetar inactivos); al cambiar filtros, página **1**; conservar query al volver del detalle (`estado`, `responsable`, `page`, `per_page`).
- **Detalle:** mostrar responsable asignado (aunque inactivo); asignar/reasignar solo en `pendiente`/`en_proceso` con selector de **activos** (búsqueda + paginación) y confirmación; cancelar conserva asignación previa; sin `alert`/`confirm`/`prompt`; evitar doble envío; mensaje de éxito tras 200; actualizar listado y detalle; conservar selección ante error.

## Aceptación

A1 registro y consulta activo · A2 nombre inválido · A3 activar/desactivar con asociaciones · A4 asignación coherente listado/detalle · A5 inactivo rechazado sin cambios · A6 asignación rechazada en solicitud cerrada · A7 reasignar sin cambiar estado · A8 cancelar confirmación conserva asignación · A9 filtros combinados y `meta.total` · A10 listado por responsable inactivo · A11 sin regresión en solicitudes previas ni unidades (S9) · A12 rechazo si solicitud cerrada o responsable desactivado **antes** de confirmar/guardar asignación.

## Fuera de alcance

Autenticación, permisos, edición de nombre, baja, desasignación, historial, notificaciones, datos personales adicionales.
