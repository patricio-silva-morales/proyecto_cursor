# Plan de pruebas: responsables

## Objetivo

Definir las pruebas unitarias, de integración, de usabilidad y de aceptación del catálogo de responsables y de su asignación a solicitudes, a partir de `../especificaciones/mini-spec-responsables.md`. También se usan `../especificaciones/mini-spec-solicitudes.md` (versión de incremento en `contexto-j3`), `../especificaciones/mini-spec-navegacion.md`, `../especificaciones/mini-spec-confirmaciones.md` y `../especificaciones/mini-spec-ui.md` cuando aplican.

Este plan no sustituye las mini-specs. No se debilitan criterios para acomodar la implementación.

## Alcance

- Validaciones de alta, estado y asignación.
- Asignación y reasignación en `pendiente` y `en_proceso`.
- Rechazo en solicitudes cerradas.
- Rechazo de responsables inactivos; conservación de asociaciones previas.
- Contratos HTTP (`data`, `meta`, 201/200/422/404).
- Filtros y paginación de responsables y de solicitudes.
- Regresión de solicitudes (S1–S9) y unidades (S9 / A11).
- Recorrido manual de aceptación A1–A12.

Las pruebas Feature de API usan SQLite en memoria. No modifican producción.

## Entorno

- `phpunit.xml` fija `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` y `DB_URL` vacío, con `force="true"`.
- `RefreshDatabase` en Feature.
- No usar `database/jornada3.sqlite` en las pruebas automatizadas de API.
- Cliente Node: `node --test tests/Unit/*.test.mjs`.
- Recorrido manual: `php artisan serve` y `npm run dev`, datos ficticios.

## Estados de cada caso

| Estado                    | Significado                                                                |
| ------------------------- | -------------------------------------------------------------------------- |
| Preparada                 | Caso escrito; aún no se ejecutó.                                           |
| Bloqueada por dependencia | Requiere pantalla, servidor o dato que esta entrega no puede ejercer sola. |
| Ejecutada y aprobada      | Se corrió y cumplió el criterio de la mini-spec.                           |
| Ejecutada y fallida       | Se corrió y no cumplió el criterio. No se relajó el caso.                  |

## Resultado de esta entrega

Ejecutado el 28 dic 2026 en SQLite en memoria (`phpunit.xml`) y `node --test tests/Unit/*.test.mjs`. Revalidado tras cerrar contratos HTTP (misma config).

| Conjunto                       | Ejecutadas | Aprobadas | Fallidas |
| ------------------------------ | ---------- | --------- | -------- |
| Pest (`php artisan test`)      | 124        | 124       | 0        |
| Node (`tests/Unit/*.test.mjs`) | 33         | 33        | 0        |

Los casos que antes devolvían 404/422/200 fuera de spec quedaron alineados con la mini-spec (validación en Form Requests y 404 solo para recurso inexistente en PATCH). Producción no se modificó.

| Caso           | Esperado por mini-spec                                       | Implementación                                                            | Estado               |
| -------------- | ------------------------------------------------------------ | ------------------------------------------------------------------------- | -------------------- |
| RL1            | 422 en listado inválido de responsables                      | `IndexResponsableRequest` + `failedValidation` 422                        | Ejecutada y aprobada |
| RF2 / L9 / L10 | 422 en `estado`, `page`, `per_page` inválidos de solicitudes | `IndexSolicitudRequest` + `failedValidation` 422                          | Ejecutada y aprobada |
| RA2b           | 404 si el responsable de asignación no existe                | `Responsable::buscar` → 404 en controlador (sin `exists` en Form Request) | Ejecutada y aprobada |
| RF1b           | 422 si el filtro usa un id de responsable inexistente        | Regla custom en `IndexSolicitudRequest`                                   | Ejecutada y aprobada |

Recorrido manual A1–A12: **preparado**, no ejecutado en navegador en esta entrega.

## Orden

