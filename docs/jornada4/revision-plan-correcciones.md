# Revisión del plan de correcciones (Bloque 7)

## Metadatos

| Campo                  | Valor                                                                            |
| ---------------------- | -------------------------------------------------------------------------------- |
| Fecha                  | 2026-12-29                                                                       |
| Auditor j4             | `j4-auditor` (solo lectura)                                                      |
| Modelo                 | `composer-2.5`                                                                   |
| ID subagente (Task)    | `e9697e09-3362-41b3-b0f4-b793af524ce1`                                           |
| Veredicto              | **APROBADO CON OBSERVACIONES**                                                   |
| `limitaciones_lectura` | No se ejecutaron pruebas; revisión por lectura de fuentes y grep en componentes. |

## Archivos revisados

- `docs/especificaciones/mini-spec-calidad-j4.md`
- `docs/jornada4/plan-correcciones.md`
- `src/services/unidadesApi.js` (export `requestUnidades`, L37–74)
- `tests/Unit/test-unidadesApi.test.mjs` (U5, U6)
- Paneles/selectores: `UnidadesPanel.vue`, `ResponsablesPanel.vue`, `SolicitudesPanel.vue`, `SolicitudDetalle.vue`, `SelectorUnidades.vue`, `SelectorResponsables.vue` (grep `resultado.ok`)
- Referencia cruzada: `docs/jornada4/aceptacion-ui.md` (Bloque 4), `docs/jornada4/auditoria-inicial.md` (H-03)

## Contraste código vs mini-spec — ¿defecto bien descrito?

| Aspecto                                      | Mini-spec                                         | Código / plan                                              | Conclusión                                                                           |
| -------------------------------------------- | ------------------------------------------------- | ---------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| 200/201, JSON no parseable → `body === null` | `ok: false`, `kind: 'protocol'`                   | Hoy `ok: true`, `data: undefined` (L52–66)                 | **Correcto** en el plan (tabla escenarios + cita L60–66)                             |
| 200/201, JSON sin `data`                     | `protocol`                                        | Hoy `ok: true` con `{ message }`                           | **Correcto**                                                                         |
| 200/201 con `data`                           | Sin regresión                                     | Rama actual                                                | **Correcto**                                                                         |
| Forma `protocol`                             | `errors: null`, `status` 200/201, mensaje español | Plan remite a mini-spec; implementación pendiente Bloque 8 | **Adecuado** (detalle de aserciones en tests no está en el plan — ver observación 1) |
| 422 / http / connection                      | Sin cambio (U6)                                   | Código y U6 actuales                                       | **Correcto**                                                                         |
| 204 / `apiClient.js`                         | Fuera de alcance                                  | Plan y mini-spec explícitos                                | **Correcto**                                                                         |

## ¿El plan omite pasos críticos?

| Paso crítico                                       | En plan                   | Observación                                                                                                                                                                                     |
| -------------------------------------------------- | ------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| TDD: tests nuevos antes del fix                    | Paso 1                    | OK                                                                                                                                                                                              |
| Fix mínimo en `requestUnidades`                    | Paso 2                    | OK                                                                                                                                                                                              |
| Consumidores (`responsablesApi`, `solicitudesApi`) | Paso 3                    | OK; conviene **elevar a obligatorio** `node --test` de `test-responsablesApi.test.mjs` y `test-solicitudesApi.test.mjs` (archivos existen; el cliente es compartido)                            |
| Paneles / mensaje `protocol`                       | Paso 4 condicional        | OK — código UI ya usa `!resultado.ok` y `message`                                                                                                                                               |
| Actualizar `docs/pruebas/test-unidades.md`         | Paso 5 opcional implícito | Coherente con mini-spec                                                                                                                                                                         |
| Informe `resultado-correcciones.md`                | Paso 6                    | OK                                                                                                                                                                                              |
| **Restore de `globalThis.fetch` en tests**         | No mencionado             | No bloqueante: U5/U6 ya reasignan `fetch` por caso dentro del test (U6 encadena mocks). Mismo patrón aceptable para casos `protocol`; no exige cambio del plan si se mantiene convención actual |

## Alineación Bloque 4 (sin UI fixes innecesarios)

- `aceptacion-ui.md` no reporta fallo de conservación de formularios ni éxito falso por respuesta 2xx anómala en recorrido UI.
- El hueco está en el cliente: con el bug actual, listados con `ok: true` y `data` ausente muestran listado vacío **sin** `errorListado` (falso negativo silencioso); mutaciones podrían cerrar con toast de éxito.
- Paso 4 del plan (“solo si tras el fix…”) es coherente con mini-spec (“paneles ya dependen de `resultado.ok`”) y con Bloque 4.

## Coherencia H-03 vs no extraer cliente común

- **H-03** en `auditoria-inicial.md`: deuda de nombrado/módulo + tests de contrato concentrados en U6.
- Plan y mini-spec: este hito corrige **semántica de éxito en 2xx**; **no** mover/renombrar a `apiClient.js` (Bloque 11 / P2).
- **Coherente.** Tras Bloque 8, H-03 puede seguir abierto en la parte “deuda estructural + cobertura RU/SU del contrato `kind`”, lo cual es aceptable si el alcance del hito se limita a `test-unidadesApi` + regresión suite Node recomendada.

## Observaciones concretas (máx. 5)

1. **Paso 1:** El plan lista tipos de caso pero no exige explícitamente aserciones del contrato `protocol` (`kind`, `errors: null`, `status` 200 **y** 201, mensaje comprensible en español). La mini-spec sí las define; el Implementador debe tomarla como fuente normativa al escribir asserts.
2. **Paso 3:** Redactar “si existen” es redundante; **recomendación obligatoria en Bloque 8:** `node --test tests/Unit/test-responsablesApi.test.mjs` y `test-solicitudesApi.test.mjs` tras el fix (sin nuevos casos protocol en RU/SU, salvo acuerdo posterior).
3. **Borde `data`:** Mini-spec habla de JSON **sin** propiedad `data`; no define `{ "data": null }`. El Implementador debe alinear con criterio Laravel Resource (típicamente clave presente); si hay duda, documentar decisión en `resultado-correcciones.md`.
4. **Implementación:** Valorar helper `protocolResult(response)` simétrico a `validationResult` / `httpResult` (DRY, mensaje único en español); no está en el plan pero encaja con el estilo actual del archivo.
5. **Checklist del plan (L99–104):** Tras esta revisión, los cinco ítems previos al Bloque 8 pueden considerarse **cumplidos** para el documento analizado.

## Veredicto y condiciones para Bloque 8

**Veredicto:** APROBADO CON OBSERVACIONES.

**Condiciones (no bloquean inicio):**

1. Implementar en orden paso 1 → 2 → 3 según `plan-correcciones.md`, con contrato normativo en `mini-spec-calidad-j4.md`.
2. No extraer cliente común ni tocar backend/rutas/422.
3. Al cerrar, ejecutar al menos `node --test tests/Unit/test-unidadesApi.test.mjs` y, además, suites `test-responsablesApi` + `test-solicitudesApi` (regresión del import compartido).
4. UI: sin cambios salvo hallazgo post-fix; mensaje `protocol` vía `resultado.message` existente.
5. Post-Bloque 8: Auditor en `revision-correcciones.md` debe distinguir pruebas **ejecutadas** (salida pegada) vs **pendientes** (p. ej. `composer ci:check`, Pest completo).

**Rechazo:** No aplica. El Documentador no necesita reemitir el plan por defecto grave; las observaciones 1–2 son refuerzos para el Implementador.
