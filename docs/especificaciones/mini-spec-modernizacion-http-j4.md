# Mini-spec: modernización del transporte HTTP (jornada 4, Bloque 11)

Reglas del laboratorio en [`AGENTS.md`](../../AGENTS.md). Contratos de API Laravel, pantallas y semántica del cliente **post Bloque 8** sin cambio funcional: [`mini-spec-calidad-j4.md`](mini-spec-calidad-j4.md), [`mini-spec-unidades.md`](mini-spec-unidades.md), [`mini-spec-responsables.md`](mini-spec-responsables.md), [`mini-spec-solicitudes.md`](mini-spec-solicitudes.md).

**Este incremento no modifica** rutas `/api/*`, códigos HTTP del servidor, Form Requests, ni la forma del JSON de validación **422** (`message`, `errors`).

## Objetivo

Extraer el **transporte HTTP común** a un módulo dedicado sin alterar el comportamiento observable del cliente ni los contratos que consumen Vue/Inertia y las pruebas Node.

Tras Bloque 8, la función compartida clasifica respuestas con `kind`: `validation`, `http`, `connection` y **`protocol`** (200/201 con JSON inválido o sin `data`). Bloque 11 **mueve** esa lógica; **no la redefine**.

### Resultado esperado en el árbol

| Artefacto                         | Responsabilidad                                                                                                                                                                                              |
| --------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `src/services/httpClient.js`      | `export async function requestJson(path, options)` — `fetch`, cabecera `Accept: application/json`, parseo JSON, normalización de errores y éxito según [`mini-spec-calidad-j4.md`](mini-spec-calidad-j4.md). |
| `src/services/unidadesApi.js`     | Funciones de dominio unidades: URLs `/api/unidades`, query (`q`, `estado`, `page`, `per_page`), cuerpos `POST`/`PATCH`. Delega transporte en `requestJson`.                                                  |
| `src/services/responsablesApi.js` | Rutas `/api/responsables` y mutaciones; mismo patrón.                                                                                                                                                        |
| `src/services/solicitudesApi.js`  | Rutas `/api/solicitudes` (incl. `PATCH …/responsable`); mismo patrón.                                                                                                                                        |

Los servicios de dominio **conservan** construcción de rutas relativas, `URLSearchParams`, métodos HTTP y payloads JSON de negocio. **No** se introduce una capa genérica de “casos de uso” ni repositorios abstractos.

## API del cliente — `requestJson`

### Firma

```text
requestJson(path: string, options?: RequestInit): Promise<ResultadoNormalizado>
```

- `path`: ruta relativa (p. ej. `/api/unidades?page=1`), coherente con el uso actual de `fetch` en el laboratorio.
- `options`: se fusiona con cabeceras por defecto; el llamador puede añadir `method`, `body`, cabeceras extra.

### Comportamiento (paridad con Bloque 8)

| Condición                                               | `ok`    | `kind`       | Notas                                      |
| ------------------------------------------------------- | ------- | ------------ | ------------------------------------------ |
| `fetch` lanza                                           | `false` | `connection` | Mensaje en español existente               |
| HTTP **422**                                            | `false` | `validation` | `message`, `errors` del cuerpo             |
| `response.ok` y cuerpo con `data`                       | `true`  | —            | Devuelve `data`, `meta` opcional, `status` |
| `response.ok` y JSON inválido, sin objeto, o sin `data` | `false` | `protocol`   | Sin regresión respecto a U6b               |
| Otro HTTP con respuesta                                 | `false` | `http`       | `status`, `message`                        |

### Políticas heredadas (sin cambio)

- **Sin reintentos automáticos** en escrituras.
- **Sin librerías nuevas** (npm/composer): solo `fetch` nativo.
- **Sin utilidades auxiliares** fuera del módulo cliente HTTP salvo lo estrictamente necesario para implementar `requestJson` (p. ej. factories internas `validationResult` / `protocolResult` — preferible privadas dentro de `httpClient.js`, no en `src/utils` nuevo).

### Exclusión explícita (heredada de calidad j4)

Endpoints con **204 No Content** u otros cuerpos vacíos **intencionales** quedan **fuera** de `requestJson` tal como está definido hoy. Requieren contrato y función dedicados en un hito posterior. Referencia: sección «Exclusión explícita» en [`mini-spec-calidad-j4.md`](mini-spec-calidad-j4.md). El laboratorio **no** expone rutas API 204 en el alcance actual.

## Compatibilidad y alias temporal

### `requestUnidades`

Nombre histórico usado por `responsablesApi.js`, `solicitudesApi.js`, `tests/Unit/test-unidadesApi.test.mjs` y documentación j3/j4.

Hasta que no queden importadores que dependan del nombre:

- `unidadesApi.js` **reexporta** `requestUnidades` como alias de `requestJson` (reexport directo o wrapper `@deprecated` de una línea que delega en `requestJson` sin cambiar el contrato de retorno).

