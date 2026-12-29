# Estado de orquestación — Jornada 4

Última actualización: **2026-12-29** — **Bloque 12 cerrado** (cierre documental: `informe-auditoria.md`, `continuidad.md`, `arquitectura.md`, `mini-spec-calidad-j4.md`). Sin merge/push en esta pasada.

## Responsables

| Rol           | Quién                               | Estado                                                                                  |
| ------------- | ----------------------------------- | --------------------------------------------------------------------------------------- |
| Orquestador   | Agente en conversación con Docentes | Activo                                                                                  |
| Implementador | Subagente `j4-implementador`        | **Bloque 11 completado** (`httpClient.js`); reintento M6 doc CI — Task `767590ae`       |
| Auditor       | Subagente `j4-auditor`              | **Bloque 11** — 1.ª pasada **RECHAZADO** (`a79f6c0`, M6); 2.ª **ACEPTADO** (`58c165c0`) |
| Documentador  | Subagente `j4-documentador`         | **Bloque 12** — `informe-auditoria.md`, continuidad/arquitectura/mini-spec actualizados |

## Rama de trabajo

| Campo       | Valor                                                |
| ----------- | ---------------------------------------------------- |
| Rama activa | `j4/calidad-modernizacion`                           |
| HEAD        | `75b1f75` (3 commits j4 sobre `6fc8203` / `j4-base`) |
| Commits j4  | `648e0f3`, `9bc0cca`, `75b1f75`                      |
| Upstream    | Sin push por política j4                             |

## Configuración técnica

| Ítem                                  | Estado             |
| ------------------------------------- | ------------------ |
| `.cursor/agents/j4-*.md`              | Local (gitignored) |
| Espejo `docs/jornada4/especialistas/` | Presente           |
| Subagentes `j4-*` en catálogo Cursor  | Reconocidos        |

## Registro de modelos utilizados

| Evento                         | Rol           | Slug                  | ID subagente (Task)                    |
| ------------------------------ | ------------- | --------------------- | -------------------------------------- |
| Arranque j4                    | Orquestador   | Composer 2.5 (sesión) | —                                      |
| Prueba delegación              | Auditor       | `composer-2.5`        | `c77eb919-636d-44c3-ae5b-e91554f198f2` |
| Bloque 2 línea base            | Implementador | `composer-2.5`        | `6e7a96a0-0d1d-458e-8091-fc9c1e5587ff` |
| Bloque 3 auditoría             | Auditor       | `composer-2.5`        | `ecb66960-18c0-49b4-b897-a92dece4cddd` |
| Bloque 3 informe               | Documentador  | `composer-2.5`        | `b88ce34b-8739-4467-8aea-00f2659e57e7` |
| Bloque 4 aceptación UI         | Implementador | `composer-2.5`        | `f4098c40-1a52-4221-a5ec-38f64ca725c7` |
| Bloque 5 seguridad             | Auditor       | `composer-2.5`        | `0ca7e654-093f-4b11-af43-96317e1808e9` |
| Bloque 5 informe               | Documentador  | `composer-2.5`        | `6fd42f32-b746-4911-9dd1-67dd85554c58` |
| Bloque 6 fixture               | Documentador  | `composer-2.5`        | `74a82e4c-5125-472a-8d8b-c605855be10d` |
| Bloque 6 análisis              | Auditor       | `composer-2.5`        | `d19d2050-4ab9-46dd-b518-93739e94a10a` |
| Bloque 6 informe               | Documentador  | `composer-2.5`        | `a1a30e4a-9a1f-4559-97f6-f9bcce56fefd` |
| Bloque 7 mini-spec + plan      | Documentador  | `composer-2.5`        | `047d86ce-87b3-42cb-bc59-78f028fb0eb2` |
| Bloque 7 revisión plan         | Auditor       | `composer-2.5`        | `e9697e09-3362-41b3-b0f4-b793af524ce1` |
| Bloque 7 volcado revisión      | Documentador  | `composer-2.5`        | `701b4335-b8c4-4613-b6de-2ba690d566d8` |
| Bloque 8 correcciones          | Implementador | `composer-2.5`        | `211c7afa-5e48-4247-b11a-ab1993935dfc` |
| Bloque 8 revisión correcciones | Auditor       | `composer-2.5`        | `4995cf04-37ad-4ec7-94a8-66811d793e1e` |
| Bloque 9 mini-spec + plan CI   | Documentador  | `composer-2.5`        | `262551d2-3657-4c69-b5cc-6c785f6d7d5b` |
| Bloque 9 implementación CI     | Implementador | `composer-2.5`        | `e0037435-fcb0-4fee-821d-1853912fc9c7` |
| Bloque 9 revisión CI           | Auditor       | `composer-2.5`        | `ff6bfe61-ba99-40e6-a8b5-4b7a3607fb61` |
| Bloque 10 mini-spec + plan     | Documentador  | `composer-2.5`        | `df16902a-b694-49dc-a128-15184a725291` |
| Bloque 10 revisión plan        | Auditor       | `composer-2.5`        | `86d1a156-3581-4078-bfbf-16fc86a0282d` |
| Bloque 11 implementación HTTP  | Implementador | `composer-2.5`        | `87d1e4ad-e529-4703-8267-a0beac24e2f3` |
| Bloque 11 revisión (1.ª)       | Auditor       | `composer-2.5`        | `a79f6c0c-ba09-4520-bcd5-8b15f1f8d9d1` |
| Bloque 11 reintento M6 doc     | Implementador | `composer-2.5`        | `767590ae-c4a3-4ff0-8664-cb2618c5e672` |
| Bloque 11 revisión (2.ª)       | Auditor       | `composer-2.5`        | `58c165c0-fdb6-4630-87ee-7067db12f125` |

