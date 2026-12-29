# Plan: modernización HTTP (Bloque 11)

**Documentación Bloque 10** — ejecución por Implementador tras «Continúa» del orquestador.  
Rama: `j4/calidad-modernizacion`. Línea base de comportamiento: Bloque 8 (`648e0f3`). CI: Bloque 9 (`9bc0cca`).

Especificación: [`mini-spec-modernizacion-http-j4.md`](../especificaciones/mini-spec-modernizacion-http-j4.md).  
Decisión de nombres: [`decision-cliente-http.md`](decision-cliente-http.md).  
Semántica `kind` (sin redefinir): [`mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md).  
Reglas globales: [`AGENTS.md`](../../AGENTS.md).

## Objetivo del plan

Mover el transporte HTTP compartido a `httpClient.js` (`requestJson`) cerrando **H-03**, sin regresión en U6/U6b ni en suites de responsables/solicitudes, y sin tocar contratos API Laravel.

## Orden de implementación (Bloque 11)

Ejecutar en este orden para minimizar estados rotos intermedios.

| Paso  | Acción                                                                                                                                                                                                 | Criterio de salida                                                                                                                                              |
| ----- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **1** | Crear `src/services/httpClient.js` con `export async function requestJson(path, options)`.                                                                                                             | Archivo nuevo; aún no se elimina código duplicado de `unidadesApi.js` hasta paso 2.                                                                             |
| **2** | Mover a `httpClient.js` (como funciones internas o co-ubicadas) los helpers de resultado: validación (**422**), **http**, **connection**, **protocol** — copia fiel del comportamiento post-`648e0f3`. | Misma matriz `kind` que [`mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md); cabecera `Accept: application/json`; sin retry en escrituras. |
| **3** | Refactorizar `unidadesApi.js`: funciones de dominio llaman `requestJson`; eliminar implementación duplicada de transporte.                                                                             | `listarUnidades`, `crearUnidad`, etc. sin cambio de firmas públicas de dominio.                                                                                 |
| **4** | Añadir en `unidadesApi.js` **alias** `export { requestJson as requestUnidades }` o wrapper `requestUnidades` que delegue en `requestJson` (una sola implementación).                                   | Tests que importan `requestUnidades` desde `unidadesApi.js` siguen compilando.                                                                                  |
| **5** | `responsablesApi.js`: sustituir `import { requestUnidades } from './unidadesApi.js'` por `import { requestJson } from './httpClient.js'` (preferido) y reemplazar llamadas.                            | Sin cambio de URLs ni métodos.                                                                                                                                  |
| **6** | `solicitudesApi.js`: mismo cambio que paso 5.                                                                                                                                                          | Incluye `PATCH /api/solicitudes/{id}/responsable`.                                                                                                              |
| **7** | Actualizar tests Node según **diff mínimo** (ver §Pruebas).                                                                                                                                            | `node --test tests/Unit/*.test.mjs` verde.                                                                                                                      |
| **8** | (Opcional documentación) Actualizar `docs/arquitectura.md` si describe el cliente solo en `unidadesApi.js`.                                                                                            | Coherencia con árbol; no bloquea cierre si el orquestador difiere el doc.                                                                                       |
| **9** | Verificaciones de cierre (§Verificaciones).                                                                                                                                                            | Evidencia en informe j4 tipo `resultado-modernizacion.md` si el orquestador lo pide.                                                                            |

**No** crear utilidades en otros directorios. **No** añadir dependencias.

## Lista de consumidores

### Código de aplicación (`src/services/`)

| Módulo                                                        | Uso actual                                      | Cambio Bloque 11                                                    |
| ------------------------------------------------------------- | ----------------------------------------------- | ------------------------------------------------------------------- |
| [`unidadesApi.js`](../../src/services/unidadesApi.js)         | Define `requestUnidades` + dominio unidades     | Transporte → `httpClient`; dominio intacto; alias `requestUnidades` |
| [`responsablesApi.js`](../../src/services/responsablesApi.js) | Import `requestUnidades` desde `unidadesApi.js` | Import `requestJson` desde `httpClient.js`                          |
| [`solicitudesApi.js`](../../src/services/solicitudesApi.js)   | Idem                                            | Idem                                                                |

Los paneles Vue importan funciones de dominio (`listarUnidades`, etc.), no el cliente HTTP directamente — **no** deberían requerir cambios si los `*Api.js` mantienen firmas.

### Pruebas Node (`tests/Unit/*.test.mjs`)