1. Unitarias de recurso, normalización y cliente `fetch`.
2. Integración de API (catálogo, asignación, filtros).
3. Contratos de listado y representación.
4. Regresión de solicitudes y unidades.
5. Recorrido manual A1–A12.

## Unitarias

| Id   | Pieza                              | Qué verificar                                                  | Origen               | Estado               |
| ---- | ---------------------------------- | -------------------------------------------------------------- | -------------------- | -------------------- |
| RU1  | `listarResponsables`               | Envía `q`, `activo`, `page` y `per_page` con defaults          | API responsables     | Ejecutada y aprobada |
| RU2  | `crearResponsable`                 | POST JSON con `nombre`                                         | API responsables     | Ejecutada y aprobada |
| RU3  | `cambiarEstadoResponsable`         | PATCH `{ activo }`                                             | API responsables     | Ejecutada y aprobada |
| RU4  | `asignarResponsableSolicitud`      | PATCH `{ responsable_id }`                                     | API solicitudes      | Ejecutada y aprobada |
| RU5  | Filtro inactivos en cliente        | `activo=inactivos`                                             | Filtros              | Ejecutada y aprobada |
| RU6  | Etiquetas                          | “Sin asignar”, nombre, Activo/Inactivo                         | Interfaz             | Ejecutada y aprobada |
| RU7  | `ResponsablesPanel`                | Alta, búsqueda, filtro, paginación, confirmación al desactivar | Interfaz             | Ejecutada y aprobada |
| RU8  | `ResponsablesTable`                | Nombre, estado, Activar/Desactivar                             | Interfaz             | Ejecutada y aprobada |
| RU9  | `SelectorResponsables`             | Solo activos, búsqueda y paginación                            | Asignación           | Ejecutada y aprobada |
| RU10 | `SolicitudDetalle`                 | Confirmación, oculta asignación si cerrada, muestra inactivo   | Cerradas / inactivos | Ejecutada y aprobada |
| RU11 | `SolicitudesPanel`                 | Filtro responsable, etiqueta inactivo, página 1                | Filtros              | Ejecutada y aprobada |
| RU12 | `AppMenu`                          | Entrada Responsables                                           | Navegación           | Ejecutada y aprobada |
| RU13 | `confirmacion.js`                  | `/responsables` es navegación interna                          | Confirmaciones       | Ejecutada y aprobada |
| RU14 | `ResponsableForm`                  | Error de campo y bloqueo de doble envío                        | Validaciones         | Ejecutada y aprobada |
| SU5  | `SolicitudResource`                | Incluye `responsable` nulo o anidado                           | Contratos            | Ejecutada y aprobada |
| SU14 | Trim y máximo 100 de `nombre`      | Recorte y límite                                               | Validaciones         | Ejecutada y aprobada |
| SU15 | `ResponsableResource`              | `id`, `nombre`, `activo`                                       | Contratos            | Ejecutada y aprobada |
| SU6  | `listarSolicitudes`                | Incluye `responsable`                                          | Filtros              | Ejecutada y aprobada |
| SU8  | `consultaListado` / `queryListado` | Conserva `responsable`                                         | Filtros              | Ejecutada y aprobada |
| SU17 | Cliente de asignación              | Misma ruta que RU4                                             | Asignación           | Ejecutada y aprobada |
| SU18 | Query inválida de responsable      | Vuelve a `todos`                                               | Filtros              | Ejecutada y aprobada |
| IU5  | Menú                               | Responsables entre Unidades y Solicitudes                      | Navegación           | Ejecutada y aprobada |
| IU6  | Inicio                             | Sin acceso extra a responsables                                | Navegación           | Ejecutada y aprobada |

Archivos: `tests/Unit/test-responsablesApi.test.mjs`, `tests/Unit/test-solicitudesApi.test.mjs`, `tests/Unit/test-inicio.test.mjs`, `tests/Unit/test-SolicitudNormalizationTest.php`.

## Integración — catálogo y validaciones

