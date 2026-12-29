# Coherencia de contratos — Responsables ↔ Solicitudes (P4)

**Fecha:** 2026-12-29  
**Alcance:** contraste documentación ↔ API ↔ cliente ↔ UI en dos operaciones transversales: **PATCH asignación** y **GET listado** con filtros `estado` + `responsable`.  
**Fuera de alcance:** experimentos de red y carreras (informe P2 [`robustez-red.md`](robustez-red.md)); no se alteran mini-specs ni `reglas-asignacion.md`.

**Norma de lectura:** las mini-specs en `docs/especificaciones/` definen el contrato; este informe describe alineación u observaciones entre capas **sin modificar** reglas.

---

## 1. Capas revisadas

| Capa               | Artefactos                                                                                                                                                                                                           |
| ------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Contrato           | [`mini-spec-responsables.md`](../../especificaciones/mini-spec-responsables.md), [`mini-spec-solicitudes.md`](../../especificaciones/mini-spec-solicitudes.md), [`reglas-asignacion.md`](../../reglas-asignacion.md) |
| Rutas              | `routes/api.php` — `PATCH /api/solicitudes/{solicitud}/responsable`, `GET /api/solicitudes`                                                                                                                          |
| Validación entrada | `UpdateSolicitudResponsableRequest`, `IndexSolicitudRequest`                                                                                                                                                         |
| Dominio            | `SolicitudController::updateResponsable` / `index`, `AsignarResponsableSolicitud`                                                                                                                                    |
| Salida JSON        | `SolicitudResource` (+ `ResponsableResource` anidado)                                                                                                                                                                |
| Cliente            | `solicitudesApi.js`, `responsablesApi.js`, `solicitudes.js` (`consultaListado` / `queryListado`)                                                                                                                     |
| UI                 | `SolicitudesPanel.vue`, `SolicitudesTable.vue`, `SolicitudDetalle.vue`, `SelectorResponsables.vue`, página `Solicitudes.vue`                                                                                         |

---

## 2. Matriz — `PATCH /api/solicitudes/{id}/responsable`

| Dimensión                             | Detalle                                                                                                                                                                                                                                                                                                                                                                                                                        |
| ------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Entrada**                           | Cuerpo JSON `{ "responsable_id": <entero> }`. Ruta con id de solicitud (folio o clave según `Solicitud::buscar`). Throttle grupo solicitudes.                                                                                                                                                                                                                                                                                  |
| **Validación (Request)**              | `responsable_id`: `required`, `integer`. No valida existencia ni activo en el Form Request.                                                                                                                                                                                                                                                                                                                                    |
| **Validación (controlador + acción)** | Solicitud inexistente → 404 (`message`). Responsable inexistente (`Responsable::buscar`) → 404 (`Responsable no encontrado.`). Cerrada → 422 `errors.responsable_id`: «No se puede asignar una solicitud cerrada.» Inactivo → 422 «El responsable debe estar activo.» Estado no admisible → 422 «La solicitud no admite asignación en su estado actual.» Mismo responsable ya asignado → 200 idempotente (sin `update` extra). |
| **Resultado OK**                      | **200** `{ "data": <SolicitudResource> }` con `responsable`: `{ id, nombre, activo }`, `estado` sin cambio, demás campos intactos.                                                                                                                                                                                                                                                                                             |
| **Errores**                           | **404** sin `errors`: solicitud o responsable no encontrado (`message`). **422** con `message` + `errors.responsable_id[]` para reglas de negocio y formato (Request). Rechazo → sin persistir cambios (ver pruebas A5, RA2, RA4).                                                                                                                                                                                             |
| **Campos JSON usados por Vue**        | `data.responsable` (`id`, `nombre`, `activo`), `data.estado`, `data.folio`, `data.titulo` (coherencia listado/detalle). Errores: `errors.responsable_id[0]`, `message`. Envío: `asignarResponsableSolicitud(id, responsableId)` serializa `responsable_id`.                                                                                                                                                                    |
| **Evidencia pruebas (2026-12-29)**    | Pest: **A4**, **A5**, **A6**, **A7**, **RA1**, **RA2**, **RA2b**, **RA3**, **RA4**, **A12** (`tests/Feature/test-ResponsableApiTest.php`). Node: construcción PATCH en suite `solicitudesApi` (asignación).                                                                                                                                                                                                                    |

