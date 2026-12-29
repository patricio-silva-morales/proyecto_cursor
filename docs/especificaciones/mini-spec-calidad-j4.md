# Mini-spec: calidad del cliente HTTP (jornada 4)

Reglas comunes del laboratorio en [`AGENTS.md`](../../AGENTS.md). Contratos de API y pantallas sin cambio en este incremento: [`mini-spec-unidades.md`](mini-spec-unidades.md), [`mini-spec-responsables.md`](mini-spec-responsables.md), [`mini-spec-solicitudes.md`](mini-spec-solicitudes.md), [`mini-spec-ui.md`](mini-spec-ui.md), [`mini-spec-navegacion.md`](mini-spec-navegacion.md). Transporte JSON compartido en **`src/services/httpClient.js`** (`requestJson`); módulos de dominio (`unidadesApi.js`, `responsablesApi.js`, `solicitudesApi.js`) y el alias **`requestUnidades`** — ver [`arquitectura.md`](../arquitectura.md).

**Este documento no modifica** rutas `/api/*`, códigos HTTP del servidor ni la forma del JSON de validación **422** (`message`, `errors`).

### Nota post-modernización (Bloque 11, j4)

El transporte JSON compartido vive en **`src/services/httpClient.js`** (`requestJson`). Los módulos `unidadesApi.js`, `responsablesApi.js` y `solicitudesApi.js` delegan en él. **`requestUnidades`** en `unidadesApi.js` se mantiene como **alias** de compatibilidad (reexport hacia `requestJson`). La semántica de `kind` (`protocol`, `validation`, `http`, `connection`) definida aquí aplica al resultado de `requestJson`. Detalle estructural: [`mini-spec-modernizacion-http-j4.md`](mini-spec-modernizacion-http-j4.md) y [`arquitectura.md`](../arquitectura.md).

## Objetivo

Que el operador reciba un resultado coherente cuando el servidor responde con HTTP aparentemente exitoso pero el cuerpo no cumple el contrato JSON esperado en los endpoints actuales, y que los informes de j4 distingan pruebas ejecutadas de pendientes.

## Historias de usuario

| Actor        | Historia                                                                                                                                        | Criterio                                                                                                                                                                                                     |
| ------------ | ----------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Operador** | Ante respuesta inválida del servidor (JSON corrupto, cuerpo sin `data` en 200/201 cuando se espera recurso o listado estándar Laravel Resource) | La aplicación **no** trata la operación como éxito; muestra un mensaje comprensible en español.                                                                                                              |
| **Operador** | Al cancelar o cuando falla la operación                                                                                                         | Los datos del formulario se conservan (cuberto por [`mini-spec-confirmaciones.md`](mini-spec-confirmaciones.md): cancelar conserva datos; ante error de API, paneles ya ramifican con `if (!resultado.ok)`). |
| **Revisor**  | Al leer informes j4                                                                                                                             | Queda claro qué pruebas **se ejecutaron** (con salida citada) frente a lo **pendiente** o fuera de alcance del hito.                                                                                         |

## Cliente HTTP — endpoints JSON actuales (`/api/*`)

Aplica a las peticiones JSON `/api/*` que resuelve **`requestJson`** en `src/services/httpClient.js`, usadas desde `unidadesApi.js`, `responsablesApi.js` y `solicitudesApi.js`. **`requestUnidades`** en `unidadesApi.js` es **alias** de compatibilidad (reexport hacia `requestJson`).

### Cuándo no es éxito

| Situación                                                                                                                            | HTTP      | Tratamiento cliente                                     |
| ------------------------------------------------------------------------------------------------------------------------------------ | --------- | ------------------------------------------------------- |
| Cuerpo no parseable como JSON                                                                                                        | 200 o 201 | **No** es éxito → `kind: 'protocol'`                    |
| JSON parseable pero **sin** propiedad `data` cuando se espera recurso o listado estándar (respuesta típica Resource del laboratorio) | 200 o 201 | **No** es éxito → `kind: 'protocol'`                    |
| Validación Laravel                                                                                                                   | 422       | Sin cambio → `kind: 'validation'` (`message`, `errors`) |
| Otro error HTTP con respuesta                                                                                                        | ≠ 422     | Sin cambio → `kind: 'http'`                             |
| Fallo de red / `fetch` lanza                                                                                                         | —         | Sin cambio → `kind: 'connection'`                       |

### Resultado normalizado — `kind: 'protocol'`

```json
{
  "ok": false,
  "kind": "protocol",
  "status": <número HTTP 200 o 201>,
  "message": "<texto comprensible en español>",
  "errors": null
}
```

El mensaje debe indicar que la respuesta del servidor no tiene el formato esperado (sin exponer stack ni detalles internos).

### Políticas que se mantienen

