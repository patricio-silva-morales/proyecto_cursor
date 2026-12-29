# Revisión independiente — Bloque 11 (modernización HTTP / `httpClient`)

**Auditor:** j4-auditor (solo lectura + ejecución de pruebas locales)  
**Rama revisada:** `j4/calidad-modernizacion`  
**Norma:** [`mini-spec-modernizacion-http-j4.md`](../especificaciones/mini-spec-modernizacion-http-j4.md)  
**Referencia implementador:** [`resultado-modernizacion.md`](resultado-modernizacion.md)  
**Plan:** [`plan-modernizacion.md`](plan-modernizacion.md)  
**Fecha cierre auditoría:** 2026-12-29  
**Modelo:** `composer-2.5`

## Trazabilidad de Tasks (orquestación)

| Pasada    | Rol           | ID subagente (Task)                    |
| --------- | ------------- | -------------------------------------- |
| 1         | Implementador | `87d1e4ad-e529-4703-8267-a0beac24e2f3` |
| 1         | Auditor       | `a79f6c0c-ba09-4520-bcd5-8b15f1f8d9d1` |
| Post-fix  | Implementador | `767590ae-c4a3-4ff0-8664-cb2618c5e672` |
| 2 (corta) | Auditor       | `58c165c0-fdb6-4630-87ee-7067db12f125` |

---

## 1. Historial de veredictos

| Pasada | Task auditor | Veredicto     | ¿Bloquea commit? | Motivo                                                                                                                                                                                                                      |
| ------ | ------------ | ------------- | ---------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **1**  | `a79f6c0`    | **RECHAZADO** | **Sí**           | **M6:** `composer ci:check` falló en `npm run check` (`vp check`) por formato de `docs/jornada4/resultado-modernizacion.md`; el informe declaraba CI verde sin reproducirlo. **M1–M5** cumplidos (código + Node **34/34**). |
| **2**  | `58c165c0`   | **ACEPTADO**  | **No**           | Tras fix Implementador `767590ae`: doc formateado, `composer ci:check` **exit 0** y Node **34/34** revalidados en auditoría corta.                                                                                          |

---

## 2. Veredicto final (post-fix)

| Campo                              | Valor                                                                    |
| ---------------------------------- | ------------------------------------------------------------------------ |
| **Resultado**                      | **ACEPTADO**                                                             |
| **¿Bloquea commit del Bloque 11?** | **No**                                                                   |
| **Commit**                         | Pendiente **orquestador** (política j4; sin commit en pasada documental) |

**Cierre H-03:** transporte HTTP en `src/services/httpClient.js` (`requestJson`); dominio en `*Api.js`; alias histórico `requestUnidades` en `unidadesApi.js`.

---

## 3. Alcance de la revisión

| Obligatorio                                             | Estado (pasada 2)                                       |
| ------------------------------------------------------- | ------------------------------------------------------- |
| `src/services/httpClient.js`                            | Leído                                                   |
| `src/services/unidadesApi.js` (dominio + alias)         | Leído                                                   |
| `src/services/responsablesApi.js`, `solicitudesApi.js`  | Leído                                                   |
| Contraste mini-spec M1–M6                               | Hecho                                                   |
| `node --test tests/Unit/*.test.mjs`                     | **Ejecutado** (auditor pasada 1 y 2)                    |
| `composer ci:check`                                     | Pasada 1: **falló** en `vp check`; pasada 2: **exit 0** |
| Sin paquetes nuevos en `package.json` / `composer.json` | Verificado en diff                                      |

**limitaciones_lectura:** Pasada 1 no llegó a Pest/PHPStan/build por corte en `vp check`. Pasada 2 no repitió `npm run build` ni humo navegador (constan en `resultado-modernizacion.md` tras fix **767590ae**). **M7** (Feature tests Laravel sin cambio) no verificado de forma explícita por auditor; Pest **124/124** en `ci:check` pasada 2.

---

## 4. Evidencia por criterio M1–M6

| ID     | Criterio (mini-spec)                                           | Evidencia                                                                                                                                                                                                                                                             | Pasada 1      | Pasada 2   |
| ------ | -------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------- | ---------- |
| **M1** | `httpClient.js` + `requestJson`; paridad `kind` post `648e0f3` | Una implementación: factories `validation` / `http` / `connection` / `protocol`; 2xx exige `data` en objeto JSON                                                                                                                                                      | Cumple        | Cumple     |
| **M2** | Dominio conserva URLs, query y cuerpos                         | Solo cambia import del transporte en `unidadesApi`, `responsablesApi`, `solicitudesApi`                                                                                                                                                                               | Cumple        | Cumple     |
| **M3** | `requestUnidades` alias sin duplicar lógica                    | `export { requestJson as requestUnidades }` en `unidadesApi.js`; dominio llama `requestJson`                                                                                                                                                                          | Cumple        | Cumple     |
| **M4** | Sin paquetes nuevos                                            | Sin cambios de dependencias en el diff del bloque                                                                                                                                                                                                                     | Cumple        | Cumple     |
| **M5** | `node --test tests/Unit/*.test.mjs` verde                      | **34 pass, 0 fail**; U6, U6b vía alias (opción A del plan)                                                                                                                                                                                                            | Cumple        | Cumple     |
| **M6** | `composer ci:check` y `npm run build` verdes                   | Pasada 1: fallo `resultado-modernizacion.md`; fix `vp check --fix` + revalidación en **767590ae**; pasada 2 auditor: **ci:check 0** (Pest 124/124, Node 34/34 en pipeline). Build documentado en informe implementador post-fix (**exit 0**, chunk `httpClient-*.js`) | **No cumple** | **Cumple** |