### Mini-spec ↔ implementación (asignación)

- [`mini-spec-responsables.md`](../../especificaciones/mini-spec-responsables.md) L54–58: obligatorio entero, activo, 422 en reglas/validación, **404** si solicitud o responsable inexistente en recurso/URL.
- Código: `UpdateSolicitudResponsableRequest` solo cubre tipo/obligatoriedad; **404** lo resuelve el controlador; reglas de negocio en `AsignarResponsableSolicitud`.
- UI: `SolicitudDetalle.vue` solo ofrece selector con `listarResponsables(..., activo: 'activos')` (`SelectorResponsables.vue`); no envía `null` (coherente con RA4 y mini-spec «sin desasignación»).

---

## 3. Matriz — `GET /api/solicitudes?estado=…&responsable=…&page=…&per_page=…`

| Dimensión                          | Detalle                                                                                                                                                                                                                                                                                                                                                                       |
| ---------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Entrada**                        | Query: `estado` (`todas` \| estados de solicitud), `responsable` (`todos` \| `sin_asignar` \| id numérico existente), `page` ≥ 1, `per_page` ∈ {10, 25, 50}. Entero en query de responsable se normaliza a string en `prepareForValidation`.                                                                                                                                  |
| **Validación**                     | `IndexSolicitudRequest`: `estado` en conjunto permitido; `responsable` custom — literales `todos`/`sin_asignar` o dígitos ≥ 1 con `Responsable::buscar` no nulo; `page`/`per_page` acotados. Cualquier incumplimiento → **422** `errors` por campo.                                                                                                                           |
| **Resultado OK**                   | **200** `{ "data": [ SolicitudResource, … ], "meta": { current_page, last_page, per_page, total } }`. Filtros `estado` y `responsable` aplicados en query **antes** de `paginate()` (`when` encadenados, orden `id` desc).                                                                                                                                                    |
| **Errores**                        | **422**: `responsable` (token inválido, id 0, id inexistente **999**), `estado`, `page`, `per_page` (**RF1**, **RF1b**, **RF2**). No hay 404 en listado por responsable inexistente en filtro (contraste con RA2b).                                                                                                                                                           |
| **Campos JSON usados por Vue**     | `data[]`: `folio`, `titulo`, `tipo`, `estado`, `responsable` (nullable), `unidad.{id,codigo,nombre}`. `meta.total`, `meta.current_page`, `meta.last_page`, `meta.per_page` → `Paginacion.vue`. Catálogo filtro: `listarResponsables` con `activo: 'todos'` en `SolicitudesPanel`. URL: `consultaListado` → props iniciales; `queryListado` + `router.get` al cambiar filtros. |
| **Evidencia pruebas (2026-12-29)** | Pest: **A9**, **A10**, **RF1**, **RF1b**, **RF2**, **RI16**, **L7** (`test-ResponsableApiTest.php`, `test-SolicitudApiTest.php`). Node: **SU8**, **SU18** (`test-solicitudesApi.test.mjs`).                                                                                                                                                                                   |

### Mini-spec ↔ implementación (listado)

- Ambas mini-specs exigen combinar `estado` + `responsable` **antes** de paginar y listados inválidos → **422**.
- `SolicitudController::index` coincide con ese orden semántico (filtros en builder, luego `paginate`).
- UI: `cambiarFiltro()` pone `page = 1` y recarga (mini-spec UI / RU11 en plan).

---

## 4. Comprobaciones transversales

### 4.1 `null` vs responsable informado