- **Sin reintentos automáticos** en escrituras (`POST`, `PATCH`, `PUT`).
- **UI:** no cerrar formularios ni mostrar éxito cuando `ok === false`, incluido `protocol` (igual que `validation`, `http`, `connection`). Los paneles ya dependen de `resultado.ok`; este hito corrige el cliente para que `ok` sea fiable en 200/201 anómalos.
- **Contratos 422 / http / connection:** misma forma documentada en U6 y en `docs/pruebas/test-unidades.md`; solo se añade la rama `protocol`.

### Exclusión explícita

Endpoints futuros con **204 No Content** u otros cuerpos vacíos intencionales requieren **contrato separado** (función o rama dedicada). **Fuera** de este incremento: hoy no hay rutas API 204 en el laboratorio.

## Alcance de implementación

### Bloque 8 (hecho — commit `648e0f3`)

| Incluye                                                                                                                    | No incluye (en ese hito)                                                   |
| -------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| Corrección mínima de semántica `kind: 'protocol'` (entonces en `requestUnidades` / `unidadesApi.js`)                       | Cambiar rutas, controladores, Form Requests ni respuestas 422 del servidor |
| Ampliación de pruebas Node en `tests/Unit/test-unidadesApi.test.mjs` (U6b; criterio U6 en `docs/pruebas/test-unidades.md`) | Cambios de UI salvo fallo confirmado post-fix                              |
| Verificación de que consumidores heredan el comportamiento vía el mismo export                                             | Extracción del transporte a módulo común (planificado Bloque 11)           |

### Bloque 11 (hecho — commit `75b1f75`)

| Incluye                                                                                                                    | No incluye                                                                 |
| -------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| `src/services/httpClient.js` con `requestJson`; dominio en APIs por recurso; **alias** `requestUnidades` sin romper firmas | Paquetes nuevos, rutas 204, cambio de contratos 422 / mensajes del backend |
| Paridad de `kind` respecto a Bloque 8; suite Node **34/34**                                                                | Reintentos automáticos en escrituras                                       |

## Pruebas (criterios `node:test`)

Ubicación referencia: `tests/Unit/test-unidadesApi.test.mjs` (caso U6 y ampliaciones del Bloque 8).

| Caso                   | Mock `fetch`                                                | Aserciones esperadas                                                |
| ---------------------- | ----------------------------------------------------------- | ------------------------------------------------------------------- |
| **Éxito válido**       | 200, JSON `{ data: [...] }` o `{ data: {...}, meta?: ... }` | `ok: true`, `data` presente                                         |
| **JSON inválido**      | 200 o 201, `json()` lanza o cuerpo no JSON                  | `ok: false`, `kind: 'protocol'`, `errors: null`, `status` coherente |
| **Sin `data` en 2xx**  | 200/201, JSON `{}` o `{ message: '...' }` sin `data`        | `ok: false`, `kind: 'protocol'`                                     |
| **Regresión 422**      | 422, `message` + `errors`                                   | `ok: false`, `kind: 'validation'` (comportamiento actual U6)        |
| **Regresión HTTP**     | p. ej. 404 con `message`                                    | `ok: false`, `kind: 'http'` (comportamiento actual U6)              |
| **Regresión conexión** | `fetch` lanza                                               | `ok: false`, `kind: 'connection'`                                   |

Ejecución local: `node --test tests/Unit/test-unidadesApi.test.mjs` (suite completa `tests/Unit/*.test.mjs` opcional tras el fix).

**Informes j4:** el Implementador debe pegar salida de Node en `docs/jornada4/resultado-correcciones.md`; el Auditor marca en `revision-correcciones.md` qué casos quedaron ejecutados vs pendientes (p. ej. Pest completo, `composer ci:check`).

## Aceptación

- A1 — 200/201 con JSON inválido → `protocol`, UI no éxito.
- A2 — 200/201 sin `data` → `protocol`.
- A3 — 200/201 con `data` → `ok: true` (sin regresión).
- A4 — 422 / 404 / red → mismos `kind` que antes (U6).
- A5 — Sin reintentos automáticos en POST/PATCH/PUT.
- A6 — Sin cambio en contratos HTTP del backend ni en mensajes 422 de Laravel.

## Fuera de alcance

Autenticación, throttle 429 (véase H-04 en [`auditoria-inicial.md`](../jornada4/auditoria-inicial.md)), endpoints 204, migraciones, paquetes nuevos. (La extracción a `httpClient.js` ya se realizó en Bloque 11.)

## Trazabilidad

- **H-03:** semántica `protocol` cerrada en Bloque 8; estructura **`httpClient.js`** + alias `requestUnidades` cerrada en Bloque 11 (`75b1f75`).
- Plan de ejecución: [`plan-correcciones.md`](../jornada4/plan-correcciones.md).
