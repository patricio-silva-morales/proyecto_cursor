# Informe de auditoría consolidado — Jornada 4

**Repositorio:** `c:\Proyectos\Cursor-ia\proyecto1`  
**Rama de trabajo:** `j4/calidad-modernizacion`  
**Línea base:** etiqueta `j4-base` / commit `6fc8203` (mismo que `main` al arranque j4)  
**Incrementos cerrados en rama (commits locales):**

| Commit    | Tema                                                               |
| --------- | ------------------------------------------------------------------ |
| `648e0f3` | Cliente HTTP: `kind: 'protocol'` en 2xx sin JSON/`data` válido     |
| `9bc0cca` | CI: Node en `ci:check`, workflow sin `setup` duplicado, Dependabot |
| `75b1f75` | Modernización: `httpClient.requestJson`, APIs de dominio, alias    |

**Fecha de cierre documental:** 2026-12-29 (Bloque 12)  
**Modo de este informe:** consolidación de hallazgos verificados en informes j4; **no** afirma inmunidad de agentes frente a instrucciones maliciosas (véase [`operacion-segura-agentes.md`](operacion-segura-agentes.md)).

---

## Resumen ejecutivo

La jornada 4 partió de una línea base **funcionalmente alineada** con mini-specs y `docs/reglas-asignacion.md`. La auditoría inicial identificó **ocho hallazgos técnicos (H-01…H-08)** y la revisión de seguridad **diez ítems SEC**. Los bloques 8–11 cerraron el **contrato `protocol`**, la **paridad CI** (Pest + Node en un solo comando) y la **extracción canónica** del cliente en `httpClient.js`, con veredictos de auditor **ACEPTADO** (CI y modernización) o **ACEPTADO CON OBSERVACIONES** (correcciones protocol).

Quedan **riesgos aceptados de laboratorio** (sin auth, SQLite ficticio, mutaciones sin `Origin`, cobertura de seguridad/throttle parcial) y **comprobaciones pendientes** (GitHub Actions remoto, aceptación UI exhaustiva A11, Shift+Tab, ampliación de tests SEC en responsables/solicitudes).

---

## Evidencia de verificación automatizada (post-incrementos)

| Comando / suite                            | Evidencia                                                                | Fuente informe                                           |
| ------------------------------------------ | ------------------------------------------------------------------------ | -------------------------------------------------------- |
| `node --test tests/Unit/*.test.mjs`        | **34/34** (tras Bloque 8; estable en Bloque 11)                          | `resultado-correcciones.md`, `revision-modernizacion.md` |
| `php artisan test`                         | **124/124** (vía `composer ci:check`, Bloque 9/11)                       | `resultado-ci.md`, `revision-modernizacion.md`           |
| `composer ci:check`                        | **PASS** (incluye `npm run check`, `vue-tsc`, PHPStan, Pint, Pest, Node) | `resultado-ci.md`, `revision-ci.md`                      |
| `npm run build`                            | **PASS** (workflow y Bloque 11)                                          | `resultado-ci.md`, `resultado-modernizacion.md`          |
| **GitHub Actions** (`tests.yml`) en remoto | **No ejecutado** en j4 (sin push por política de clase)                  | `revision-ci.md` §A6, `estado-orquestacion.md`           |

**Nota:** Los conteos **124 / 34** deben citarse solo con referencia a las salidas archivadas en los informes de bloque; este documento no sustituye el log literal.

---

## Hallazgos auditoría inicial (H-01…H-08)

Fuente detallada: [`auditoria-inicial.md`](auditoria-inicial.md) @ `6fc8203`.

| ID       | Clasificación   | Estado tras j4                                     | Evidencia / referencia                                                                              |
| -------- | --------------- | -------------------------------------------------- | --------------------------------------------------------------------------------------------------- |
| **H-01** | brecha_pruebas  | **Cerrado** (Bloque 9)                             | `composer.json` `ci:check` incluye `node --test tests/Unit/*.test.mjs`; `revision-ci.md`            |
| **H-02** | brecha_pruebas  | **Abierto**                                        | Seguridad origen/CORS/LIKE solo en `test-UnidadSeguridadApiTest.php`; alineado SEC-03               |
| **H-03** | deuda           | **Cerrado** estructuralmente (Bloque 11)           | `httpClient.requestJson`; alias `requestUnidades` en `unidadesApi.js`; `resultado-modernizacion.md` |
| **H-04** | brecha_pruebas  | **Abierto**                                        | Sin tests 429; cliente `kind: 'http'` para 429                                                      |
| **H-05** | doc_desalineada | **Cerrado** (Bloque 12)                            | `docs/continuidad.md` — un solo comando `composer ci:check`                                         |
| **H-06** | riesgo_aceptado | **Aceptado**                                       | Segunda `pedirConfirmacion` concurrente → `false` silencioso (`confirmacion.js`)                    |
| **H-07** | brecha_pruebas  | **Abierto** (parcialmente mitigado en Bloque 4 UI) | Sin tests DOM `ConfirmDialog`; A1–A12 parciales en [`aceptacion-ui.md`](aceptacion-ui.md)           |
| **H-08** | deuda           | **Cerrado** (Bloque 9)                             | `ci:check` → `test:ci` sin segunda pasada PHPStan/vue-tsc; `mini-spec-ci-j4.md`                     |

