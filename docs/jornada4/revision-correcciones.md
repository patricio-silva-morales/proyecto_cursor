# Revisión independiente — Bloque 8 (cliente HTTP / `protocol`)

**Auditor:** j4-auditor (solo lectura + ejecución de pruebas Node)  
**Rama revisada:** `j4/calidad-modernizacion`  
**Norma:** [`mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md)  
**Referencia implementador:** [`resultado-correcciones.md`](resultado-correcciones.md)  
**Fecha auditoría:** 2026-12-29  
**ID subagente (Task):** `4995cf04-37ad-4ec7-94a8-66811d793e1e`  
**Modelo:** `composer-2.5`

---

## 1. Alcance de la revisión

| Obligatorio                                                         | Estado                    |
| ------------------------------------------------------------------- | ------------------------- |
| `src/services/unidadesApi.js` (`requestUnidades`, `protocolResult`) | Leído                     |
| `tests/Unit/test-unidadesApi.test.mjs` (U6, U6b)                    | Leído                     |
| `node --test` (unidades, responsables, solicitudes, suite `Unit`)   | **Ejecutado por auditor** |
| Contraste mini-spec                                                 | Hecho                     |
| Discrepancias vs `resultado-correcciones.md`                        | Hecho                     |

**limitaciones_lectura:** No se ejecutó `php artisan test`, `composer ci:check`, ni navegación manual en UI.

---

## 2. Hallazgos de código

### `protocolResult` y `requestUnidades`

- `protocolResult(response)` devuelve `ok: false`, `kind: 'protocol'`, `status` del response, `message` fijo en español («La respuesta del servidor no tiene el formato esperado.»), `errors: null`. Alineado con mini-spec § «Resultado normalizado — `kind: 'protocol'».
- En `response.ok`, éxito solo si `body` es objeto y `Object.hasOwn(body, 'data')`; si `json()` falla → `body === null` → protocolo. Cubre A1, A2, A3.
- Ramas 422 / no-422 / `fetch` lanza sin cambio (U6). Sin reintentos en el cliente (A5). Sin tocar backend (A6).

### Caso documentado `data: null`

- `{ "data": null }` tiene propiedad `data` → `ok: true`, `data: null`. Coherente con la redacción del mini-spec («sin propiedad `data`» ≠ valor nulo). **Sin test automatizado**; el implementador lo documentó en `resultado-correcciones.md`. **Severidad: mejora.**

### Pruebas U6 / U6b

- **U6:** éxito 200 con `data`, 422 validation, 404 http, conexión.
- **U6b:** JSON inválido 200/201 → protocol; `{}` y `{ message }` sin `data` → protocol; regresión éxito con `meta`; `finally` restaura `globalThis.fetch`.
- Mini-spec tabla de casos: cubierta en U6+U6b. No hay subcaso explícito para mensaje exacto del protocolo en U6 (U6b usa `assert.match` sobre el texto).

---

## 3. Pruebas ejecutadas por auditor (salida resumida)

Entorno: `c:\Proyectos\Cursor-ia\proyecto1`, Node `node --test`.

| Comando                                    | tests | pass | fail | Notas                                |
| ------------------------------------------ | ----- | ---- | ---- | ------------------------------------ |
| `tests/Unit/test-unidadesApi.test.mjs`     | 3     | 3    | 0    | U5, U6, U6b ✔                        |
| `tests/Unit/test-responsablesApi.test.mjs` | 14    | 14   | 0    | RU1–RU14 ✔                           |
| `tests/Unit/test-solicitudesApi.test.mjs`  | 11    | 11   | 0    | SU6–SU18 ✔                           |
| `tests/Unit/*.test.mjs`                    | 34    | 34   | 0    | IU + RU + SU + U; `duration_ms` ~189 |

**Contraste con implementador:** Conteos idénticos (3/14/11/34, fail 0). La duración (~189 ms vs ~208 ms citada) es irrelevante. Narrativa TDD (U6b falló antes del fix) no re-verificada por auditor (requeriría checkout previo).

---

## 4. Diff conceptual vs mini-spec

| Criterio mini-spec                                    | Evidencia                                                           | ¿Cumple? |
| ----------------------------------------------------- | ------------------------------------------------------------------- | -------- |
| A1 — 2xx JSON inválido → `protocol`, UI no éxito      | Código + U6b; paneles ramifican `if (!resultado.ok)`                | Sí       |
| A2 — 2xx sin `data` → `protocol`                      | Código + U6b                                                        | Sí       |
| A3 — 2xx con `data` → `ok: true`                      | Código + U6/U6b                                                     | Sí       |
| A4 — 422 / http / connection sin regresión            | U6                                                                  | Sí       |
| A5 — Sin reintentos automáticos en escrituras         | `requestUnidades` sin retry; reintento manual en UI solo tras error | Sí       |
| A6 — Sin cambio contratos backend / 422               | Solo cliente JS                                                     | Sí       |
| Alcance: no `apiClient.js`, no cambio firmas públicas | Solo `unidadesApi.js` + tests + doc pruebas                         | Sí       |
| Informes: distinguir ejecutado vs pendiente           | Implementador lo hace; auditor confirma Node                        | Sí       |

**Huecos respecto al espíritu del mini-spec (no bloqueantes):**

| Ítem                                                                                              | Severidad |
| ------------------------------------------------------------------------------------------------- | --------- |
| Sin test para `data: null` en 2xx                                                                 | Mejora    |
| Sin prueba Node/UI que cite explícitamente `kind: 'protocol'` en componentes (confianza en `!ok`) | Mejora    |

---

## 5. UI y consumidores

| Consumidor                                         | Uso de `requestUnidades`                  | Tratamiento error                                                                                         |
| -------------------------------------------------- | ----------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| `responsablesApi.js`                               | Import directo, mismas firmas             | Hereda fix                                                                                                |
| `solicitudesApi.js`                                | Idem                                      | Hereda fix                                                                                                |
| `UnidadesPanel.vue`                                | `crearUnidad` / `actualizarUnidad` / etc. | `!resultado.ok` → no éxito; no-validation → `errorOperacion = resultado.message` (**incluye `protocol`**) |
| `ResponsablesPanel.vue`                            | vía API                                   | Mismo patrón `resultado.ok`                                                                               |
| `SolicitudesPanel.vue`, `SolicitudDetalle.vue`     | vía API                                   | `!resultado.ok`                                                                                           |
| `SelectorUnidades.vue`, `SelectorResponsables.vue` | listados                                  | `!resultado.ok`                                                                                           |

No se detectó rama que trate 200 con cuerpo inválido como éxito tras el fix. Cancelar / conservar datos en error: sin cambio en este bloque (mini-spec-ui / confirmaciones).

Documentación de pruebas: `docs/pruebas/test-unidades.md` fila U6 ampliada con `protocol` y referencia U6b — coherente con tests.

---

## 6. Ejecutado vs pendiente

| Verificación                                                     | Auditor         | Implementador         | Nota                                                                 |
| ---------------------------------------------------------------- | --------------- | --------------------- | -------------------------------------------------------------------- |
| `node --test` unidades / responsables / solicitudes / suite Unit | **Ejecutado ✔** | Ejecutado             | Coincide                                                             |
| `php artisan test`                                               | No ejecutado    | No ejecutado          | Fuera de alcance Bloque 8                                            |
| `composer ci:check`                                              | No ejecutado    | Pendiente             | Puede fallar por docs/formato previos; no atribuible solo a Bloque 8 |
| Migraciones / E2E navegador                                      | No              | No                    | —                                                                    |
| Commit / push                                                    | —               | Pendiente orquestador | —                                                                    |

---

## 7. Discrepancias vs `resultado-correcciones.md`

**Ninguna discrepancia material** en alcance de archivos, descripción del fix, conteos de tests, o decisión `data: null`.

Observación menor: el auditor no reprodujo la fase «TDD fallo previo»; es narrativa de proceso, no requisito de aceptación.

---

## 8. Veredicto

### **ACEPTADO CON OBSERVACIONES**

| Severidad | Hallazgo                                                    | Rol sugerido                                |
| --------- | ----------------------------------------------------------- | ------------------------------------------- |
| Mejora    | Test opcional `{ data: null }` si se quiere fijar semántica | Implementador (solo si orquestador lo pide) |
| Mejora    | `composer ci:check` antes de merge global j4                | Orquestador / CI                            |
| —         | Pest PHP no requerido para este hito                        | —                                           |

### ¿Bloquea commit del Bloque 8?

**No.** El cierre de H-03 (semántica 2xx) en el alcance del mini-spec está implementado y verificado por el auditor en Node 34/34.

---

## 9. Siguiente paso sugerido

- **Orquestador:** commit en `j4/calidad-modernizacion` si el resto de la rama lo permite.
- **Documentador (opcional):** pegar este contenido en `docs/jornada4/revision-correcciones.md` (el auditor no escribe archivos por mandato de la tarea).

---

_Auditoría independiente; no se modificó código ni documentación en el repositorio._
