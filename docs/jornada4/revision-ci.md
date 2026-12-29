# Revisión CI — Bloque 9 (auditoría independiente)

**Auditor:** j4-auditor (solo lectura + comandos locales)  
**Rama revisada:** `j4/calidad-modernizacion`  
**Último commit visto:** `648e0f3` (cambios CI del Bloque 9 en árbol de trabajo sin commit dedicado al cierre del bloque)  
**Contrato:** [`mini-spec-ci-j4.md`](../especificaciones/mini-spec-ci-j4.md), [`plan-ci.md`](plan-ci.md)  
**Referencia implementador:** [`resultado-ci.md`](resultado-ci.md)  
**Fecha auditoría:** 2026-12-29  
**ID subagente (Task):** `ff6bfe61-ba99-40e6-a8b5-4b7a3607fb61`  
**Modelo:** `composer-2.5`

---

## 1. Veredicto

| Campo                                                      | Valor                                                                           |
| ---------------------------------------------------------- | ------------------------------------------------------------------------------- |
| **Resultado**                                              | **ACEPTADO**                                                                    |
| **¿Bloquea commit de los cambios CI?**                     | **No** — diff conforme a A1–A5 y `composer ci:check` en verde en sesión auditor |
| **¿Bloquea cierre del Bloque 9 / merge sin evidencia GA?** | **Sí** — falta run remoto (**A6** / mini-spec §Validación local vs remota)      |

---

## 2. Ejecutado vs pendiente

| Verificación                                                     | Estado        | Evidencia                                                    |
| ---------------------------------------------------------------- | ------------- | ------------------------------------------------------------ |
| Revisión estática `composer.json`, `tests.yml`, `dependabot.yml` | Ejecutado     | Diff vs `main`; lectura en workspace                         |
| `composer ci:check` (auditor, Windows)                           | Ejecutado     | Exit code **0** (~28 s); ver §5                              |
| `npm run build` (auditor)                                        | Ejecutado     | Exit code **0** (~1,2 s)                                     |
| Regresión **H-01** (fallo temporal en `*.test.mjs`)              | Pendiente     | Atribuida al implementador en plan; no ejecutada por auditor |
| GitHub Actions (workflow run)                                    | **Pendiente** | Sin `push`; sin URL ni run id (`resultado-ci.md`)            |
| `composer audit` / `npm audit` (**SEC-07** opcional)             | No aplicado   | Fuera de alcance acordado                                    |

**limitaciones_lectura:** SHAs de Actions no contrastados contra la API de GitHub; se verificó **igualdad con `main`** en las tres acciones pinneadas (sin SHAs nuevos en el diff del Bloque 9).

---

## 3. Contraste mini-spec (criterios A1–A6)

| Id     | Requisito                                                                                        | Severidad si falla | Estado                           | Evidencia                                                                           |
| ------ | ------------------------------------------------------------------------------------------------ | ------------------ | -------------------------------- | ----------------------------------------------------------------------------------- |
| **A1** | `node --test tests/Unit/*.test.mjs` en `ci:check`                                                | Bloqueante         | OK                               | `composer.json`; salida local: **34** tests pass                                    |
| **A2** | Una pasada `vue-tsc` y una PHPStan por `ci:check`                                                | Bloqueante         | OK                               | `types:check` → `@types:check` → `@test:ci` sin segundo `@types:check` en `test:ci` |
| **A3** | Sin `composer setup` en workflow; `composer install` + `npm ci`; **un** `npm run build` al final | Bloqueante         | OK                               | `.github/workflows/tests.yml`; grep sin `composer setup`                            |
| **A4** | `permissions: contents: read`; sin `continue-on-error`; checkout `persist-credentials: false`    | Bloqueante         | OK                               | `tests.yml`; grep sin `continue-on-error` en `.github`                              |
| **A5** | Dependabot: `github-actions`, `composer`, `npm` + cooldown/grupos                                | Bloqueante         | OK                               | `.github/dependabot.yml` — 3 ecosistemas, `default-days: 5`                         |
| **A6** | Distinguir verificación local vs GA remoto                                                       | Importante         | OK en informes / **gap entrega** | `resultado-ci.md` correcto; **GA no corrido**                                       |

---

## 4. Detalle por artefacto

### `composer.json` — `ci:check`

Orden efectivo alineado con mini-spec:

1. `npm run check` (`vp check`)
2. `npm run types:check` (`vue-tsc --noEmit`)
3. `@types:check` → `phpstan analyse --memory-limit=512M`
4. `@test:ci` → `config:clear`, `@lint:check` (Pint test), `php artisan test`
5. `node --test tests/Unit/*.test.mjs`

