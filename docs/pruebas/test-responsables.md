# Plan de pruebas: responsables

## Objetivo

Definir las pruebas unitarias, de integración, de usabilidad y de aceptación del catálogo de responsables y de su integración con solicitudes, a partir de `../especificaciones/mini-spec-responsables.md`. También se usan `../especificaciones/mini-spec-solicitudes.md`, `../especificaciones/mini-spec-navegacion.md`, `../especificaciones/mini-spec-confirmaciones.md` y `../especificaciones/mini-spec-ui.md` cuando aplican.

La asignación de responsable se realiza en el **detalle** de una solicitud abierta (`pendiente` o `en_proceso`), no desde el mantenedor `/responsables`.

## Alcance

- Unitarias: cliente HTTP, helpers de etiquetas, query del listado de solicitudes y piezas Vue del catálogo y del selector.
- Integración: API de `/api/responsables`, `PATCH /api/solicitudes/{id}/responsable`, filtro `responsable` en solicitudes y pantallas `/responsables`, `/solicitudes` y `/solicitudes/{id}`.
- Usabilidad: catálogo, listado y detalle de solicitudes con columna y filtro de responsable.
- Aceptación: A1 a A12 de la mini-spec de responsables.
  Las pruebas Feature de responsables siguen en `tests/Feature/test-ResponsableApiTest.php`.
  Los casos de asignación y filtro en solicitudes siguen en `tests/Feature/test-SolicitudApiTest.php` (prefijo `SA`).
  No cambian el contrato de la API ni los criterios para hacerlas pasar.

Fuera de alcance según la mini-spec: autenticación, permisos, notificaciones, historial, desasignación, edición de nombres y datos personales adicionales.

## Entorno

- Las pruebas de API usan SQLite aislado, en memoria.
- `phpunit.xml` fija `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` y `DB_URL` vacío, con `force="true"`.
- `RefreshDatabase` en las pruebas Feature.
- No usar `database/database.sqlite` en las pruebas automatizadas de API.
- La persistencia manual opcional se comprueba con `composer dev` y `database/database.sqlite`, sin `migrate:fresh`.
- Las reglas comunes del laboratorio están en [`AGENTS.md`](../../AGENTS.md).
- Las unitarias de Vue y la usabilidad pueden hacerse de forma manual en el navegador.
- En los `.test.mjs` del proyecto, cada caso usa `await test(...)` en el nivel del módulo.

## Orden

1. Unitarias de cliente `fetch`, helpers y componentes (lectura de fuente o Node).
2. Integración de API (responsables y asignación en solicitudes).
3. Integración de pantalla.
4. Usabilidad en escritorio y a 375 px.
5. Aceptación A1 a A12.

## Unitarias

Comprueban una pieza aislada, sin levantar la pantalla completa ni la base local.

| Id   | Pieza                              | Qué verificar                                                                                 | Origen                     | Cobertura actual |
| ---- | ---------------------------------- | --------------------------------------------------------------------------------------------- | -------------------------- | ---------------- |
| RU1  | `listarResponsables`               | Envía `q`, `activo`, `page` y `per_page`; usa valores por defecto                             | Responsables, API          | Cubierto         |
| RU2  | `crearResponsable`                 | POST JSON a `/api/responsables` con `nombre`                                                  | Responsables, interfaz     | Cubierto         |
| RU3  | `cambiarEstadoResponsable`         | PATCH JSON a `.../estado` con `activo`                                                        | Responsables, interfaz     | Cubierto         |
| RU4  | `asignarResponsableSolicitud`      | PATCH JSON a `.../responsable` con `responsable_id`                                           | Responsables, integración  | Cubierto         |
| RU5  | `consultaListado` / `queryListado` | Incluyen `responsable` (`todos`, `sin_asignar`, id numérico); inválido en UI vuelve a `todos` | Solicitudes, interfaz      | Cubierto (SU8)   |
| RU6  | `etiquetaResponsableSolicitud`     | `null` → “Sin asignar”; objeto → `nombre`                                                     | Responsables, interfaz     | Cubierto         |
| RU7  | `ResponsablesPanel`                | Alta, búsqueda, filtro activo/inactivo, paginación, confirmación al desactivar                | Responsables, interfaz     | Cubierto         |
| RU8  | `ResponsablesTable`                | Columnas nombre, estado y acción activar/desactivar                                           | Responsables, interfaz     | Cubierto         |
| RU9  | `SelectorResponsables`             | Solo `activo: 'activos'`, búsqueda y paginación                                               | Responsables, interfaz     | Cubierto         |
| RU10 | `SolicitudDetalle`                 | Asignar/reasignar con confirmación; sin acción si está cerrada                                | Responsables, integración  | Cubierto         |
| RU11 | `SolicitudesTable`                 | Columna Responsable y enlace al detalle con la query                                          | Responsables, integración  | Cubierto (SU11)  |
| RU12 | `AppMenu`                          | Entrada `/responsables` y sección actual                                                      | Navegación                 | Cubierto         |
| RU13 | `confirmacion.js`                  | `/responsables` en rutas internas protegidas al salir con cambios                             | Navegación, confirmaciones | Cubierto         |