| Id  | Recorrido                          | Qué verificar                                          | Origen           | Estado               |
| --- | ---------------------------------- | ------------------------------------------------------ | ---------------- | -------------------- |
| A1  | POST y listado activos             | 201, trim, `activo: true`, aparece en `activo=activos` | A1               | Ejecutada y aprobada |
| A2  | Nombre inválido                    | 422 en `errors.nombre`; no hay fila                    | A2               | Ejecutada y aprobada |
| RC1 | 100 caracteres y nombres repetidos | 201; dos filas con el mismo nombre                     | Datos            | Ejecutada y aprobada |
| RC2 | POST con `activo: false`           | Queda activo                                           | API              | Ejecutada y aprobada |
| A3  | Activar/desactivar                 | 200; el registro permanece; `nombre` no cambia         | A3               | Ejecutada y aprobada |
| RV1 | `activo` inválido                  | 422; el estado no cambia                               | Validaciones     | Ejecutada y aprobada |
| RE1 | Estado de id inexistente           | 404 `Responsable no encontrado.`                       | Contratos        | Ejecutada y aprobada |
| RR1 | PUT/DELETE                         | No edita nombre ni borra                               | Fuera de alcance | Ejecutada y aprobada |

## Integración — asignación, cerradas e inactivos

| Id   | Recorrido                              | Qué verificar                                              | Origen       | Estado               |
| ---- | -------------------------------------- | ---------------------------------------------------------- | ------------ | -------------------- |
| A4   | Asignar activo                         | Listado y detalle muestran el mismo responsable            | A4           | Ejecutada y aprobada |
| A5   | Asignar inactivo                       | 422; la asignación previa no cambia                        | A5           | Ejecutada y aprobada |
| A6   | Asignar solicitud cerrada              | 422; `responsable` sigue `null`                            | A6           | Ejecutada y aprobada |
| A7   | Reasignar                              | Cambia responsable; `estado` y demás campos iguales        | A7           | Ejecutada y aprobada |
| RA1  | Pendiente, en proceso e idempotencia   | 200; repetir la misma asignación no cambia estado          | HU3          | Ejecutada y aprobada |
| RA2  | Cuerpo inválido                        | 422 si falta, no es entero o es `null`; sin persistir      | Validaciones | Ejecutada y aprobada |
| RA2b | Responsable inexistente al asignar     | 404; sin persistir                                         | Contratos    | Ejecutada y aprobada |
| RA3  | Solicitud inexistente                  | 404 `Solicitud no encontrada.`                             | Contratos    | Ejecutada y aprobada |
| RA4  | Desasignar con `null`                  | 422; se conserva `responsable_id`                          | Reglas       | Ejecutada y aprobada |
| RI16 | Desactivar con asociación              | Detalle y listado siguen mostrando el responsable inactivo | A3           | Ejecutada y aprobada |
| A12  | Cierre o baja antes de guardar         | 422; no persiste                                           | A12          | Ejecutada y aprobada |
| RC3  | Alta de solicitud con `responsable_id` | Se ignora; queda `null`                                    | Solicitudes  | Ejecutada y aprobada |

## Integración — contratos, filtros y paginación