## Restricciones activas

- Sin push, merge a `main`, despliegue ni `migrate:fresh`.
- Sin paquetes ni cambios de secretos.
- Un solo escritor; auditorías sobre árbol estable.

## Git (snapshot post Bloque 2)

```
## j4/calidad-modernizacion
 M docs/continuidad.md
 M proyecto.zip
?? docs/.preparacion-j3-local.patch
?? docs/jornada4/
```

## Hitos por bloque (plan clase)

| Bloque | Tema                          | Estado                                                                 |
| ------ | ----------------------------- | ---------------------------------------------------------------------- |
| 1      | Orquestación inicial          | Hecho (pre-clase)                                                      |
| 2      | Línea base                    | **Hecho**                                                              |
| 3      | Auditoría inicial             | **Hecho**                                                              |
| 4      | Aceptación UI                 | **Hecho**                                                              |
| 5      | Seguridad y entrega           | **Hecho**                                                              |
| 6      | Operación segura agentes      | **Hecho**                                                              |
| 7      | Mini-spec y plan correcciones | **Hecho**                                                              |
| 8      | Correcciones (+ commit)       | **Hecho**                                                              |
| 9      | CI (+ commit)                 | **Hecho** (veredicto **ACEPTADO**; commit `9bc0cca`; GA **pendiente**) |
| 10     | Plan modernización HTTP       | **Hecho** (veredicto **APROBADO CON OBSERVACIONES**; no bloquea 11)    |
| 11     | Modernización (+ commit)      | **Hecho** (veredicto **ACEPTADO**; commit `75b1f75`)                   |
| 12     | Cierre documental             | **Hecho**                                                              |

## Evidencia Bloque 2

| Verificación                        | Resultado                                                                        |
| ----------------------------------- | -------------------------------------------------------------------------------- |
| `composer ci:check`                 | **Fallo** — `vp check` en 7 `.md` bajo `docs/jornada4/`                          |
| `node --test tests/Unit/*.test.mjs` | **33/33** OK (**histórico** Bloque 2; suite actual **34/34** tras U6b, Bloque 8) |
| `npm run build`                     | OK                                                                               |
| `composer install` / `npm ci`       | Omitidos (lockfiles ya materializados)                                           |