**Transporte único:** `grep` en `src/**` — sin segundo cliente `fetch` normalizado ni `axios`. `responsablesApi` / `solicitudesApi` importan `./httpClient.js` (desacoplamiento de `unidadesApi` para transporte).

---

## 5. Pasada 1 — detalle del rechazo (Task `a79f6c0`)

### Contrasto con `resultado-modernizacion.md` (pre-fix)

| Declaración implementador                 | Verificación auditor                                                             |
| ----------------------------------------- | -------------------------------------------------------------------------------- |
| Diff HTTP alineado al plan                | Coincide                                                                         |
| Tests Node 34/34                          | **Reproducido**                                                                  |
| `composer ci:check` verde                 | **No reproducido**                                                               |
| Nota `vp check --fix` en `revision-ci.md` | El fallo observado era **`resultado-modernizacion.md`** (formato tabla Markdown) |

### Salida relevante — `composer ci:check` (corte en `vp check`)

```text
> npm run check
docs/jornada4/resultado-modernizacion.md
Found formatting issues in 1 file. Run `vp check --fix` to fix them.
error: Formatting issues found
```

**Acción exigida:** Implementador → `npm run check -- --fix docs/jornada4/resultado-modernizacion.md`, luego `composer ci:check` completo y actualizar el informe con salida real.

---

## 6. Post-fix Implementador (Task `767590ae`)

- Formato `resultado-modernizacion.md` corregido con `vp check --fix` (tabla de humo navegador).
- `composer ci:check` y `npm run build` reejecutados; informe actualizado con salidas literales (104 archivos `vp`, Pest **124/124**, Node **34/34**, build **1.29s** con `httpClient-C7tMzeYr.js`).
- **Sin** cambios en `httpClient.js` ni en lógica de dominio.

---

## 7. Pasada 2 — auditoría corta (Task `58c165c0`)

| Comando                             | Resultado                                                                        |
| ----------------------------------- | -------------------------------------------------------------------------------- |
| `composer ci:check`                 | **exit 0** — vp, `vue-tsc`, PHPStan 0, Pint OK, Pest **124/124**, Node **34/34** |
| `node --test tests/Unit/*.test.mjs` | **34/34** pass                                                                   |

---

## 8. Hallazgos no bloqueantes

| Severidad | Hallazgo                                                                                                                                      | Rol sugerido             |
| --------- | --------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------ |
| Mejora    | `mini-spec-calidad-j4.md` aún ancla el cliente a `unidadesApi` / `requestUnidades`; `arquitectura.md` ya cita `httpClient.js` (obs. H-P10-01) | Documentador (Bloque 12) |
| Mejora    | RU/SU no prueban `kind` de transporte de forma explícita (aceptado en plan)                                                                   | —                        |
| —         | Humo navegador opcional documentado en `resultado-modernizacion.md`; no repetido en pasada 2                                                  | —                        |

---

## 9. Checklist M1–M6 (estado final)

- [x] M1 — `httpClient.js` / `requestJson`
- [x] M2 — dominio sin cambio de contrato HTTP de negocio
- [x] M3 — alias `requestUnidades`
- [x] M4 — sin deps nuevas
- [x] M5 — Node unit tests
- [x] M6 — `composer ci:check` (+ build en informe implementador)
- [ ] M7 — sin diff backend; Pest en CI como regresión indirecta (no verificado aparte por auditor)

---

## 10. Siguiente paso sugerido

| Orden | Rol              | Acción                                                                      |
| ----- | ---------------- | --------------------------------------------------------------------------- |
| 1     | **Orquestador**  | Commit Bloque 11 en `j4/calidad-modernizacion` si el árbol lo permite       |
| 2     | **Documentador** | Bloque 12 — cierre documental; alinear `mini-spec-calidad-j4.md` si procede |
| 3     | **Orquestador**  | GA remoto tras push/PR (heredado Bloque 9 **A6**)                           |

---

_Auditoría independiente; el documentador persiste este informe desde Tasks `a79f6c0` y `58c165c0`; ningún commit en pasada documental._