| Id   | Recorrido                                             | Qué verificar                                         | Origen               | Estado               |
| ---- | ----------------------------------------------------- | ----------------------------------------------------- | -------------------- | -------------------- |
| RL0  | Listado vacío                                         | 200, `data` y `meta`                                  | Contratos            | Ejecutada y aprobada |
| RL1  | Listado de responsables inválido                      | **422** con `message` y `errors`                      | API responsables     | Ejecutada y aprobada |
| RL2  | `q`                                                   | Parcial, sin mayúsculas, trim; vacío de coincidencias | API                  | Ejecutada y aprobada |
| RL3  | Orden                                                 | `nombre`, luego `id`                                  | API                  | Ejecutada y aprobada |
| RL4  | `activo` y paginación                                 | Filtro antes de paginar; `per_page` 25                | Filtros              | Ejecutada y aprobada |
| A9   | `estado` + `responsable`                              | Combinados antes de paginar; `meta.total`             | A9                   | Ejecutada y aprobada |
| A10  | Filtro por responsable inactivo                       | Incluye solicitudes ya asignadas                      | A10                  | Ejecutada y aprobada |
| RF1  | `responsable=otro` o `0`                              | 422                                                   | Filtros              | Ejecutada y aprobada |
| RF1b | Filtro por id de responsable inexistente              | 422                                                   | Filtros              | Ejecutada y aprobada |
| RF2  | `estado`, `page`, `per_page` inválidos en solicitudes | **422** con `message` y `errors`                      | Mini-spec incremento | Ejecutada y aprobada |
| SI16 | Listado sin asignar                                   | `responsable: null`                                   | Contratos            | Ejecutada y aprobada |
| IR1  | `GET /responsables`                                   | Inertia `Responsables`                                | Navegación           | Ejecutada y aprobada |

Las pruebas archivadas en `tests/evaluacion-responsables/` que esperaban **404** `Listado no válido.` no se promueven: la mini-spec vigente pide 422.

## Regresión

| Id       | Recorrido                       | Qué verificar                                                   | Origen     | Estado               |
| -------- | ------------------------------- | --------------------------------------------------------------- | ---------- | -------------------- |
| A11 / S9 | Unidades                        | Suite `test-UnidadApiTest` y paginación siguen en verde         | A11, S9    | Ejecutada y aprobada |
| S1–S8    | Solicitudes previas             | Alta, validación, folio, detalle, transiciones, unidad inactiva | A11        | Ejecutada y aprobada |
| L9 / L10 | Listado inválido de solicitudes | 422 según mini-spec de incremento                               | Contratos  | Ejecutada y aprobada |
| SA4      | Transiciones tras el incremento | Siguen `pendiente→en_proceso→cerrada`                           | Regresión  | Ejecutada y aprobada |
| II5      | Rutas Inertia                   | `/`, `/unidades`, `/responsables`, `/solicitudes`               | Navegación | Ejecutada y aprobada |

## Bloqueadas por dependencia

| Id                            | Motivo                                                                                            | Estado                    |
| ----------------------------- | ------------------------------------------------------------------------------------------------- | ------------------------- |
| SA1 / persistencia local      | Requiere detener y levantar Laravel sobre `database/jornada3.sqlite`; las Feature usan `:memory:` | Bloqueada por dependencia |
| Recorrido A1–A12 en navegador | Requiere `php artisan serve` y `npm run dev` con datos ficticios; no se levantó en esta entrega   | Preparada                 |

## Recorrido manual de aceptación

Estado de este recorrido: **preparado**. No se ejecutó en navegador en esta entrega (queda para aceptación manual). Pest y Node del plan están en verde; `composer ci:check` puede seguir fallando por formato de markdown (`vp check`) u otros pasos ajenos a estos contratos. Ejecutar en el laboratorio local con datos ficticios. No usar `alert`/`confirm`/`prompt`. Anotar Aprobado / Fallido / Bloqueado.

Casos de interfaz que la suite Node solo cubre por lectura de fuente, y que el recorrido debe confirmar en pantalla: A8 (cancelar confirmación), A12 en dos pestañas, query al volver del detalle, 375 px y teclado. Esos puntos de UI quedan **preparados**; no están bloqueados por falta de API.

Preparación:

1. Levantar `php artisan serve --host=127.0.0.1 --port=8000` y `npm run dev`.
2. Abrir `http://127.0.0.1:8000/`.
3. Confirmar menú: Inicio, Unidades, Responsables, Solicitudes.

### A1 — Registro y consulta activo

1. Ir a Responsables → Nuevo responsable.
2. Guardar `  Ana Pérez  `.
3. Comprobar éxito, nombre recortado y estado Activo.
4. Recargar `/responsables` y filtrar Activos: Ana sigue visible.