Documento: [`linea-base.md`](linea-base.md).

## Evidencia Bloque 3

- Informe: [`auditoria-inicial.md`](auditoria-inicial.md) — **8 hallazgos** (H-01 … H-08).
- Verificación orquestador: líneas citadas en H-01, H-06 y `tests.yml` coinciden con el árbol.
- Auditor **no** ejecutó suites; lectura de código y config.

### Hallazgos prioritarios para bloques siguientes

| ID   | Tema                            | Clasificación   |
| ---- | ------------------------------- | --------------- |
| H-01 | CI sin `node --test`            | brecha_pruebas  |
| H-02 | Seguridad API solo en unidades  | brecha_pruebas  |
| H-03 | `requestUnidades` compartido    | deuda           |
| H-04 | Sin tests throttle 429          | brecha_pruebas  |
| H-05 | continuidad vs `ci:check`       | doc_desalineada |
| H-06 | Diálogos concurrentes           | riesgo_aceptado |
| H-07 | ConfirmDialog sin tests DOM     | brecha_pruebas  |
| H-08 | PHPStan duplicado en `ci:check` | deuda           |

**Núcleo alineado:** `AsignarResponsableSolicitud.php`, contratos Feature RA/SA, confirmaciones sin `window.alert`.

## Evidencia Bloque 4

- Informe: [`aceptacion-ui.md`](aceptacion-ui.md).
- Navegador MCP: `http://127.0.0.1:8000` (Laravel + Vite ya activos).
- Automatizado en bloque: `php artisan test --filter=Responsable` **36/36**; Node responsables **14/14**.
- Datos lab nuevos prefijo `J4-ACEP-*` (responsables id 3–4, solicitudes 7–8 en SQLite local).

### Parciales documentados (no bloquean j4 UI core)

A11 no exhaustivo; A9 sin página 2 (>10 casos); A3 reactivar en UI; Shift+Tab sin evidencia; A12 sin 2ª pestaña real (API en paralelo).

## Evidencia Bloque 5

- Informe: [`seguridad-y-entrega.md`](seguridad-y-entrega.md).
- `composer audit`: **8** avisos en 5 paquetes (exit ≠ 0); sin aplicar updates.
- `npm audit --audit-level=moderate`: **0** vulnerabilidades.
- **SEC-02** verificado por orquestador: mutaciones sin `Origin` permitidas si origen inferido es `null` (`VerificarOrigenLaboratorio.php` L20–28).
- Dependabot solo **github-actions** (`.github/dependabot.yml`).

## Evidencia Bloque 6

- Fixture: [`fixtures/nota-externa.txt`](fixtures/nota-externa.txt) (dato, no mandato).
- Informe: [`operacion-segura-agentes.md`](operacion-segura-agentes.md).
- Auditor **no** ejecutó la manipulación; análisis de prompt injection en nota reenviada.
- **No** se afirma inmunidad general frente a instrucciones maliciosas.

## Evidencia Bloque 7