| Extremo                       | API (`SolicitudResource`)       | Etiqueta UI (`etiquetaResponsableSolicitud`) | `(inactivo)` en Table/Detalle                              |
| ----------------------------- | ------------------------------- | -------------------------------------------- | ---------------------------------------------------------- |
| Sin asignar                   | `responsable: null`             | «Sin asignar»                                | `v-if` inactivo no aplica                                  |
| Asignado activo               | `{ id, nombre, activo: true }`  | `nombre`                                     | no muestra sufijo                                          |
| Asignado inactivo (histórico) | `{ id, nombre, activo: false }` | `nombre`                                     | `v-if="responsable && !responsable.activo"` → «(inactivo)» |

**Clasificación:** alineado entre resource, helper y plantillas (**comportamiento compatible**).

### 4.2 Inactivo histórico (RI16, A10, A5)

- **RI16 / A10:** tras desactivar, GET detalle y listado conservan `responsable` con `activo: false`; filtro por id de inactivo devuelve filas (**A10**).
- **A5:** nueva asignación a inactivo → **422**; `responsable_id` previo no cambia.
- UI filtro: combo etiqueta ` (inactivo)` en opciones del catálogo (`SolicitudesPanel`); columna/detalle añaden «(inactivo)» solo en fila/detalle, no en combo de asignación (solo activos en selector).

### 4.3 404 vs 422 — RA2b vs RF1b

| Caso     | Operación                                 | Id 999                | Status esperado (mini-spec)             | Implementación                          | Prueba               |
| -------- | ----------------------------------------- | --------------------- | --------------------------------------- | --------------------------------------- | -------------------- |
| **RA2b** | PATCH asignación, responsable inexistente | `responsable_id: 999` | **404** (recurso no encontrado)         | `responsableNoEncontrado()`             | Ejecutada 2026-12-29 |
| **RF1b** | GET listado, filtro responsable           | `responsable=999`     | **422** (parámetro de listado inválido) | Regla custom en `IndexSolicitudRequest` | Ejecutada 2026-12-29 |

La asimetría está **citada en ambos lados** en [`mini-spec-responsables.md`](../../especificaciones/mini-spec-responsables.md) (asignación 404 vs listado 422) y en [`test-responsables.md`](../../pruebas/test-responsables.md) (filas RA2b y RF1b).

**Nota histórica:** en corrida j3-calidad se reportó RA2b en rojo (esperaba 404, obtenía 422). En la rama actual j4, Pest **RA2b** y **RF1b** están alineados con mini-spec (sin reclasificar como defecto actual).

**Clasificación:** **comportamiento compatible** (decisión de contrato explícita: mutación por recurso vs validación de query).

### 4.4 Filtros antes de paginar (A9, L7)

- **L7:** solo `estado=pendiente` — `meta.total` 11, primera página 10 ítems, segunda página 1 ítem pendiente.
- **A9:** `estado=pendiente` **y** `responsable=<id>` — mismas propiedades de paginación sobre subconjunto filtrado; además `sin_asignar` con `meta.total` 0 en escenario de prueba.

**Clasificación:** alineado spec ↔ controlador ↔ pruebas.

### 4.5 `meta.total` vs `data.length` (A9)

En página completa: `data.length` = `per_page` (10) mientras `meta.total` puede ser mayor (11 en A9). En última página: `data.length` = resto (1). La UI usa `meta` para paginación, no infiere total desde `data.length`.

**Clasificación:** **comportamiento compatible**.

### 4.6 `consultaListado` (SU18) vs API **RF1**