### A2 — Nombre inválido

1. Intentar guardar nombre vacío y un texto de 101 caracteres.
2. El error aparece junto al campo; no se crea fila.

### A3 — Activar/desactivar con asociaciones

1. Asignar Ana a una solicitud pendiente (ver A4).
2. En Responsables, Desactivar Ana: debe pedir confirmación propia.
3. Cancelar: Ana sigue activa.
4. Confirmar: Ana queda Inactiva; la solicitud sigue mostrando a Ana como inactiva.
5. Reactivar: el registro existe; Ana vuelve a Activo.

### A4 — Asignación coherente

1. Crear una solicitud si no hay pendientes.
2. Abrir detalle → Asignar responsable → elegir Ana → confirmar.
3. El detalle muestra a Ana. Volver al listado: la columna Responsable coincide.

### A5 — Inactivo rechazado

1. Con Ana inactiva, intentar asignarla a otra solicitud abierta (API o selector: el selector no debe ofrecerla).
2. Si se fuerza `PATCH` con su id, 422 y la solicitud no cambia.

### A6 — Solicitud cerrada

1. Llevar una solicitud a Cerrada.
2. El detalle no ofrece Asignar/Reasignar.
3. `PATCH .../responsable` responde 422 y no altera datos.

### A7 — Reasignar sin cambiar estado

1. En una solicitud En proceso asignada a Ana, reasignar a otro activo.
2. El estado sigue En proceso; folio, título y unidad no cambian.

### A8 — Cancelar confirmación

1. En detalle, abrir asignación, elegir un responsable y Cancelar el diálogo.
2. La asignación previa se conserva (o sigue Sin asignar).

### A9 — Filtros combinados

1. En Solicitudes, filtrar Pendiente + un responsable con más de 10 casos.
2. `meta.total` coincide con el recuento; página 2 muestra el resto.
3. Al cambiar filtro, vuelve a página 1.

### A10 — Listado por responsable inactivo

1. Desactivar un responsable que ya tiene solicitudes.
2. Filtrar el listado por esa persona (etiqueta inactivo).
3. Las solicitudes asociadas siguen apareciendo.

### A11 — Sin regresión

1. En Unidades: listar, crear, editar, buscar, paginar, activar y desactivar.
2. En Solicitudes: alta, transiciones y cierre con diálogo propio.
3. Inicio sigue mostrando solo unidades y solicitudes.

### A12 — Cambio previo al guardar

1. Abrir detalle de una solicitud abierta y el selector, sin confirmar.
2. En otra pestaña, cerrar esa solicitud o desactivar el responsable elegido.
3. Confirmar la asignación: debe rechazarse; el detalle no queda con un dato inválido.

### Complementos de interfaz

- Conservar query al volver del detalle (`estado`, `responsable`, `page`, `per_page`).
- Doble envío bloqueado; éxito solo tras 200.
- 375 px sin scroll horizontal de página en `/responsables` y `/solicitudes`.
- Teclado y foco visible en alta, filtros, asignación y Volver.

## Restricciones

No modificar la API ni la UI para acomodar una prueba.
No usar la base local en las pruebas automatizadas de API.
No agregar paquetes.
No promover criterios archivados que contradigan la mini-spec (en especial 404 en listados inválidos).

## Archivos de esta entrega

- `tests/Feature/test-ResponsableApiTest.php`
- `tests/Feature/test-SolicitudApiTest.php` (contrato `responsable` y listado 422)
- `tests/Feature/test-InicioTest.php`
- `tests/Unit/test-responsablesApi.test.mjs`
- `tests/Unit/test-solicitudesApi.test.mjs`
- `tests/Unit/test-inicio.test.mjs`
- `tests/Unit/test-SolicitudNormalizationTest.php`
- `docs/pruebas/test-solicitudes.md`
- `tests/evaluacion-responsables/README.md`
