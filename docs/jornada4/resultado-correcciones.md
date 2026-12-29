# Resultado — Bloque 8 (cliente HTTP / `protocol`)

**Rama:** `j4/calidad-modernizacion`  
**Norma:** [`mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md), [`plan-correcciones.md`](plan-correcciones.md)

## Objetivo

Corregir falsa positividad en HTTP 200/201 cuando el cuerpo no es JSON válido o no incluye `data` (contrato Resource del laboratorio).

## Archivos tocados

| Archivo                                | Cambio                                                                        |
| -------------------------------------- | ----------------------------------------------------------------------------- |
| `src/services/unidadesApi.js`          | `protocolResult`; en `response.ok`, comprobar `body` antes de devolver éxito  |
| `tests/Unit/test-unidadesApi.test.mjs` | Nuevo caso **U6b** (protocol + éxito con `data`); U6 sin cambio de aserciones |
| `docs/pruebas/test-unidades.md`        | Fila U6 ampliada con subcasos `protocol` y referencia U6b                     |

**Sin cambios:** `apiClient.js` (no existe / fuera de alcance), backend, `responsablesApi.js`, `solicitudesApi.js` (siguen importando `requestUnidades`).

## TDD — fallo antes del fix

Comando:

```text
node --test tests/Unit/test-unidadesApi.test.mjs
```

Salida (U6b falló; U5 y U6 en verde):

```text
✔ U5 listarUnidades trims q and omits the parameter when it is blank
✔ U6 requestUnidades distinguishes success, validation, http and connection errors
✖ U6b requestUnidades treats invalid JSON and 2xx without data as protocol
ℹ tests 3
ℹ pass 2
ℹ fail 1
```

Aserción: `jsonInvalido200.ok` era `true` (esperado `false`).

## Fix resumido

En `requestUnidades`, si `response.ok` y (`body === null`, `body` no es objeto, o `!Object.hasOwn(body, 'data')`) → `kind: 'protocol'`, `errors: null`, mensaje: «La respuesta del servidor no tiene el formato esperado.»

## Pruebas ejecutadas (post-fix)

### `node --test tests/Unit/test-unidadesApi.test.mjs`

```text
ℹ tests 3
ℹ pass 3
ℹ fail 0
```

### `node --test tests/Unit/test-responsablesApi.test.mjs`

```text
ℹ tests 14
ℹ pass 14
ℹ fail 0
```

### `node --test tests/Unit/test-solicitudesApi.test.mjs`

```text
ℹ tests 11
ℹ pass 11
ℹ fail 0
```

### `node --test tests/Unit/*.test.mjs` (suite completa)

```text
ℹ tests 34
ℹ pass 34
ℹ fail 0
ℹ duration_ms ~208
```

Incluye U6b y el resto de casos IU/RU/SU/U documentados en j4.

## Decisión `data: null`

Si el JSON parseable es `{ "data": null }`, la propiedad `data` **existe** → el cliente devuelve **`ok: true`** con `data: null`. El mini-spec trata como protocolo la **ausencia** de `data`, no un valor nulo explícito. No hay ruta API del laboratorio que devuelva `data: null` en 2xx; sin test dedicado.

## Casos U6b cubiertos

| Subcaso       | Mock                        | Resultado                                       |
| ------------- | --------------------------- | ----------------------------------------------- |
| JSON inválido | 200 / 201, `json()` lanza   | `protocol`, `errors: null`                      |
| Sin `data`    | 200 `{}`, 201 `{ message }` | `protocol`                                      |
| Éxito         | 200 `{ data, meta }`        | `ok: true`                                      |
| Regresión     | U6: 422, 404, red           | Sin cambio (`validation`, `http`, `connection`) |

U6b restaura `globalThis.fetch` en `finally`.

## Pendiente / no ejecutado en este bloque

| Verificación        | Estado                                                                  |
| ------------------- | ----------------------------------------------------------------------- |
| `php artisan test`  | No ejecutado (solo cliente JS; sin cambio servidor)                     |
| `composer ci:check` | Pendiente orquestador/auditor (puede fallar por formato docs j4 previo) |
| Migraciones         | No aplicadas (prohibido destructivo)                                    |
| Commit / push       | Orquestador tras revisión Auditor                                       |

## Texto para auditor

- Defecto 200/201 con `body === null` o JSON sin `data` cerrado: ahora `ok: false`, `kind: 'protocol'`.
- A1–A4 del mini-spec cubiertos en U6 + U6b; A5–A6 sin cambio de comportamiento en escrituras ni backend.
- Consumidores `responsablesApi` / `solicitudesApi` heredan el fix vía `requestUnidades`.
- Suite Node: **34/34** pass tras el fix.