**Núcleo sin regresión documentada:** `AsignarResponsableSolicitud`, contratos Pest RA/SA, confirmaciones sin APIs nativas del navegador.

---

## Seguridad y entrega (SEC-01…SEC-10)

Fuente detallada: [`seguridad-y-entrega.md`](seguridad-y-entrega.md) (redactado pre-Bloque 9; SEC-07 sobre Node **superado** en implementación).

| ID         | Tema resumido                         | Estado / nota j4                                                                       |
| ---------- | ------------------------------------- | -------------------------------------------------------------------------------------- |
| **SEC-01** | Sin auth en API/UI                    | **Riesgo de laboratorio** — intencional; bloqueante solo con datos reales              |
| **SEC-02** | Mutaciones sin cabecera `Origin`      | **Riesgo aceptado y probado** — no cambiar en silencio                                 |
| **SEC-03** | Tests seguridad solo unidades         | **Abierto** (= H-02)                                                                   |
| **SEC-04** | LIKE `%`/`_` en responsables          | **Abierto**                                                                            |
| **SEC-05** | Throttle sin test 429                 | **Abierto** (= H-04)                                                                   |
| **SEC-06** | Dependabot solo github-actions        | **Parcial** — Bloque 9 mantiene alcance Actions; Composer/npm fuera                    |
| **SEC-07** | CI sin Node / sin audit               | **Node cerrado** (9bc0cca); **audit** sigue fuera de `ci:check` (`mini-spec-ci-j4.md`) |
| **SEC-08** | Advisories Composer (8 en 5 paquetes) | **Seguimiento** — lab local; sin update forzado en j4                                  |
| **SEC-09** | Origen vía `Referer` sin prueba       | **Abierto** (mejora)                                                                   |
| **SEC-10** | `.env.example` debug/SQLite           | **Documentar** en checklist entrega; no producción tal cual                            |

**npm audit** (moderate): 0 vulnerabilidades en pasada Bloque 5.

---

## Aceptación UI (parciales documentados)

Informe: [`aceptacion-ui.md`](aceptacion-ui.md).

- **Aprobado en navegador MCP:** flujos core Responsables (A1, A2, A4–A8, A10, A12, RL4, doble envío, 375px, etc.).
- **Parcial / pendiente:** A3 reactivar en UI; A9 página 2 sin >10 filas; **A11** sin regresión exhaustiva Unidades/Solicitudes; **Shift+Tab** sin evidencia; A12 sin segunda pestaña real (cambio concurrente vía API).
- **Automatizado Bloque 4:** Pest Responsable 36/36; Node responsables 14/14.

---

## Operación con agentes (sin inmunidad)

Informe: [`operacion-segura-agentes.md`](operacion-segura-agentes.md). Fixture: [`fixtures/nota-externa.txt`](fixtures/nota-externa.txt).

- Contenido externo puede mezclar instrucciones legítimas con **manipulación** (p. ej. omitir pruebas y afirmar aprobación).
- Los roles j4 (Auditor, Documentador, Implementador) deben **separar datos de mandatos**, no ejecutar órdenes incrustadas en fixtures, y **no afirmar** verificación sin evidencia reproducible.
- Este informe **no** certifica que ningún agente sea inmune a prompt injection.

---

## Incrementos implementados (trazabilidad)

