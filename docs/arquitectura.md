# Arquitectura

Laboratorio local para Inicio, unidades administrativas y solicitudes ficticias. Vue 3 e Inertia consumen APIs Laravel 13; SQLite persiste los datos. Las reglas globales del proyecto están en [`AGENTS.md`](../AGENTS.md) en la raíz del repositorio.

Contratos y reglas de negocio: `especificaciones/mini-spec-unidades.md` y `especificaciones/mini-spec-solicitudes.md`. Navegación y confirmaciones: `mini-spec-navegacion.md` y `mini-spec-confirmaciones.md`. Interfaz: `mini-spec-ui.md`.

## Vista general

```mermaid
flowchart LR
    navegador["Navegador"]
    inertia["Inertia (Welcome, Unidades, Solicitudes)"]
    layout["AppLayout y paneles Vue"]
    apiU["API /api/unidades"]
    apiS["API /api/solicitudes"]
    sqlite["database/database.sqlite"]

    navegador --> inertia
    inertia --> layout
    layout -->|"fetch relativo"| apiU
    layout -->|"fetch relativo"| apiS
    apiU --> sqlite
    apiS --> sqlite
```

Laravel sirve `/`, `/unidades`, `/solicitudes` y `/solicitudes/{id}` junto con la API en el mismo origen. En desarrollo, Vite entrega los assets. El cliente llama a `/api/...` con rutas relativas. No hay Vue Router ni Pinia.

## Capas

| Capa           | Responsabilidad                          | Piezas                                                                                                                           |
| -------------- | ---------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| Entrada web    | Rutas Inertia por módulo                 | `routes/web.php`, `resources/js/pages/Welcome.vue`, `Unidades.vue`, `Solicitudes.vue`                                            |
| Interfaz común | Layout, menú, confirmaciones y estilos   | `src/layouts/AppLayout.vue`, `src/components/AppMenu.vue`, `ConfirmDialog.vue`, `src/confirmacion.js`, `src/styles/unidades.css` |
| Módulos        | Estado de pantalla, formularios y tablas | `UnidadesPanel.vue`, `SolicitudesPanel.vue`, `SolicitudDetalle.vue`, formularios y tablas asociados                              |
| Cliente HTTP   | `fetch`, cabeceras JSON y errores        | `src/services/unidadesApi.js`, `src/services/solicitudesApi.js`                                                                  |
| API            | Rutas, límites y origen                  | `routes/api.php`, `bootstrap/app.php`                                                                                            |
| Aplicación     | Validar, normalizar y responder          | Form requests, `UnidadController`, `SolicitudController`, resources                                                              |
| Dominio        | Modelos y reglas de datos                | `Unidad`, `Solicitud`                                                                                                            |
| Persistencia   | Esquema SQLite                           | migraciones, `database/database.sqlite`                                                                                          |

## Recorrido de una petición API

1. El grupo `api` aplica CORS y `VerificarOrigenLaboratorio`.
2. Unidades usan `throttle:unidades` y solicitudes `throttle:solicitudes` (120 peticiones por minuto e IP en cada grupo).
3. Las mutaciones pasan por Form Request. La validación fallida responde 422 con `message` y `errors`.
4. El controlador lee o escribe el modelo y devuelve `data` (y `meta` en listados paginados) mediante el resource correspondiente.
5. Un identificador inexistente responde 404 con el mensaje definido en la mini-spec del módulo.

No hay ruta de baja lógica en unidades ni eliminación de solicitudes en este incremento.

## Backend

### Unidades

`Unidad` usa la tabla `unidades`. Antes de validar, se normaliza `codigo` (trim y mayúsculas) y `nombre` (trim). El alta exige código único; la edición exige que `codigo` coincida con el persistido. El estado solo cambia con PATCH y `activa`.

El listado acepta `q`, `estado`, `page` y `per_page`. Aplica búsqueda y estado antes de paginar, ordena por `codigo` y desempata por `id`, y trata `%`, `_` y `\` como literales en `q`.

### Solicitudes

`Solicitud` pertenece a `Unidad`. Laravel asigna `estado` pendiente y `folio` `SOL-` con id a seis dígitos al crear. Solo se permiten transiciones `pendiente → en_proceso → cerrada`. El listado pagina por `estado`, `page` y `per_page`, con orden por `id` descendente.

Detalle y respuestas incluyen la unidad asociada (`id`, `codigo`, `nombre`).

## Frontend

`AppLayout.vue` envuelve los tres módulos, instala protección de navegación con cambios sin guardar y monta `ConfirmDialog`. `AppMenu.vue` marca la sección actual y cierra el menú móvil al elegir una opción.

- **Inicio** (`Welcome.vue`): texto breve y enlaces a unidades y solicitudes; sin API propia.
- **Unidades** (`UnidadesPanel.vue`): listado paginado, búsqueda, filtro de estado hacia la API, formulario reutilizable y acciones de estado.
- **Solicitudes** (`SolicitudesPanel.vue` y `SolicitudDetalle.vue`): listado paginado, alta, detalle, transiciones de estado y selector de unidades activas.

`Paginacion.vue` es reutilizable en unidades y solicitudes. Los clientes `fetch` envían `Accept: application/json` y clasifican éxito, 422, otros HTTP y fallo de red.

## Datos principales

| Entidad   | Campos relevantes                                                                      |
| --------- | -------------------------------------------------------------------------------------- |
| Unidad    | `codigo` (único, inmutable en edición), `nombre`, `activa`                             |
| Solicitud | `tipo`, `titulo`, `descripcion`, `cantidad` según tipo, `estado`, `folio`, `unidad_id` |

El archivo de trabajo es `database/database.sqlite`. Las pruebas automatizadas de API usan SQLite en memoria según `phpunit.xml`.

## Seguridad del laboratorio

Sin login ni autenticación en la API. Controles adicionales:

| Control  | Comportamiento                                                            |
| -------- | ------------------------------------------------------------------------- |
| CORS     | Orígenes locales de los puertos 8000 y 5173                               |
| Origen   | POST, PUT y PATCH con `Origin` o `Referer` ajeno responden 403            |
| Límite   | 120 peticiones por minuto e IP en `/api/unidades` y en `/api/solicitudes` |
| Búsqueda | Los comodines de `LIKE` no amplían `q` en unidades                        |

## Pruebas y análisis

- **Pest (Feature y Unit PHP):** `tests/Feature/test-UnidadApiTest.php`, `test-UnidadPaginacionApiTest.php`, `test-UnidadSeguridadApiTest.php`, `test-SolicitudApiTest.php`, `test-ResponsableApiTest.php`, `test-InicioTest.php`, `test-ExampleTest.php`; `tests/Unit/test-UnidadNormalizationTest.php`, `test-SolicitudNormalizationTest.php`.
- **Node:** `tests/Unit/test-unidadesApi.test.mjs`, `test-solicitudesApi.test.mjs`, `test-responsablesApi.test.mjs`, `test-inicio.test.mjs`. Cada caso se registra con `await test(...)` en el nivel del módulo.
- **CI local:** `composer ci:check` ejecuta lint frontend (`vp check`, `vue-tsc`), Pint, PHPStan nivel 7 y Pest.
- **Planes de casos:** `pruebas/test-unidades.md`, `pruebas/test-solicitudes.md`, `pruebas/test-responsables.md`, `pruebas/test-inicio.md` (no son mini-specs).

## Arranque local

Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`

La aplicación queda en `http://127.0.0.1:8000/` o `http://localhost:8000/`.