## Integración

Comprueban el recorrido entre Vue, la API y SQLite.

| Id   | Recorrido                                | Qué verificar                                                               | Origen                 | Cobertura actual |
| ---- | ---------------------------------------- | --------------------------------------------------------------------------- | ---------------------- | ---------------- |
| RI1  | `GET /api/responsables`                  | 200, `data` y `meta`; orden por `nombre` e `id`                             | Responsables, API      | Cubierto (RL3)   |
| RI2  | `POST /api/responsables`                 | 201, trim de `nombre`, `activo` true                                        | A1                     | Cubierto (A1)    |
| RI3  | Validación de `nombre`                   | Vacío o >100 → 422; no inserta fila                                         | A2                     | Cubierto (A2)    |
| RI4  | `PATCH .../estado`                       | Desactivar y reactivar; conserva fila                                       | A3                     | Cubierto (A3)    |
| RI5  | Listado inválido responsables            | 404 `{"message":"Listado no válido."}`                                      | Responsables, API      | Cubierto (RL1)   |
| RI6  | Búsqueda `q`                             | Coincidencia parcial insensible a mayúsculas                                | Responsables, API      | Cubierto (RL2)   |
| RI7  | PATCH estado id inexistente              | 404 `{"message":"Responsable no encontrado."}`                              | Responsables, API      | Cubierto (RE1)   |
| RI8  | Alta solicitud                           | `responsable: null` en create y detalle                                     | A4                     | Cubierto (SA1)   |
| RI9  | `PATCH .../solicitudes/{id}/responsable` | Asignar en `pendiente`; responde solicitud con `responsable` anidado        | A4                     | Cubierto (SA2)   |
| RI10 | Responsable inactivo en PATCH            | 422 en `responsable_id`; la solicitud no cambia                             | A5                     | Cubierto (SA3)   |
| RI11 | Solicitud cerrada                        | 422; no asigna                                                              | A6                     | Cubierto (SA4)   |
| RI12 | Reasignar e idempotencia                 | Cambia responsable sin cambiar `estado`; mismo id sin efecto extra          | A7                     | Cubierto (SA5)   |
| RI13 | Filtro `responsable` en solicitudes      | `todos`, `sin_asignar`, id; combinado con `estado` antes de paginar         | A9                     | Cubierto (SA6)   |
| RI14 | Filtro por responsable inactivo          | Listado incluye solicitudes con asignación visible (`activo: false`)        | A10                    | Cubierto (SA7)   |
| RI15 | Filtro inválido solo `responsable`       | 422 con `errors.responsable`                                                | Responsables, API      | Cubierto (SA8)   |
| RI16 | Desactivar con asignaciones              | Tras A3, las solicitudes siguen con el mismo `responsable_id` y en GET      | A3, reglas             | Cubierto (RI16)  |
| RI17 | A12 solicitud cerrada antes de PATCH     | Cerrar y luego PATCH asignación → 422 sin cambiar asignación previa         | A12                    | Cubierto (SA9)   |
| RI18 | A12 responsable desactivado antes PATCH  | Desactivar y PATCH con ese id → 422; solicitud intacta                      | A12                    | Cubierto (SA10)  |
| RI19 | Sin desasignación                        | No existe operación que deje `responsable_id` en null vía API               | Fuera de alcance       | Manual           |
| RI20 | Unidades y solicitudes base              | Regresión: unidades y flujo S1–S9 sin regresión                             | A11                    | Cubierto (suite) |
| RI21 | Pantalla `/responsables`                 | Crear, buscar, filtrar, paginar, activar y desactivar con mensajes de éxito | Responsables, interfaz | Manual           |
| RI22 | Pantalla detalle solicitud               | Asignar, reasignar, cancelar confirmación, volver con query                 | Responsables, interfaz | Manual           |
| IR1  | Ruta `/responsables`                     | 200 y componente Inertia `Responsables`                                     | Navegación             | Cubierto         |

