# Plan de pruebas: responsables

## Objetivo

Definir las pruebas del módulo **Responsables** y su integración con **Solicitudes**, según `../especificaciones/mini-spec-responsables.md` y `../especificaciones/mini-spec-solicitudes.md` (extensión de listado y asignación). Reglas de laboratorio en [`AGENTS.md`](../../AGENTS.md).

## Alcance

- API: catálogo (`GET/POST/PATCH` `/api/responsables`) y asignación (`PATCH /api/solicitudes/{id}/responsable`).
- Cliente: servicios `responsablesApi.js`, integración en solicitudes y pantalla `/responsables`.
- Aceptación: criterios **A1–A12** de la mini-spec.

## Entorno

- Pruebas Feature/Unit PHP: SQLite `:memory:` (`phpunit.xml`, `RefreshDatabase`).
- Pruebas Node: `node --test tests/Unit/*.test.mjs` (sin servidor).
- Listados inválidos de `/api/responsables`: **422** con `message` y `errors` (mini-spec responsables; mismo cuerpo que otros Form Requests de responsables).
- Filtro `responsable` inválido en solicitudes (formato o id inexistente): **422** con `errors`.

## Orden

1. API de catálogo (alta, listado, estado).
2. API de asignación y listado filtrado en solicitudes.
3. Cliente HTTP y componentes Vue.
4. Aceptación A1–A12.

## Trazabilidad

| Criterio | Descripción breve | Prueba automatizada | Estado |
| --- | --- | --- | --- |
| A1 | Registro y consulta activo | `test-ResponsableApiTest` A1, RL2, RL3 | Cubierto |
| A2 | Nombre inválido | `test-ResponsableApiTest` A2 | Cubierto |
| A3 | Activar/desactivar con asociaciones | `test-ResponsableApiTest` A3, RI16 | Cubierto |
| A4 | Asignación coherente listado/detalle | `test-SolicitudApiTest` RI1 | Cubierto |
| A5 | Inactivo rechazado sin cambios | `test-SolicitudApiTest` RI2 | Cubierto |
| A6 | Solicitud cerrada rechaza asignación | `test-SolicitudApiTest` RI3 | Cubierto |
| A7 | Reasignar sin cambiar estado | `test-SolicitudApiTest` RI4 | Cubierto |
| A8 | Cancelar confirmación conserva asignación | UI manual / `SolicitudDetalle` (RU10) | Parcial |
| A9 | Filtros combinados y `meta.total` | `test-SolicitudApiTest` RI6 | Cubierto |
| A10 | Listado por responsable inactivo | `test-SolicitudApiTest` RI6 | Cubierto |
| A11 | Sin regresión unidades/solicitudes | Suite `test-Unidad*`, `test-SolicitudApiTest` base | Cubierto |
| A12 | Rechazo si cerrada o inactivo al guardar | RI2, RI3 + UI manual | Parcial |

## API responsables

| Id | Caso | Esperado | Archivo |
| --- | --- | --- | --- |
| A1 | `POST` + listado | 201, `activo: true`, aparece en `GET` | `tests/Feature/test-ResponsableApiTest.php` |
| A2 | Nombre vacío o largo | 422, sin fila | idem |
| A3 | `PATCH …/estado` | Alterna `activo` sin borrar | idem |
| RL1 | Parámetros de listado inválidos | 422 + `errors` | idem |
| RL2 | Búsqueda `q` | Case-insensitive | idem |
| RL3 | Orden | `nombre`, luego `id` | idem |
| RE1 | Responsable inexistente | 404 | idem |
| RI16 | Desactivar con asignaciones | `responsable_id` conservado | idem |

## Integración solicitudes

| Id | Caso | Esperado | Archivo |
| --- | --- | --- | --- |
| RI1 | Asignar en abierta | 200, `responsable` anidado | `tests/Feature/test-SolicitudApiTest.php` |
| RI2 | Responsable inactivo | 422, sin persistir | idem |
| RI3 | Solicitud cerrada | 422 | idem |
| RI4 | Reasignar e idempotencia | Estado intacto | idem |
| RI5 | `POST` ignora `responsable_id` | `responsable: null` | idem |
| RI6 | Filtros `responsable` + `estado` | `meta.total` coherente | idem |
| RI7 | Filtro id inexistente | 422 | idem |
| RI8 | Solicitud inexistente | 404 | idem |

## Cliente y navegación

| Id | Caso | Archivo |
| --- | --- | --- |
| RU1–RU4 | Servicios `fetch` | `tests/Unit/test-responsablesApi.test.mjs` |
| RU6 | Etiqueta listado | idem |
| RU7–RU10 | Paneles, selector, detalle | idem |
| RU12–RU13 | Menú y `confirmacion.js` | idem |
| IU5 | Menú incluye Responsables | `tests/Unit/test-inicio.test.mjs` |
| IR1 | Ruta Inertia `/responsables` | `tests/Feature/test-InicioTest.php` |
| SU16 | Filtro responsable en panel | `tests/Unit/test-solicitudesApi.test.mjs` |

## Comandos

```bash
composer test
node --test tests/Unit/*.test.mjs
```