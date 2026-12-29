# Arquitectura

Laboratorio local **Gestión de Solicitudes**: unidades administrativas, catálogo de responsables y solicitudes con asignación. **Laravel 13** sirve páginas **Inertia + Vue 3** y una **API JSON** (`/api/*`) consumida con `fetch` en el mismo origen. Persistencia **SQLite** (`database/jornada3.sqlite` en desarrollo). Sin login ni despliegue.

Contratos HTTP: `especificaciones/mini-spec-unidades.md`, `mini-spec-responsables.md`, `mini-spec-solicitudes.md`. Interfaz: `mini-spec-ui.md`, `mini-spec-navegacion.md`, `mini-spec-confirmaciones.md`. Calidad/CI j4: `mini-spec-calidad-j4.md`, `mini-spec-ci-j4.md`, `mini-spec-modernizacion-http-j4.md`. Reglas globales en [`AGENTS.md`](../AGENTS.md). Asignación: [`reglas-asignacion.md`](reglas-asignacion.md).

## Vista general

```mermaid
flowchart LR
    navegador["Navegador"]
    inertia["Inertia páginas"]
  vue["Paneles Vue"]
    apiU["/api/unidades"]
    apiR["/api/responsables"]
    apiS["/api/solicitudes"]
    sqlite["jornada3.sqlite"]

    navegador --> inertia
    inertia --> vue
    vue --> apiU
    vue --> apiR
    vue --> apiS
    apiU --> sqlite
    apiR --> sqlite
    apiS --> sqlite
```

Rutas web: `/`, `/unidades`, `/responsables`, `/solicitudes`, `/solicitudes/{id}` (`routes/web.php`). Vite entrega assets en desarrollo; el host de la app es el de Laravel.

## Capas

| Capa         | Responsabilidad                        | Piezas principales                                                                                                                  |
| ------------ | -------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| Entrada web  | Rutas Inertia                          | `routes/web.php`, `resources/js/pages/*.vue`                                                                                        |
| Interfaz     | Layout, menú, paneles por módulo       | `src/layouts/AppLayout.vue`, `src/components/*Panel.vue`, `AppMenu.vue`                                                             |
| Cliente HTTP | `fetch`, errores JSON (`requestJson`)  | `src/services/httpClient.js` (`kind`: `validation`, `http`, `connection`, `protocol`, `aborted`); dominio en `*Api.js`              |
| UI listados  | Evitar carreras en consultas (parcial) | `src/lib/cargaListado.js` → `UnidadesPanel` (`signal` en `listarUnidades`); ver `jornada4/profundizacion/mini-spec-robustez-red.md` |
| API          | Throttle, CORS, origen en mutaciones   | `routes/api.php`, `VerificarOrigenLaboratorio`                                                                                      |
| Aplicación   | Validación, Resources, orquestación    | Form Requests, `*Controller`, `*Resource`                                                                                           |
| Dominio      | Modelos y reglas no triviales          | `Unidad`, `Responsable`, `Solicitud`, `AsignarResponsableSolicitud`, `TransicionarEstadoSolicitud`                                  |
| Persistencia | Migraciones y SQLite                   | `database/migrations`, `database/jornada3.sqlite`                                                                                   |

## APIs y límites

| Grupo        | Prefijo             | Throttle (por IP)        | Controlador             |
| ------------ | ------------------- | ------------------------ | ----------------------- |
| Unidades     | `/api/unidades`     | `unidades` — 120/min     | `UnidadController`      |
| Responsables | `/api/responsables` | `responsables` — 120/min | `ResponsableController` |
| Solicitudes  | `/api/solicitudes`  | `solicitudes` — 120/min  | `SolicitudController`   |

Listados inválidos (`activo`, `estado`, `responsable`, `page`, `per_page`): **422** con `message` y `errors` (incremento responsables). Recursos inexistentes en URL de detalle o PATCH de estado/asignación: **404** donde la mini-spec lo indica.

### Solicitudes y responsables

- Alta de solicitud **no** persiste `responsable_id` del cliente; asignación vía `PATCH …/responsable`.
- Reglas de asignación en **`AsignarResponsableSolicitud`**; transiciones de estado en **`TransicionarEstadoSolicitud`** (matriz en `Solicitud::puedeTransicionarA`).
- `SolicitudResource` incluye `responsable: { id, nombre, activo } | null` en listado y detalle.

### Responsables

- Tabla `responsables` (`nombre` máx. 100, `activo`). Sin edición de nombre ni baja.
- Desactivar no borra asociaciones en `solicitudes.responsable_id`.

## Frontend

- **Inicio** (`Welcome.vue`): solo enlaces a unidades y solicitudes.
- **Mantenedores:** `UnidadesPanel`, `ResponsablesPanel`, `SolicitudesPanel` + `SolicitudDetalle`.
- Confirmaciones propias (`ConfirmDialog.vue`, `confirmacion.js`); sin `alert`/`confirm`/`prompt`.
- Estilos compartidos (`src/styles/unidades.css` y patrones `unidades-*`).

## Datos (resumen)

| Tabla          | Uso                                                                   |
| -------------- | --------------------------------------------------------------------- |
| `unidades`     | Catálogo con `codigo`, `nombre`, `activa`                             |
| `responsables` | Catálogo con `nombre`, `activo`                                       |
| `solicitudes`  | Casos con `unidad_id`, `responsable_id` nullable, tipo, estado, folio |

Pruebas automatizadas de API usan SQLite **en memoria** (`phpunit.xml`).

## Seguridad del laboratorio

| Control  | Comportamiento                               |
| -------- | -------------------------------------------- |
| CORS     | Orígenes locales (p. ej. 8000, 5173/5174)    |
| Origen   | POST/PUT/PATCH con origen no permitido → 403 |
| Límite   | 120 req/min por grupo API                    |
| Búsqueda | Escape de comodines `LIKE` en `q`            |

## Pruebas y análisis

- **Comando canónico:** `composer ci:check` — `npm run check`, `vue-tsc`, PHPStan (512M), Pint + Pest, luego `node --test tests/Unit/*.test.mjs` (contrato en `mini-spec-ci-j4.md`). El workflow `.github/workflows/tests.yml` ejecuta la misma batería tras `migrate --force` en SQLite efímero; `npm run build` es paso separado al final del job.
- **Pest:** `tests/Feature/test-Unidad*.php`, `test-ResponsableApiTest.php`, `test-SolicitudApiTest.php`, `test-InicioTest.php`, Unit PHP (**124** tests en rama j4).
- **Node:** `tests/Unit/*.test.mjs` (cliente HTTP, APIs de dominio, `cargaListado`, inspección de fuentes Vue; **40** tests tras profundización en working tree).
- **Planes:** `pruebas/test-unidades.md`, `test-solicitudes.md`, `test-inicio.md`, **`test-responsables.md`**, **`pruebas-aceptacion-jornada3.md`**.
- **PHPStan** nivel 7 sobre `app/`.

Estado de aceptación, pendientes j4 y auditoría consolidada: `continuidad.md`, `jornada4/informe-auditoria.md`.

## Arranque local

Backend: `php artisan serve --host=127.0.0.1 --port=8000`

Frontend: `npm run dev`

Aplicación: `http://127.0.0.1:8000/`
