## Metadatos de delegación

- **Delegación:** Auditor j4, Task ID `ecb66960-18c0-49b4-b897-a92dece4cddd`, modelo `composer-2.5`
- **Verificación muestral del orquestador:** H-01 (`composer.json` 64–68), H-06 (`confirmacion.js` 125–126), workflow `tests.yml`
- **Fuente de hallazgos:** lectura independiente del Auditor (no resumen del implementador)

---

# Auditoría inicial — Jornada 4 (Bloque 3)

- **Repositorio:** `c:\Proyectos\Cursor-ia\proyecto1`
- **Rama / commit:** `j4/calidad-modernizacion` @ `6fc8203bb629176bf5091ee3608ed429c3aef73b`
- **Modo:** solo lectura (sin ejecución de suites ni modificaciones)
- **Fecha:** 2026-12-29

---

## Resumen

El laboratorio en esta rama mantiene **alineación fuerte** con las mini-specs y `docs/reglas-asignacion.md` en el eje crítico: `AsignarResponsableSolicitud` replica las reglas documentadas (estados abiertos, responsable activo, rechazo en cerrada, idempotencia), los controladores devuelven **422/404** acorde a contratos, y la UI usa `ConfirmDialog.vue` + `pedirConfirmacion` sin `window.alert/confirm`. Los **huecos accionables** para j4 concentran en **paridad de CI** (`composer ci:check` vs `node --test`), **pruebas de seguridad/throttle** más allá de unidades, **deuda del cliente HTTP** (`requestUnidades`), y **cobertura automatizada mínima** del diálogo de confirmación (foco, Escape, doble clic) frente a la mini-spec y a la aceptación manual pendiente.

## Limitaciones de la auditoría

- **No se ejecutó** `composer ci:check`, `php artisan test` ni `node --test` en esta pasada (solo lectura de archivos y `git rev-parse`).
- No se revisó en profundidad `vue-tsc` sobre todo `src/**` ni regresión visual.
- No se re-audita la integración histórica de Responsables (ya en línea base `j4-base`).
- Checklist manual **A1–A12** e **IUS6** (continuidad) no verificado en navegador.

---

## Hallazgos (máx. 8)

### H-01

- **id:** H-01
- **clasificacion:** brecha_pruebas
- **archivo:** `composer.json`
- **linea:** 64–68
- **evidencia:** `"ci:check": [ "npm run check", "npm run types:check", "@test" ]` — sin `node --test`; `package.json` no define script `test` para los `*.test.mjs`.
- **impacto:** GitHub Actions (`.github/workflows/tests.yml` → `composer ci:check`) y la verificación documentada como principal en continuidad **no fallan** si se rompen los 33 tests Node (cliente HTTP, inspección de fuentes Vue).
- **reproduccion:** Introducir un fallo en `tests/Unit/test-solicitudesApi.test.mjs`; ejecutar `composer ci:check` (esperado verde) vs `node --test tests/Unit/*.test.mjs` (esperado rojo).
- **mini_spec_ref:** —
- **siguiente rol:** Implementador (incluir Node en `ci:check` o workflow); Documentador (alinear `docs/continuidad.md` / `docs/arquitectura.md`).

### H-02

- **id:** H-02
- **clasificacion:** brecha_pruebas
- **archivo:** `tests/Feature/test-UnidadSeguridadApiTest.php` (único); `bootstrap/app.php`
- **linea:** middleware API ~28–30; tests seguridad ~47–72
- **evidencia:** `VerificarOrigenLaboratorio` en **todo** el grupo `api`; pruebas de origen foráneo, CORS y wildcards `q` solo contra `/api/unidades`. `grep` en `tests/Feature` no muestra equivalentes en `test-ResponsableApiTest.php` / `test-SolicitudApiTest.php`.
- **impacto:** Regresión en `POST/PATCH` de responsables o solicitudes con `Origin` no permitido podría pasar CI aunque unidades sigan cubiertas.
- **reproduccion:** Añadir test Pest espejo: `PATCH /api/solicitudes/{id}/responsable` con `Origin: https://evil.example` → 403; comparar con patrón en `test-UnidadSeguridadApiTest.php`.
- **mini_spec_ref:** `docs/continuidad.md` (CORS, throttle, origen en mutaciones)
- **siguiente rol:** Implementador.