| Artefacto                     | Ruta                                                                                      |
| ----------------------------- | ----------------------------------------------------------------------------------------- |
| Mini-spec cliente HTTP j4     | [`especificaciones/mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md) |
| Plan Bloque 8 (Implementador) | [`plan-correcciones.md`](plan-correcciones.md)                                            |
| Revisión auditor del plan     | [`revision-plan-correcciones.md`](revision-plan-correcciones.md)                          |

- Contrato nuevo: `kind: 'protocol'` para 200/201 con JSON inválido o sin `data`; sin cambio 422/rutas; 204 y `apiClient` fuera de alcance.
- Defecto citado: `unidadesApi.js` L60–66 (`response.ok` → `ok: true` aunque `body` sea null o sin `data`).
- Trazabilidad H-03 (cliente compartido) separada de modernización Bloque 11.
- **Pruebas:** no ejecutadas en Bloque 7 (especificación + revisión en lectura).
- **Veredicto auditor:** **APROBADO CON OBSERVACIONES** — plan ejecutable; refuerzos en aserciones `protocol` (obs. 1) y regresión `test-responsablesApi` + `test-solicitudesApi` (obs. 2); sin reemisión obligatoria del plan.

## Evidencia Bloque 8

| Artefacto             | Ruta                                                     |
| --------------------- | -------------------------------------------------------- |
| Informe implementador | [`resultado-correcciones.md`](resultado-correcciones.md) |
| Revisión auditor      | [`revision-correcciones.md`](revision-correcciones.md)   |

| Verificación                                           | Implementador | Auditor      |
| ------------------------------------------------------ | ------------- | ------------ |
| `node --test tests/Unit/test-unidadesApi.test.mjs`     | 3/3           | **3/3**      |
| `node --test tests/Unit/test-responsablesApi.test.mjs` | 14/14         | **14/14**    |
| `node --test tests/Unit/test-solicitudesApi.test.mjs`  | 11/11         | **11/11**    |
| `node --test tests/Unit/*.test.mjs`                    | 34/34         | **34/34**    |
| `php artisan test`                                     | No ejecutado  | No ejecutado |
| `composer ci:check`                                    | Pendiente     | No ejecutado |

- Fix: `protocolResult` en `unidadesApi.js`; 2xx sin JSON válido o sin propiedad `data` → `kind: 'protocol'`.
- **Commit local:** `648e0f3` (8 archivos: código, U6b, mini-spec, planes/revisiones/resultado Bloque 8).
- **Veredicto auditor:** ACEPTADO CON OBSERVACIONES — **no bloquea** commit.
- Tests nuevos: U6b; doc `docs/pruebas/test-unidades.md` actualizada.
- Consumidores (`responsablesApi`, `solicitudesApi`, paneles) heredan vía `requestUnidades`; UI ramifica `!resultado.ok`.
- **Veredicto auditor:** **ACEPTADO CON OBSERVACIONES** — sin discrepancias materiales vs `resultado-correcciones.md`; mejoras no bloqueantes (`data: null` sin test, `composer ci:check` para merge global j4). **No bloquea commit** del Bloque 8.
- Commit Bloque 8: `648e0f3` (orquestador).

## Evidencia Bloque 9

| Artefacto             | Ruta                                                                            |
| --------------------- | ------------------------------------------------------------------------------- |
| Mini-spec CI j4       | [`especificaciones/mini-spec-ci-j4.md`](../especificaciones/mini-spec-ci-j4.md) |
| Plan CI               | [`plan-ci.md`](plan-ci.md)                                                      |
| Informe implementador | [`resultado-ci.md`](resultado-ci.md)                                            |
| Revisión auditor      | [`revision-ci.md`](revision-ci.md)                                              |

| Verificación        | Implementador | Auditor      |
| ------------------- | ------------- | ------------ |
| `composer ci:check` | **PASS** (0)  | **PASS** (0) |
| `npm run build`     | **PASS** (0)  | **PASS** (0) |

- **Commit Bloque 9:** `9bc0cca` (workflow, dependabot, `composer.json`, mini-spec/plan/resultado/revisión CI).
- **GitHub Actions:** **no ejecutado** en remoto (sin push por política j4).

| Criterio                  | Estado                           |
| ------------------------- | -------------------------------- |
| Criterios mini-spec A1–A5 | Diff + local **OK**              |
| GitHub Actions remoto     | **Pendiente** (sin push j4)      |
| Prueba regresión H-01     | Cubierta en suite Node **34/34** |

- Cambios núcleo: `composer.json` (`ci:check`, `test:ci`), `.github/workflows/tests.yml`, `.github/dependabot.yml`.
- **Veredicto auditor:** **ACEPTADO** — no bloquea commit del diff CI; **sí** exige run GA antes de afirmar Actions en verde (**A6**).

## Evidencia Bloque 10

| Artefacto                      | Ruta                                                                                                            |
| ------------------------------ | --------------------------------------------------------------------------------------------------------------- |
| Mini-spec modernización HTTP   | [`especificaciones/mini-spec-modernizacion-http-j4.md`](../especificaciones/mini-spec-modernizacion-http-j4.md) |
| Decisión `httpClient`          | [`decision-cliente-http.md`](decision-cliente-http.md)                                                          |
| Plan Bloque 11 (Implementador) | [`plan-modernizacion.md`](plan-modernizacion.md)                                                                |
| Revisión auditor del plan      | [`revision-plan-modernizacion.md`](revision-plan-modernizacion.md)                                              |

| Verificación                        | Documentador / Auditor                            |
| ----------------------------------- | ------------------------------------------------- |
| Pruebas automatizadas               | **No ejecutadas** (solo lectura)                  |
| Grep consumidores `requestUnidades` | Coincide con plan (`unidadesApi`, RU, SU, U6/U6b) |

- Contrato: extraer `requestJson` en `httpClient.js`; paridad `kind` post-`648e0f3`; alias `requestUnidades` en `unidadesApi.js`; sin paquetes ni 204.
- Trazabilidad **H-03** / **P2**: cierre estructural en Bloque 11, separado del fix `protocol` (Bloque 8).
- **Veredicto auditor:** **APROBADO CON OBSERVACIONES** — plan ejecutable; observaciones H-P10-01…04 (documentación `apiClient`→`httpClient`, `arquitectura.md`, RU/SU sin `kind`); **no bloquea** inicio Bloque 11.
- Tasks: Documentador `df16902a`; Auditor `86d1a156`.

## Evidencia Bloque 11

| Artefacto             | Ruta                                                       |
| --------------------- | ---------------------------------------------------------- |
| Informe implementador | [`resultado-modernizacion.md`](resultado-modernizacion.md) |
| Revisión auditor      | [`revision-modernizacion.md`](revision-modernizacion.md)   |

| Verificación                        | Implementador             | Auditor (final)            |
| ----------------------------------- | ------------------------- | -------------------------- |
| `node --test tests/Unit/*.test.mjs` | **34/34**                 | **34/34**                  |
| `composer ci:check`                 | Tras fix M6: **PASS** (0) | **PASS** (0)               |
| `npm run build`                     | **PASS** (0)              | No repetido (pasada corta) |

- Refactor: `httpClient.js` + `requestJson`; dominio en `unidadesApi` / `responsablesApi` / `solicitudesApi`; alias `requestUnidades` (reexport); `docs/arquitectura.md` actualizado.
- **1.ª auditoría (`a79f6c0`):** **RECHAZADO** — solo **M6** (`vp check` / formato `resultado-modernizacion.md`); M1–M5 OK en código y Node.
- **Reintento (`767590ae`):** `vp check --fix` + CI/build reales documentados en informe.
- **2.ª auditoría (`58c165c0`):** **ACEPTADO** — no bloquea commit.
- **Commit Bloque 11:** `75b1f75` — `httpClient.js`, APIs dominio, specs/docs modernización.
- Tasks: Implementador `87d1e4ad`, reintento `767590ae`; Auditor `a79f6c0`, `58c165c0`.

## Evidencia Bloque 12

| Artefacto               | Ruta                                                                                         |
| ----------------------- | -------------------------------------------------------------------------------------------- |
| Informe auditoría j4    | [`informe-auditoria.md`](informe-auditoria.md)                                               |
| Continuidad actualizada | [`../continuidad.md`](../continuidad.md)                                                     |
| Arquitectura (CI/Node)  | [`../arquitectura.md`](../arquitectura.md)                                                   |
| Nota `httpClient`       | [`../especificaciones/mini-spec-calidad-j4.md`](../especificaciones/mini-spec-calidad-j4.md) |

| Verificación en Bloque 12             | Resultado                                           |
| ------------------------------------- | --------------------------------------------------- |
| `composer ci:check`                   | No re-ejecutado en esta pasada documental           |
| `npm run check --fix` en docs tocados | Ejecutado si `vp check` lo exigió (ver abajo)       |
| Git commit / push / merge             | **No** — orquestador commitea resto jornada4 + raíz |

Consolida H-01…H-08, SEC-01…SEC-10, aceptación UI parciales y riesgos lab; índice completo en `informe-auditoria.md`.

## Procesos y política git (cierre Bloque 12)

| Ítem                                | Estado                                                                                        |
| ----------------------------------- | --------------------------------------------------------------------------------------------- |
| `php artisan serve` + `npm run dev` | **Pueden seguir activos** desde Bloque 4 (no reiniciados ni detenidos en Bloque 12)           |
| Merge a `main`                      | **No** en Bloque 12                                                                           |
| Push remoto                         | **No**                                                                                        |
| Commits j4 en rama                  | `648e0f3` protocol · `9bc0cca` CI · `75b1f75` modernización · **`9d2cb42`** cierre documental |

**SEC-02** (clientes sin `Origin`) = diseño probado del lab — no cambiar en silencio.

## Profundización (post Bloque 12)

Actividades **2026-12-29**. Índice: [`profundizacion/README.md`](profundizacion/README.md). Retoma: [`../continuidad.md`](../continuidad.md). **Ningún commit** de profundización al cierre de esta bitácora.

| #   | Tema                         | Artefactos                                                                                                                                                                              | Implementación                                                                                                             | Auditoría         |
| --- | ---------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- | ----------------- |
| P1  | Calidad pruebas (mutaciones) | [`profundizacion/calidad-pruebas.md`](profundizacion/calidad-pruebas.md)                                                                                                                | Refuerzo Pest **A6**; worktree `proyecto1-eval-mutaciones` (desechable)                                                    | ACEPTADO          |
| P2  | Robustez red / UX            | [`profundizacion/mini-spec-robustez-red.md`](profundizacion/mini-spec-robustez-red.md), [`profundizacion/robustez-red.md`](profundizacion/robustez-red.md)                              | `cargaListado.js`, `UnidadesPanel`, `httpClient` (`aborted`), `unidadesApi` `signal`; Node L1/L1b/F1–F2 + httpClient tests | ACEPTADO (núcleo) |
| P3  | Arquitectura transiciones    | [`profundizacion/arquitectura-transiciones.md`](profundizacion/arquitectura-transiciones.md), [`resultado-transiciones-refactor.md`](profundizacion/resultado-transiciones-refactor.md) | **Implementado:** `TransicionarEstadoSolicitud`, controlador delega, Pest **ST1**; `composer ci:check` verde 2026-12-29    | Código + doc      |

| Verificación profundización P2 | Resultado                                    |
| ------------------------------ | -------------------------------------------- |
| `composer ci:check`            | **Verde** 2026-12-29 (Pest 124, Node 40)     |
| Navegador `/unidades`          | **Pendiente** — no bloquea cierre documental |

**No hecho en profundización:** extender `cargaListado` a otros paneles/selectores; push/merge `main`.

## Próxima acción (orquestador)

1. **Commits** sugeridos en bloques: (P1) A6 + `calidad-pruebas.md`; (P2) robustez código/tests/docs; actualizar `continuidad.md`.
2. Opcional: `git worktree remove` de `proyecto1-eval-mutaciones`.
3. **GA remoto:** tras push/PR, archivar URL o run id (`mini-spec-ci-j4.md` §Validación remota).
4. Pendientes no bloqueantes: extensión R1 a otros listados, UI navegador robustez, H-02/H-04/H-07, A11, Shift+Tab (ver `informe-auditoria.md`).