**No** duplicar la implementación del cliente en `unidadesApi.js`.

### Consumidores que deben seguir funcionando sin cambio de contrato de retorno

- Paneles Vue que ramifican `if (!resultado.ok)`.
- Pruebas Node U6 / U6b y suites `test-responsablesApi`, `test-solicitudesApi` (regresión vía el mismo transporte).

La migración preferida de imports internos: `import { requestJson } from './httpClient.js'` en APIs de dominio; tests pueden seguir usando `requestUnidades` desde `unidadesApi.js` si el diff es menor.

## Alcance

| Incluye                                                                                                        | No incluye                                              |
| -------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------- |
| Crear `httpClient.js` y mover helpers de validación HTTP / conexión / protocolo                                | Axios, ky, ofetch u otros clientes                      |
| Actualizar `unidadesApi.js`, `responsablesApi.js`, `solicitudesApi.js` para usar `requestJson`                 | Cambiar URLs, query o cuerpos de negocio                |
| Alias `requestUnidades` en `unidadesApi.js` mientras haya referencias en tests/docs                            | Refactor de paneles Vue salvo import roto               |
| Ajustar imports en `tests/Unit/*.test.mjs` si el módulo export cambia                                          | Backend Laravel, migraciones, CI nueva (ya en Bloque 9) |
| Actualizar referencias en `docs/arquitectura.md` si el Implementador/orquestador lo encarga en el mismo bloque | Soporte 204 en el cliente genérico                      |

## Criterios de aceptación

| ID  | Criterio                                                                                                                                                             |
| --- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| M1  | Existe `src/services/httpClient.js` con export público `requestJson`; la lógica de `kind` es equivalente a la de `requestUnidades` post commit `648e0f3` (Bloque 8). |
| M2  | `unidadesApi.js`, `responsablesApi.js` y `solicitudesApi.js` construyen URLs y opciones como antes; solo cambia el import del transporte.                            |
| M3  | `requestUnidades` sigue exportándose desde `unidadesApi.js` y delega en `requestJson` (misma firma y objeto retornado).                                              |
| M4  | **Sin paquetes nuevos** en `package.json` / `composer.json` por este hito.                                                                                           |
| M5  | `node --test tests/Unit/*.test.mjs` — **todos verdes**, incluidos U6, U6b y regresión en responsables/solicitudes.                                                   |
| M6  | `composer ci:check` y `npm run build` — verdes (alineado con [`mini-spec-ci-j4.md`](mini-spec-ci-j4.md)).                                                            |
| M7  | Contratos API Laravel y mensajes 422 del servidor — **sin cambio** verificable por Feature tests existentes si se ejecutan en el bloque.                             |

## Pruebas

### Automatizadas Node (obligatorias)

| Suite                                      | Rol en Bloque 11                                                                                    |
| ------------------------------------------ | --------------------------------------------------------------------------------------------------- |
| `tests/Unit/test-unidadesApi.test.mjs`     | U6 / U6b sobre transporte (import `requestUnidades` y/o `requestJson` según plan de implementación) |
| `tests/Unit/test-responsablesApi.test.mjs` | Regresión indirecta del cliente compartido                                                          |
| `tests/Unit/test-solicitudesApi.test.mjs`  | Idem                                                                                                |

El Implementador puede **mantener** U6 en `test-unidadesApi.test.mjs` o **mover/ampliar** casos equivalentes a `tests/Unit/test-httpClient.test.mjs` si el diff global es menor; en cualquier caso debe quedar cobertura explícita de los mismos escenarios que [`mini-spec-calidad-j4.md`](mini-spec-calidad-j4.md) §Pruebas.

### Manuales

Opcional en Bloque 11: humo en navegador (`/unidades`, `/responsables`, `/solicitudes`). No sustituye Node ni `ci:check`.

## Trazabilidad

| Referencia                                                                     | Relación                                                           |
| ------------------------------------------------------------------------------ | ------------------------------------------------------------------ |
| **H-03** / **P2** ([`auditoria-inicial.md`](../jornada4/auditoria-inicial.md)) | Cierra deuda de cliente compartido mal ubicado en `unidadesApi`.   |
| Bloque 8 (`648e0f3`)                                                           | Define semántica `protocol`; Bloque 11 **no** la reabre.           |
| Bloque 9 (`9bc0cca`)                                                           | CI local; verificación post-refactor.                              |
| Decisión de nombres                                                            | [`decision-cliente-http.md`](../jornada4/decision-cliente-http.md) |
| Plan de ejecución                                                              | [`plan-modernizacion.md`](../jornada4/plan-modernizacion.md)       |

## Fuera de alcance

Throttle 429 (H-04), autenticación, endpoints 204, extracción adicional a capas de dominio, cambios en `ConfirmDialog` o confirmaciones, commits (orquestador).
