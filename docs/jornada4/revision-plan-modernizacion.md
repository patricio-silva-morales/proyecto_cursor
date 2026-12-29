# Revisión del plan de modernización HTTP (Bloque 10)

## Metadatos

| Campo                  | Valor                                                             |
| ---------------------- | ----------------------------------------------------------------- |
| Fecha                  | 2026-12-29                                                        |
| Auditor j4             | `j4-auditor` (solo lectura)                                       |
| Modelo                 | `composer-2.5`                                                    |
| ID subagente (Task)    | `86d1a156-3581-4078-bfbf-16fc86a0282d`                            |
| Veredicto              | **APROBADO CON OBSERVACIONES**                                    |
| ¿Bloquea Bloque 11?    | **No**                                                            |
| `limitaciones_lectura` | No se ejecutaron pruebas; revisión por lectura de fuentes y grep. |

**Alcance:** `mini-spec-modernizacion-http-j4.md`, `decision-cliente-http.md`, `plan-modernizacion.md`, contraste con `src/services/unidadesApi.js` y consumidores de `requestUnidades`.  
**Línea base de comportamiento citada:** commit `648e0f3` (Bloque 8, `kind: 'protocol'`). CI j4: `9bc0cca`.

## Archivos revisados

- `docs/especificaciones/mini-spec-modernizacion-http-j4.md`
- `docs/especificaciones/mini-spec-calidad-j4.md`
- `docs/jornada4/decision-cliente-http.md`
- `docs/jornada4/plan-modernizacion.md`
- `src/services/unidadesApi.js` (export `requestUnidades`, helpers `kind`)
- `src/services/responsablesApi.js`, `src/services/solicitudesApi.js` (imports)
- `tests/Unit/test-unidadesApi.test.mjs` (U6, U6b)
- `tests/Unit/test-responsablesApi.test.mjs`, `tests/Unit/test-solicitudesApi.test.mjs`
- `docs/arquitectura.md` (fila Cliente HTTP)

## Limitaciones de lectura

- **No se ejecutaron** `node --test`, `composer ci:check` ni `npm run build`.
- **No se inspeccionaron** los commits `648e0f3` / `9bc0cca` en git (solo referencias documentales).
- La auditoría se basa en lectura de fuentes y grep del árbol actual.

## Veredicto

| Resultado                            | **APROBADO CON OBSERVACIONES** |
| ------------------------------------ | ------------------------------ |
| ¿Iniciar Bloque 11 (implementación)? | **Sí**                         |
| ¿Bloquea implementación?             | **No**                         |

El paquete documental (mini-spec + decisión + plan) es **internamente coherente**, el inventario de consumidores **coincide con el código**, y el estado actual de `requestUnidades` implementa la matriz `kind` que Bloque 11 se compromete a **mover sin redefinir**. Las observaciones son de **trazabilidad documental** y **cobertura de prueba indirecta**, no de contradicción que impida extraer `httpClient.js`.

---

## 1. Estado actual del transporte (evidencia código)

**Ubicación:** `src/services/unidadesApi.js` (líneas 3–92 aprox.).

| Elemento                            | Evidencia                                                                                           |
| ----------------------------------- | --------------------------------------------------------------------------------------------------- |
| Cabecera `Accept: application/json` | `JSON_HEADERS` + merge en `fetch`                                                                   |
| `connection`                        | `catch` en `fetch` → `connectionResult()`                                                           |
| `protocol`                          | `response.ok` + (`body === null` \| no objeto \| `!Object.hasOwn(body, 'data')`) → `protocolResult` |
| `validation`                        | HTTP 422 → `validationResult(body)`                                                                 |
| `http`                              | otros no-ok → `httpResult`                                                                          |
| Éxito                               | `ok: true`, `data`, `meta ?? null`, `status`                                                        |

`src/services/httpClient.js` **no existe** aún (esperado antes de Bloque 11).

---

## 2. Contraste: consumidores de `requestUnidades`

### 2.1 Código de aplicación (`src/`)

| Módulo                            | Uso                                                               | Coherente con `plan-modernizacion.md` |
| --------------------------------- | ----------------------------------------------------------------- | ------------------------------------- |
| `src/services/unidadesApi.js`     | Define `requestUnidades`; dominio delega en ella                  | Paso 3–4                              |
| `src/services/responsablesApi.js` | `import { requestUnidades } from './unidadesApi.js'` (3 llamadas) | Paso 5                                |
| `src/services/solicitudesApi.js`  | Idem (6 llamadas, incl. `PATCH …/responsable`)                    | Paso 6                                |