### H-03

- **id:** H-03
- **clasificacion:** deuda
- **archivo:** `src/services/unidadesApi.js`
- **linea:** 37–74 (export `requestUnidades`)
- **evidencia:** Cliente genérico importado desde `responsablesApi.js` (l. 2, 16–36) y `solicitudesApi.js` (l. 1–44); matriz de errores **U6** solo en `tests/Unit/test-unidadesApi.test.mjs` (l. 33–76).
- **impacto:** Cambios en parsing 422/404/conexión se mantienen en un módulo nominalmente de unidades; tests RU/SU validan URLs felices, no regresiones del contrato `{ ok, kind, status, message, errors }` vía el cliente compartido.
- **reproduccion:** Alterar ramificación 422 en `requestUnidades`; ejecutar solo `php artisan test` en CI vs comprobar que RU/SU no cubren `kind`.
- **mini_spec_ref:** —
- **siguiente rol:** Implementador (`apiClient.js` o similar); Documentador (`docs/arquitectura.md`).

### H-04

- **id:** H-04
- **clasificacion:** brecha_pruebas
- **archivo:** `app/Providers/AppServiceProvider.php`; `src/services/unidadesApi.js`
- **linea:** 31–41 (Limit 120/min); `unidadesApi.js` 69–73
- **evidencia:** Tres limiters `unidades`, `responsables`, `solicitudes` en `routes/api.php`; **sin** referencias a `429` o `throttle` en `tests/`. Cliente devuelve `kind: 'http'` para cualquier no-422 (incluido 429).
- **impacto:** Saturación por throttle no detectada en automatizado; UI muestra mensaje genérico `Error HTTP 429` sin distinción UX documentada en continuidad.
- **reproduccion:** Test Feature que dispare >120 requests/min a un grupo API (o mock del limiter); opcional assert en cliente Node para `status === 429`.
- **mini_spec_ref:** `docs/continuidad.md` (throttle en tres APIs)
- **siguiente rol:** Implementador; Documentador si se formaliza contrato 429.

### H-05

- **id:** H-05
- **clasificacion:** doc_desalineada
- **archivo:** `docs/continuidad.md`
- **linea:** 36–40 vs 55
- **evidencia:** Bloque de pruebas cita `node --test tests/Unit/*.test.mjs` **33/33** y `composer ci:check` verde; arranque indica **solo** «Verificación: `composer ci:check`» sin obligar Node en el mismo comando.
- **impacto:** Quien sigue solo continuidad §Arranque puede creer que CI local/remoto cubre el cliente JS cuando no es así (véase H-01).
- **reproduccion:** Comparar `composer.json` `ci:check` con §Pruebas de continuidad.
- **mini_spec_ref:** —
- **siguiente rol:** Documentador; Implementador (unificar comando).

### H-06

- **id:** H-06
- **clasificacion:** riesgo_aceptado
- **archivo:** `src/confirmacion.js`
- **linea:** 124–127
- **evidencia:** `if (dialogoConfirmacion.visible) { return Promise.resolve(false); }` — segunda petición concurrente se rechaza como «no confirmada» sin cola ni error visible.
- **impacto:** Dos acciones que piden confirmación casi a la vez (p. ej. navegación con cambios + desactivar) pueden abortar la segunda silenciosamente; bajo en flujos normales, mayor si se encadenan diálogos.
- **reproduccion:** Llamar `pedirConfirmacion` dos veces sin cerrar el primero; la segunda resuelve `false` inmediatamente.
- **mini_spec_ref:** `docs/especificaciones/mini-spec-confirmaciones.md` (un diálogo, una decisión)
- **siguiente rol:** Implementador (solo si j4 prioriza robustez UX); Documentador si se documenta comportamiento.