| Archivo                                                                           | Relación con el cliente                                                                       |
| --------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------- |
| [`test-unidadesApi.test.mjs`](../../tests/Unit/test-unidadesApi.test.mjs)         | Import directo de `requestUnidades` (y posiblemente funciones dominio); casos **U6**, **U6b** |
| [`test-responsablesApi.test.mjs`](../../tests/Unit/test-responsablesApi.test.mjs) | Regresión vía `responsablesApi`                                                               |
| [`test-solicitudesApi.test.mjs`](../../tests/Unit/test-solicitudesApi.test.mjs)   | Regresión vía `solicitudesApi`                                                                |
| `test-inicio.test.mjs`                                                            | Sin dependencia del cliente HTTP de APIs (verificar solo si falla import indirecto)           |

No hay otros `tests/Unit/*.test.mjs` que importen `unidadesApi` según el árbol actual (dic 2026).

### Documentación con referencias a `requestUnidades`

Actualizar en el mismo bloque solo si el Implementador toca esos archivos o el orquestador lo encarga: `docs/pruebas/test-unidades.md`, informes j4 que citen la ubicación del cliente. La mini-spec de calidad puede seguir nombrando `requestUnidades` como alias hasta un hito de limpieza documental.

## Pruebas — estrategia de diff mínimo

| Opción            | Cuándo usar                                                                                                                                                                        |
| ----------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **A (preferida)** | Mantener U6/U6b en `test-unidadesApi.test.mjs` importando `requestUnidades` desde `unidadesApi.js` (alias). Solo ajustar si el export cambia de forma.                             |
| **B**             | Crear `tests/Unit/test-httpClient.test.mjs` con casos equivalentes a U6/U6b importando `requestJson`; dejar en `test-unidadesApi` pruebas de **dominio** (URLSearchParams, rutas). |

Regla: **no** reducir cobertura de `validation`, `http`, `connection`, `protocol` ni éxito con `data`.

Tras cualquier opción, ejecutar la suite completa Node, no solo unidades:

```text
node --test tests/Unit/*.test.mjs
```

## Verificaciones de cierre

| Orden | Comando                                                                                        | Propósito                                                                                           |
| ----- | ---------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------- |
| 1     | `node --test tests/Unit/*.test.mjs`                                                            | Cliente y APIs de dominio (H-03, U6/U6b)                                                            |
| 2     | `composer ci:check`                                                                            | PHPStan, Pint, Pest, paridad CI j4 ([`mini-spec-ci-j4.md`](../especificaciones/mini-spec-ci-j4.md)) |
| 3     | `npm run build`                                                                                | Assets Vite sin rotura de imports                                                                   |
| 4     | (Opcional) Navegador en `http://127.0.0.1:8000` — `/unidades`, `/responsables`, `/solicitudes` | Humo manual; no sustituye 1–3                                                                       |

El Implementador debe **pegar salida** de 1–3 en el informe de bloque; el Documentador no afirma verde sin esa evidencia.

## Trazabilidad

| ID / hito                                                           | Relación                                                                                       |
| ------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| **H-03**                                                            | Cliente compartido; este plan es el cierre estructural.                                        |
| **P2** ([`informe-auditor-inicial.md`](informe-auditor-inicial.md)) | Misma deuda; nombre acordado `httpClient` / `requestJson`.                                     |
| **Bloque 8** (`648e0f3`)                                            | Fix **`protocol`**; Bloque 11 **no** modifica reglas de éxito 2xx — solo ubicación del código. |
| **Bloque 9** (`9bc0cca`)                                            | `composer ci:check` incluye Node; usar como barrera de regresión.                              |
| **Exclusión 204**                                                   | Heredada de mini-spec calidad; no abordar en Bloque 11.                                        |

## Riesgos y mitigación

| Riesgo                                        | Mitigación                                                           |
| --------------------------------------------- | -------------------------------------------------------------------- |
| Divergencia accidental alias vs `requestJson` | Una sola implementación en `httpClient.js`; alias sin lógica propia. |
| Import circular `httpClient` ↔ `*Api`         | Cliente sin importar dominio; solo `fetch` y normalización.          |
| Tests importan ruta antigua                   | Mantener reexport `requestUnidades` hasta limpieza explícita.        |

## Fuera de alcance Bloque 11

Commits (orquestador), push GA, throttle 429, renombrado masivo en docs j3, eliminación del alias `requestUnidades` (puede ser Bloque posterior), cambios backend.

## Próximo paso operativo

Orquestador delega **Implementador** con este plan y la mini-spec; tras evidencia verde, **Auditor** revisa diff; **Documentador** actualiza `estado-orquestacion.md` si el orquestador lo solicita en Bloque posterior.