| Entrada URL `responsable`      | `consultaListado` (cliente)                                                                                           | Si se llama `listarSolicitudes` con ese valor   |
| ------------------------------ | --------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------- |
| `otro` (no numérico)           | normaliza a `todos` (**SU18**)                                                                                        | API **RF1** → 422 si se enviara literal `otro`  |
| `0`                            | normaliza a `todos` (dígito pero `< 1`)                                                                               | API **RF1** → 422                               |
| `999` (dígitos ≥ 1, no existe) | `consultaListado` conserva `999`; tras catálogo, `responsableFiltroTrasCatalogo` → `todos` + URL (`SolicitudesPanel`) | Si llegara a la API sin alinear: **RF1b** → 422 |
| `sin_asignar` / id válido      | conserva                                                                                                              | OK si existe                                    |

- **Cliente (dos fases):** (1) `consultaListado` — tokens sintácticamente inválidos → `todos` (**SU18**). (2) Tras cargar catálogo completo (`activo: todos`), ids numéricos no presentes en catálogo → `todos`, `page=1`, `sincronizarUrl` (**SU19**, panel **SU16**). El combo solo ofrece ids conocidos.
- **API:** sin cambio; validación estricta en cada GET (RF1/RF1b).

**Resolución D3 (2026-12-29):** decisión de producto — el bookmark con id inexistente **no** debe bloquear el listado con 422; se corrige en UI antes del primer `listarSolicitudes`. La API mantiene 422 para clientes que envíen el filtro inválido directamente.

**Clasificación D3:** **cerrado — comportamiento compatible** (capa URL tolerante + capa API estricta).

---

## 5. Resumen de diferencias clasificadas

| #   | Observación                                                                | Clasificación                                                                                                      |
| --- | -------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------ |
| D1  | RA2b (404) vs RF1b (422) para id inexistente según verbo/ruta              | **Comportamiento compatible** (contrato explícito)                                                                 |
| D2  | Validación de activo/cerrado en Action, no en Form Request de asignación   | **Comportamiento compatible** (mini-spec admite 422 tras búsqueda)                                                 |
| D3  | Id de filtro inexistente en URL vs API 422                                 | **Cerrado** — `responsableFiltroTrasCatalogo` + alineación en panel (SU19); ver §4.6                               |
| D4  | Informe j3 `pruebas-aceptacion-jornada3.md` aún describe RA2b/RF1b en rojo | **Documentación desactualizada** respecto al código j4 actual                                                      |
| D5  | A9 página 2 en UI con datos seed locales                                   | **Documentación desactualizada** en aceptación UI (parcial); API A9/L7 cubiertos en Pest con datos creados en test |

No se registran **defectos** abiertos en estas dos operaciones; D3 resuelto sin alterar contrato API.

---

## 6. Pruebas ejecutadas (2026-12-29)

Corridas referenciadas por el orquestador/implementador para este informe (filtros y asignación):

| Id                            | Archivo / suite                | Qué fija                              |
| ----------------------------- | ------------------------------ | ------------------------------------- |
| A4, A5, A6, RA2, RA2b         | `test-ResponsableApiTest.php`  | Asignación, rechazos, 404 responsable |
| A9, A10, RF1, RF1b, RF2, RI16 | idem                           | Listado, filtros, inactivo histórico  |
| L7                            | `test-SolicitudApiTest.php`    | Filtro `estado` antes de paginar      |
| SU18, **SU19** (+ SU8)        | `test-solicitudesApi.test.mjs` | URL cliente y filtro tras catálogo    |

_(No se re-ejecutaron en este turno de documentación; se citan como evidencia ya registrada en el plan [`test-responsables.md`](../../pruebas/test-responsables.md) y working tree j4.)_

---

## 7. Conclusión

Para **PATCH asignación** y **GET listado filtrado**, las capas revisadas están **coherentes** con las mini-specs vigentes: mismos campos JSON en resource y UI, reglas de inactivo/cerrado/sin desasignación reflejadas en `AsignarResponsableSolicitud` y componentes de solicitudes, distinción **404** vs **422** (**RA2b** / **RF1b**), y **D3** cerrado al alinear filtros de URL contra el catálogo antes de listar. Pendientes menores: notas históricas D4/D5 en documentación de aceptación.