### H-07

- **id:** H-07
- **clasificacion:** brecha_pruebas
- **archivo:** `src/components/ConfirmDialog.vue`; `tests/Unit/test-responsablesApi.test.mjs`
- **linea:** `ConfirmDialog.vue` 39–47, 76–89, 124–137; tests ~171–212 (solo `assert.match` en fuente de paneles)
- **evidencia:** Mini-spec exige Escape, foco en diálogo y devolución al cerrar; componente implementa `decidido` + `:disabled` (l. 127–135), trap Tab (l. 50–73), foco inicial en Cancelar (l. 88). **No hay** test Node/DOM sobre `ConfirmDialog.vue`; aceptación manual A1–A12 / IUS6 sigue pendiente en continuidad.
- **impacto:** Regresiones de accesibilidad o doble confirmación en el diálogo no las atrapa CI; dependencia de pruebas manuales.
- **reproduccion:** Quitar `decidido` en `confirmar` y ejecutar `composer ci:check` (probable verde).
- **mini_spec_ref:** `docs/especificaciones/mini-spec-confirmaciones.md` (puntos 11–14)
- **siguiente rol:** Implementador (tests ligeros o e2e); QA manual según `docs/pruebas/`.

### H-08

- **id:** H-08
- **clasificacion:** deuda
- **archivo:** `composer.json`
- **linea:** 64–77
- **evidencia:** `ci:check` invoca `npm run types:check` (vue-tsc) y luego `@test`, cuyo script `test` vuelve a ejecutar `@types:check` (phpstan) — phpstan/vue-tsc duplicados en cada `ci:check` local y en Actions.
- **impacto:** Tiempos de CI y fricción en j4 sin ganancia de cobertura; no es fallo funcional.
- **reproduccion:** Ejecutar `composer ci:check` y observar dos pasadas de `phpstan analyse` en el log.
- **mini_spec_ref:** —
- **siguiente rol:** Implementador (reordenar scripts sin quitar gates).

---

## Cumplimiento puntual (muestra)

| Ámbito                                                      | Estado breve                                                                                                                                                                 |
| ----------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `AsignarResponsableSolicitud.php` vs `reglas-asignacion.md` | Coherente (cerrada, inactivo, estados, idempotencia, sin desasignación)                                                                                                      |
| Contratos HTTP Feature                                      | Cobertura amplia en `test-ResponsableApiTest.php` (RA*, RC*, filtros) y `test-SolicitudApiTest.php`                                                                          |
| Confirmaciones UI                                           | `ConfirmDialog.vue` + `pedirConfirmacion`; sin APIs nativas del navegador en `src/`                                                                                          |
| Paneles Vue / doble envío                                   | `guardando` / `listadoDeshabilitado` y `decidido` en diálogo; sin guard explícito `if (guardando) return` al inicio de `guardar()` (mitigado por `:disabled` en formularios) |
| CI workflow vs local                                        | `.github/workflows/tests.yml` ≡ `composer ci:check`; push automático solo en `main`, PRs ejecutan CI igualmente                                                              |

---

## Correspondencia CI (lectura)

| Paso                         | Workflow `tests.yml`                           | `composer ci:check`                                    |
| ---------------------------- | ---------------------------------------------- | ------------------------------------------------------ |
| Setup                        | `composer setup` (migrate, npm install, build) | —                                                      |
| Front lint/format            | vía `npm run check` (`vp check`)               | sí                                                     |
| Vue types                    | `npm run types:check`                          | sí (y otra vez vía `@test` solo phpstan)               |
| Pint                         | vía `@test` → `@lint:check`                    | sí                                                     |
| PHPStan                      | vía `@test` → `@types:check`                   | sí (duplicado con línea anterior de vue-tsc en nombre) |
| Pest                         | vía `@test` → `php artisan test`               | sí                                                     |
| Node `tests/Unit/*.test.mjs` | **no**                                         | **no**                                                 |