**Vue / paneles:** solo importan funciones de **dominio** desde `*Api.js`. **Ningún** componente importa `requestUnidades` ni `httpClient` directamente. Alineado con el plan: **sin cambios Vue** salvo import roto (no previsto).

### 2.2 Pruebas Node (`tests/`)

| Archivo                                    | Relación con transporte                                  |
| ------------------------------------------ | -------------------------------------------------------- |
| `tests/Unit/test-unidadesApi.test.mjs`     | Import directo `requestUnidades`; casos **U6** y **U6b** |
| `tests/Unit/test-responsablesApi.test.mjs` | Regresión vía `responsablesApi`                          |
| `tests/Unit/test-solicitudesApi.test.mjs`  | Idem vía `solicitudesApi`                                |
| `tests/Unit/test-inicio.test.mjs`          | Sin referencia a `requestUnidades`                       |

### 2.3 Documentación

Referencias adicionales en `docs/`; el plan limita actualización al **diff mínimo** — coherente con AGENTS.md.

---

## 3. Alineación normativa

| Documento                            | Juicio                                                                    |
| ------------------------------------ | ------------------------------------------------------------------------- |
| `mini-spec-modernizacion-http-j4.md` | Criterios M1–M7, exclusión 204, sin paquetes — **alineado**               |
| `decision-cliente-http.md`           | `httpClient.js` + `requestJson`, alias, límites — **alineado**            |
| `plan-modernizacion.md`              | Orden 1→9, consumidores, verificaciones — **completo y accionable**       |
| `mini-spec-calidad-j4.md`            | Semántica `kind`, U6/U6b — **fuente de verdad** para copia fiel en paso 2 |

**Desalineación menor (documental, no bloqueante):**

- En `mini-spec-calidad-j4.md` §Alcance Bloque 8, «No incluye» aún nombra **`apiClient.js`**; la decisión operativa fija **`httpClient.js`**.
- `mini-spec-calidad-j4.md` ancla el cliente a `unidadesApi.js`; tras la extracción la ubicación canónica pasa a `httpClient.js` — **pendiente de actualización** en calidad/arquitectura.

---

## 4. Evaluación del orden de implementación (Bloque 11)

| Paso | Plan                                                                              | Opinión auditor                        |
| ---- | --------------------------------------------------------------------------------- | -------------------------------------- |
| 1–2  | Crear `httpClient.js` + mover helpers / `requestJson` (copia fiel post-`648e0f3`) | **Correcto**                           |
| 3    | Refactor `unidadesApi.js` dominio → `requestJson`                                 | **Correcto**                           |
| 4    | Alias `requestUnidades`                                                           | **Imprescindible** (opción A del plan) |
| 5–6  | `responsablesApi` / `solicitudesApi` → `requestJson`                              | **Correcto** — cierra H-03             |
| 7    | Tests                                                                             | Opción A preferida — **válida**        |
| 8    | `docs/arquitectura.md` opcional                                                   | Ver §6 — **recomendado**               |
| 9    | `ci:check`, `build`, informe                                                      | **Obligatorio** (M5–M6)                |

**Riesgo de estado intermedio:** el plan evita eliminar el export antes del alias (paso 4).

---

## 5. Riesgos de regresión

| Riesgo                             | Severidad            | Mitigación en plan                         | Observación auditor                      |
| ---------------------------------- | -------------------- | ------------------------------------------ | ---------------------------------------- |
| Divergencia `requestJson` vs alias | Importante           | Una sola implementación en `httpClient.js` | Alias como reexport directo              |
| Import circular                    | Importante           | Cliente sin imports de dominio             | Estructura actual lo permite             |
| Regresión `kind` / `protocol`      | Bloqueante si ocurre | U6/U6b + copia fiel                        | Post-implementación                      |
| Regresión RU/SU sin casos `kind`   | Mejora               | Suite compartida                           | Hueco conocido; U6/U6b cubren transporte |
| Vue / Inertia                      | Bajo                 | Solo dominio en imports                    | Confirmado                               |
| Bundler Vite                       | Bajo                 | `npm run build` paso 9                     | Patrón `src/services/` existente         |

---

## 6. Tests — estrategia y barreras

| Barrera        | Comando                                      | Obligatoriedad mini-spec |
| -------------- | -------------------------------------------- | ------------------------ |
| Node unitarias | `node --test tests/Unit/*.test.mjs`          | M5 — **sí**              |
| CI PHP + Node  | `composer ci:check`                          | M6 — **sí**              |
| Assets         | `npm run build`                              | M6 — **sí**              |
| Humo navegador | `/unidades`, `/responsables`, `/solicitudes` | Opcional                 |