`composer test` sigue incluyendo `@types:check` (opción **A** del plan — duplicación solo en flujo dev, no en CI).

`ci:check` **no** incluye `npm run build` (correcto); el build es paso separado en el workflow.

### `.github/workflows/tests.yml`

- PHP **8.3**, Node **22**
- Secuencia: checkout → setup PHP/Node → `composer install` → entorno + SQLite efímero + `migrate --force` → `npm ci` → `composer ci:check` → `npm run build`
- Un solo `npm run build` en el job
- Pines SHA **sin cambio** respecto a `main`:
    - `actions/checkout@3d3c42e5aac5ba805825da76410c181273ba90b1` (# v7.0.1)
    - `shivammathur/setup-php@eb7c497e18156a6bbabfef1d3a82760b9eda3962` (# v2)
    - `actions/setup-node@949feb2413d6458794dcd2491c4babbbce0c15c1` (# v7.1.0)

### `.github/dependabot.yml`

Tres bloques `updates` con schedule `weekly`, `cooldown.default-days: 5` y `groups` por ecosistema — coherente con **SEC-06**.

---

## 5. Salida local (auditor — esta sesión)

### `composer ci:check` — exit **0**

| Gate          | Resultado                                   |
| ------------- | ------------------------------------------- |
| `vp check`    | Pass (97 archivos)                          |
| `vue-tsc`     | Pass                                        |
| PHPStan       | Pass (0 errores)                            |
| Pint `--test` | Pass                                        |
| Pest          | **124** tests, **820** assertions           |
| `node --test` | **34** tests pass (`tests/Unit/*.test.mjs`) |

### `npm run build` — exit **0**

Build Vite/`vp build` completado (avisos informativos: `npm` `devdir`, `fontaine` opcional en plugin fonts).

---

## 6. Hallazgos (severidad)

| #   | Severidad                           | Hallazgo                                                                                      | Acción sugerida                                                      |
| --- | ----------------------------------- | --------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| 1   | **Importante** (entrega, no código) | Sin workflow run en GitHub tras los cambios de CI                                             | Orquestador: `push`/PR y archivar URL o run id cuando cierre entrega |
| 2   | Mejora                              | `.github/dependabot.yml` sin newline final en diff vs `main`                                  | EOF newline en commit del bloque                                     |
| 3   | Mejora                              | Prueba H-01 (inyectar fallo en `*.test.mjs`) no documentada en `resultado-ci.md`              | Implementador: una línea si se ejecutó en su sesión                  |
| 4   | Mejora                              | `resultado-ci.md` lista también archivos formateados por `vp check --fix` ajenos al núcleo CI | Orquestador: commitear scope coherente                               |

No hay hallazgos **bloqueantes** de contrato en el diff auditado.

---

## 7. Trazabilidad hallazgos j4

| Id         | Relación                                                                                                                     |
| ---------- | ---------------------------------------------------------------------------------------------------------------------------- |
| **H-01**   | Cerrado en diseño y verificación local (Node en `ci:check`)                                                                  |
| **H-08**   | Cerrado (`ci:check` ya no termina en `@test` con segunda pasada de estáticos)                                                |
| **SEC-06** | Cerrado (Dependabot ampliado)                                                                                                |
| **SEC-07** | Node obligatorio en CI — OK; auditorías npm/composer siguen opcionales                                                       |
| **H-05**   | `docs/continuidad.md` sin actualizar — coherente con alcance; Documentador tras hito con evidencia GA si orquestador lo pide |

---

## 8. Discrepancias vs `resultado-ci.md`

**Ninguna discrepancia material** en archivos núcleo CI, secuencia de `ci:check`, conteos Pest/Node (124 / 34) ni declaración de GA no ejecutado.

Observación menor: auditor registró **97** archivos en `vp check` vs **96** citados por implementador — diferencia de árbol/formato en el momento de ejecución, no de contrato.

---

## 9. Siguiente paso sugerido

| Rol                             | Acción                                                                                        |
| ------------------------------- | --------------------------------------------------------------------------------------------- |
| **Orquestador / Implementador** | Commit/push de `composer.json`, `.github/*` y docs asociados; disparar Actions y pegar run id |
| **Documentador**                | Mantener `estado-orquestacion.md`; continuidad si orquestador pide tras GA                    |
| **Auditor**                     | Nueva pasada solo si cambio material post-push o fallo GA no explicado                        |

---

_Auditoría independiente Task `ff6bfe61`; el auditor no escribió este archivo en disco (volcado por Documentador)._