### Casos Feature de la API — responsables

| Caso | Escenario                       | Resultado esperado                                        | Cobertura actual |
| ---- | ------------------------------- | --------------------------------------------------------- | ---------------- |
| A1   | Alta válida con trim            | 201; `nombre` normalizado; `activo` true; listado activos | Cubierto         |
| A2   | Nombre vacío o >100             | 422 en `errors.nombre`; sin fila                          | Cubierto         |
| A3   | Desactivar y reactivar          | 200; una sola fila en BD                                  | Cubierto         |
| RL1  | `activo` o `per_page` inválidos | 404 Listado no válido                                     | Cubierto         |
| RL2  | `q` por nombre                  | Filtra sin distinguir mayúsculas                          | Cubierto         |
| RL3  | Orden                           | `nombre`, luego `id`                                      | Cubierto         |
| RE1  | PATCH estado id 999             | 404 Responsable no encontrado                             | Cubierto         |

### Casos Feature de la API — asignación y filtro en solicitudes

| Caso | Escenario                                   | Resultado esperado                                   | Cobertura actual |
| ---- | ------------------------------------------- | ---------------------------------------------------- | ---------------- |
| SA1  | Create y GET detalle                        | `responsable: null`                                  | Cubierto         |
| SA2  | Asignar en pendiente                        | 200; anidado `id`, `nombre`, `activo`; filtro por id | Cubierto         |
| SA3  | PATCH con responsable inactivo              | 422; `responsable_id` null en BD                     | Cubierto         |
| SA4  | PATCH en cerrada                            | 422; sin asignar                                     | Cubierto         |
| SA5  | Reasignar y repetir mismo responsable       | Estado sin cambio; idempotencia                      | Cubierto         |
| SA6  | `sin_asignar` y `estado=pendiente`          | `meta.total` coherente                               | Cubierto         |
| SA7  | Responsable inactivo con asignación previa  | Listado muestra `responsable.activo` false           | Cubierto         |
| SA8  | `responsable=invalido` sin otros errores    | 422 en `errors.responsable`                          | Cubierto         |
| SA9  | Reasignar tras cerrar con asignación previa | 422; conserva `responsable_id` anterior              | Cubierto         |
| SA10 | PATCH tras desactivar el responsable        | 422; solicitud sin asignar                           | Cubierto         |

## Usabilidad

Se observan en `/responsables`, `/solicitudes` y `/solicitudes/{id}`, con el sistema visual de la mini-spec de UI. No modifican el backend.

| Id    | Qué observar                  | Criterio                                                                               | Origen                     |
| ----- | ----------------------------- | -------------------------------------------------------------------------------------- | -------------------------- |
| RUS1  | Menú                          | Responsables en menú común; sección actual en escritorio y barra móvil                 | Navegación                 |
| RUS2  | Catálogo                      | Título, “Nuevo responsable”, búsqueda, filtro todos/activos/inactivos y paginación     | Responsables, interfaz     |
| RUS3  | Alta                          | Formulario solo `nombre`; éxito tras 201; listado actualizado                          | Responsables, interfaz     |
| RUS4  | Validación en pantalla        | 422 muestra mensaje junto al campo; no doble envío con botón deshabilitado             | UI, formularios            |
| RUS5  | Desactivar                    | Diálogo propio; Cancelar deja activo; Confirmar muestra éxito                          | Confirmaciones             |
| RUS6  | Mensajes vacíos catálogo      | Sin datos: “No hay responsables.”; con búsqueda/filtro: “No hay coincidencias.”        | UI, estados                |
| RUS7  | Listado solicitudes           | Columna Responsable (“Sin asignar” o nombre); siete columnas en ancho ≥1100 px         | Responsables, integración  |
| RUS8  | Filtro responsable            | Todos, Sin asignar, cada responsable (inactivo etiquetado); cambio vuelve a página 1   | Responsables, interfaz     |
| RUS9  | Detalle — lectura             | Responsable asignado visible aunque esté inactivo (indicación de inactivo si aplica)   | Responsables, reglas       |
| RUS10 | Detalle — asignación          | Botón solo en pendiente/en proceso; selector solo activos con búsqueda y paginación    | Responsables, interfaz     |
| RUS11 | Confirmación asignación       | Asignar y reasignar piden confirmación; Cancelar no cambia asignación                  | Confirmaciones, A8         |
| RUS12 | Detalle cerrada               | Sin asignar/reasignar; texto de solo consulta                                          | A6                         |
| RUS13 | Volver al listado             | “Volver a Solicitudes” conserva `estado`, `responsable`, `page` y `per_page` en la URL | Responsables, interfaz     |
| RUS14 | Navegación con cambios        | Formulario nuevo responsable con cambios: aviso al cambiar de módulo                   | Confirmaciones, navegación |
| RUS15 | Sin `window.confirm`          | Todas las confirmaciones usan el diálogo de la aplicación                              | Confirmaciones             |
| RUS16 | Móvil                         | A 375 px tablas apiladas con etiquetas; sin scroll horizontal grave                    | UI, organización           |
| RUS17 | Solicitudes sin coincidencias | Con filtro responsable/estado: “No hay coincidencias.”                                 | UI, estados                |