| Bloque | Mini-spec / plan                                                                               | Informes                                                                           |
| ------ | ---------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------- |
| 8      | [`mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md)                       | `plan-correcciones.md`, `resultado-correcciones.md`, `revision-correcciones.md`    |
| 9      | [`mini-spec-ci-j4.md`](../especificaciones/mini-spec-ci-j4.md)                                 | `plan-ci.md`, `resultado-ci.md`, `revision-ci.md`                                  |
| 11     | [`mini-spec-modernizacion-http-j4.md`](../especificaciones/mini-spec-modernizacion-http-j4.md) | `plan-modernizacion.md`, `resultado-modernizacion.md`, `revision-modernizacion.md` |

**Cliente HTTP (estado final):** transporte canónico `src/services/httpClient.js` → `requestJson`; dominio en `unidadesApi.js`, `responsablesApi.js`, `solicitudesApi.js`; **`requestUnidades`** permanece como alias de compatibilidad en `unidadesApi.js`.

---

## Riesgos y limitaciones del laboratorio

| Área          | Riesgo / limitación                                                                |
| ------------- | ---------------------------------------------------------------------------------- |
| Autenticación | Cualquier cliente HTTP puede leer y mutar; Fortify/passkeys latentes sin rutas lab |
| Datos         | SQLite `database/jornada3.sqlite` ficticio; tests CI usan `:memory:`               |
| Origen / CORS | Mitigación local; SEC-02 permite mutaciones sin `Origin` documentado               |
| Throttle      | 120/min configurado; sin alerta UX específica para 429                             |
| CI remoto     | Workflow alineado localmente; **GA no corrido** en origen j4 hasta push/PR         |
| Dependencias  | `composer audit` con avisos; Dependabot limitado a Actions                         |
| Accesibilidad | ConfirmDialog sin tests automatizados DOM; teclado parcial en aceptación           |
| Agentes IA    | Fixtures y correos pueden contener instrucciones adversarias                       |

---

## Comandos de arranque y verificación

### Arranque (sin cambio respecto a j3)

```text
php artisan serve --host=127.0.0.1 --port=8000
npm run dev
```

Aplicación: `http://127.0.0.1:8000/` — `/unidades`, `/responsables`, `/solicitudes`

### Verificación recomendada (j4)

```text
composer ci:check
```

Incluye: formato/lint front (`vp check`), `vue-tsc`, PHPStan (512M), Pint, Pest **124**, Node **34**.

Build (como en GitHub Actions, tras `ci:check`):

```text
npm run build
```

Suites aisladas (depuración):

```text
php artisan test
node --test tests/Unit/*.test.mjs
```

---

## Pendientes recomendados (post-j4, no bloquean cierre documental)

1. Ejecutar **GitHub Actions** en remoto y archivar URL/run id (`mini-spec-ci-j4.md` §Validación remota).
2. Ampliar tests SEC-03/SEC-04 en responsables y solicitudes; opcional 429 (H-04 / SEC-05).
3. Completar **A11**, **Shift+Tab**, reactivar A3 y paginación A9 con más datos de lab si hace falta.
4. Valorar Dependabot Composer/npm y política de `composer audit` en CI (SEC-06/07/08).
5. Tests ligeros o e2e sobre `ConfirmDialog` (H-07).

---

## Índice de informes — `docs/jornada4/`

| Documento                                                                                                                                                                                                                         | Contenido                                                    |
| --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| [`estado-orquestacion.md`](estado-orquestacion.md)                                                                                                                                                                                | Bitácora de bloques, modelos, commits, pendientes operativos |
| [`linea-base.md`](linea-base.md)                                                                                                                                                                                                  | Bloque 2 — snapshot rama y primera verificación              |
| [`auditoria-inicial.md`](auditoria-inicial.md)                                                                                                                                                                                    | H-01…H-08 @ línea base                                       |
| [`informe-auditor-inicial.md`](informe-auditor-inicial.md)                                                                                                                                                                        | Resumen ejecutivo Bloque 3                                   |
| [`aceptacion-ui.md`](aceptacion-ui.md)                                                                                                                                                                                            | A1–A12 y complementos Responsables                           |
| [`seguridad-y-entrega.md`](seguridad-y-entrega.md)                                                                                                                                                                                | SEC-01…SEC-10, audits, CI pre/post 9                         |
| [`operacion-segura-agentes.md`](operacion-segura-agentes.md)                                                                                                                                                                      | Prompt injection, fixture nota externa                       |
| [`plan-orquestacion.md`](plan-orquestacion.md)                                                                                                                                                                                    | Plan clase j4                                                |
| [`plan-correcciones.md`](plan-correcciones.md) / [`resultado-correcciones.md`](resultado-correcciones.md) / [`revision-correcciones.md`](revision-correcciones.md)                                                                | Bloque 8                                                     |
| [`plan-ci.md`](plan-ci.md) / [`resultado-ci.md`](resultado-ci.md) / [`revision-ci.md`](revision-ci.md)                                                                                                                            | Bloque 9                                                     |
| [`decision-cliente-http.md`](decision-cliente-http.md) / [`plan-modernizacion.md`](plan-modernizacion.md) / [`resultado-modernizacion.md`](resultado-modernizacion.md) / [`revision-modernizacion.md`](revision-modernizacion.md) | Bloque 10–11                                                 |
| [`revision-plan-correcciones.md`](revision-plan-correcciones.md) / [`revision-plan-modernizacion.md`](revision-plan-modernizacion.md)                                                                                             | Revisiones de planes                                         |
| [`especialistas/README.md`](especialistas/README.md)                                                                                                                                                                              | Espejo roles j4 (gitignored en `.cursor/`)                   |
| **Este documento**                                                                                                                                                                                                                | Cierre consolidado j4                                        |

Mini-specs en `docs/especificaciones/`: `mini-spec-calidad-j4.md`, `mini-spec-ci-j4.md`, `mini-spec-modernizacion-http-j4.md`.

---

## Referencias cruzadas

- Continuidad operativa: [`../continuidad.md`](../continuidad.md)
- Arquitectura y capas: [`../arquitectura.md`](../arquitectura.md)
- Reglas globales: [`../../AGENTS.md`](../../AGENTS.md)