Cobertura de transporte concentrada en **U6/U6b**. **Opción B** (`test-httpClient.test.mjs`) permitida; no requerida si opción A mantiene alias verde.

---

## 7. Alias `requestUnidades`

| Criterio                       | Estado plan                                       |
| ------------------------------ | ------------------------------------------------- |
| Export desde `unidadesApi.js`  | M3 — explícito                                    |
| Misma firma `(path, options?)` | Coincide con implementación actual                |
| Anti-patrón                    | No duplicar lógica — mini-spec y plan lo prohíben |

**Recomendación auditor:** `export { requestJson as requestUnidades } from './httpClient.js'` (o reexport en cadena) frente a wrapper con lógica adicional.

---

## 8. `docs/arquitectura.md` — pendiente

**Estado actual** (tabla Capas, ~línea 37): describe cliente HTTP solo en `unidadesApi.js`, `responsablesApi.js`, `solicitudesApi.js`.

Tras Bloque 11: transporte en **`httpClient.js` (`requestJson`)**; `*Api.js` construyen rutas; alias **`requestUnidades`** temporal en `unidadesApi.js`.

| Aspecto                | Plan                | Auditoría                                   |
| ---------------------- | ------------------- | ------------------------------------------- |
| Actualización          | Paso 8 **opcional** | **Recomendado** en Bloque 11 o Documentador |
| ¿Bloquea cierre M1–M7? | No                  | Correcto                                    |

---

## 9. Hallazgos accionables

| ID       | Severidad | Hallazgo                                                               | Rol sugerido                        |
| -------- | --------- | ---------------------------------------------------------------------- | ----------------------------------- |
| H-P10-01 | Mejora    | Nombre residual `apiClient.js` en mini-spec calidad vs `httpClient.js` | Documentador (tras Bloque 11)       |
| H-P10-02 | Mejora    | `arquitectura.md` no distingue transporte vs APIs dominio              | Implementador paso 8 o Documentador |
| H-P10-03 | Mejora    | RU/SU no cubren `kind`                                                 | Aceptar en Bloque 11                |
| H-P10-04 | Mejora    | `mini-spec-calidad-j4.md` citará `unidadesApi` hasta hito documental   | Documentador (no bloquea código)    |

**Sin hallazgos bloqueantes** en plan, decisión, inventario de consumidores o paridad código ↔ mini-spec calidad.

---

## 10. Criterios de aceptación (pre-flight Bloque 11)

| ID    | ¿Plan cubre? | Pre-implementación                    |
| ----- | ------------ | ------------------------------------- |
| M1–M4 | Sí           | Código listo para mover               |
| M5–M7 | Sí           | **Pendiente ejecución** Implementador |

---

## 11. Trazabilidad H-03 / P2

| Antes                                               | Después (plan)                   |
| --------------------------------------------------- | -------------------------------- |
| Punto único en `unidadesApi.js` / `requestUnidades` | `requestJson` en `httpClient.js` |
| RU/SU importan desde unidades                       | Import desde `httpClient.js`     |

Cierre estructural de **H-03** condicionado a implementación + evidencia M5–M6.

---

## 12. Conclusión y siguiente rol

| Pregunta                   | Respuesta                                                                                                                        |
| -------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| ¿Aprobar inicio Bloque 11? | **Sí (con observaciones)**                                                                                                       |
| ¿Bloquea implementación?   | **No**                                                                                                                           |
| Rol siguiente              | **Implementador** (pasos 1–7 + verificaciones 9)                                                                                 |
| Rol posterior a diff verde | **Auditor** (revisión Bloque 11); **Documentador** si orquestador actualiza estado / unifica `apiClient`→`httpClient` en calidad |

---

## 13. Checklist para el Implementador (extracto)

1. Copiar literalmente la lógica de `requestUnidades` (helpers incluidos) a `httpClient.js` como `requestJson`.
2. Dominio en `unidadesApi.js` → `requestJson`; publicar alias `requestUnidades`.
3. Cambiar imports en `responsablesApi.js` y `solicitudesApi.js`.
4. Mantener U6/U6b en `test-unidadesApi.test.mjs` salvo diff menor justificado.
5. Pegar salida de `node --test tests/Unit/*.test.mjs`, `composer ci:check`, `npm run build` en informe de bloque.
6. Actualizar `docs/arquitectura.md` fila Cliente HTTP cuando sea posible.

---

_Informe volcado por Documentador j4 a partir de Auditor Task `86d1a156` (2026-12-29)._