## Aceptación

Se ejecutan sobre el laboratorio local, con datos ficticios. Precondición habitual: unidad activa, al menos dos responsables activos y una solicitud en `pendiente`.

| Id  | Criterio                                           | Cómo darlo por cumplido                                                      | Automatización    |
| --- | -------------------------------------------------- | ---------------------------------------------------------------------------- | ----------------- |
| A1  | Registrar y consultar activo                       | Alta visible en listado con filtro activos                                   | RI2 (A1)          |
| A2  | Rechazar nombre vacío o >100                       | 422 en API; en UI mensaje en campo                                           | RI3; RUS4 manual  |
| A3  | Desactivar/reactivar sin perder asignaciones       | Solicitudes siguen mostrando al responsable tras desactivar                  | RI4; RI16         |
| A4  | Asignar y ver en listado y detalle                 | Mismo nombre en columna y en detalle tras asignar                            | RI9; RI22 manual  |
| A5  | Rechazar inactivo sin alterar solicitud            | PATCH 422; selector no lista inactivos para nueva asignación                 | RI10              |
| A6  | Rechazar en cerrada                                | Sin botón en UI; PATCH 422 en API                                            | RI11; RUS12       |
| A7  | Reasignar sin cambiar estado                       | Estado igual antes y después                                                 | RI12              |
| A8  | Cancelar confirmación conserva asignación          | Tras elegir otro responsable, Cancelar en diálogo deja el anterior           | RUS11 manual      |
| A9  | Filtrar por responsable y estado                   | Totales de paginación coherentes al combinar filtros                         | RI13; RUS8 manual |
| A10 | Consultar asignaciones de inactivos                | Filtro por id de inactivo devuelve sus solicitudes                           | RI14              |
| A11 | Conservar solicitudes y unidades                   | Smoke de unidades y solicitudes sin regresión                                | RI20              |
| A12 | Cierre o desactivación antes de guardar asignación | PATCH rechaza si cerraron la solicitud o desactivaron al responsable elegido | RI17–RI18 (API)   |

## Restricciones

No modificar la API para acomodar una prueba.
No usar la base local en las pruebas automatizadas de API.
No agregar paquetes.
No usar `migrate:fresh`, `reset` ni borrar datos en el laboratorio de desarrollo.

Las pruebas automatizadas de este plan están en:

- `tests/Feature/test-ResponsableApiTest.php` (A1–A3, RL*, RE1, RI16)
- `tests/Feature/test-SolicitudApiTest.php` (SA1–SA10)
- `tests/Feature/test-InicioTest.php` (ruta e Inertia `Responsables`, II5 e IR1)
- `tests/Unit/test-responsablesApi.test.mjs` (RU1–RU4, RU6–RU13)
- `tests/Unit/test-solicitudesApi.test.mjs` (query/columna responsable en SU8 y SU11)
- `tests/Unit/test-inicio.test.mjs` (IU5 menú Responsables)

## Ejecución

```text
composer ci:check
php artisan test --filter=Responsable
php artisan test --filter='SA|IR1'
node --test tests/Unit/test-responsablesApi.test.mjs
```

Usabilidad **RUS1–RUS17**, confirmación **A8** en pantalla y recorridos **RI21–RI22**: `composer dev` y verificación manual en el navegador.

## Resultados de la última corrida automatizada

| Capa        | Comando / archivo                            | Resultado        |
| ----------- | -------------------------------------------- | ---------------- |
| CI completo | `composer ci:check`                          | OK               |
| Pest        | Suite Feature + Unit PHP                     | 107/107          |
| Node        | `tests/Unit/*.test.mjs` (incl. responsables) | 26/26            |
| Usabilidad  | RUS1–RUS17                                   | Manual pendiente |
