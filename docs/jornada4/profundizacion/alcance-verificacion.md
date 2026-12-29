# Alcance real de las verificaciones automáticas (j4)

**Fecha:** 2026-12-29  
**Método:** lectura de `.github/workflows/tests.yml`, `composer.json`, `package.json`, `phpunit.xml`, `phpstan.neon`, `tsconfig.json`, `vite.config.ts` y informes j4 (`mini-spec-ci-j4.md`, `resultado-ci.md`, `informe-auditoria.md`, `estado-orquestacion.md`, `aceptacion-ui.md`). **Sin** modificar workflow ni ejecutar push/remoto.

**Evidencia de ejecución**

| Fuente                   | Alcance                                                                                                                                                     | Notas                                                                           |
| ------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------- |
| **Local (working tree)** | `composer ci:check` verde en sesiones documentadas 2026-12-29 (Pest **125**, Node **41** tras SU19; cifras **no** vinculadas a un SHA publicado en remoto). | Incluye cambios de profundización aún sin commit en `j4/calidad-modernizacion`. |
| **GitHub Actions**       | **No ejecutado** en j4 según `resultado-ci.md`, `informe-auditoria.md`, `estado-orquestacion.md` (política sin push).                                       | Ningún run id archivado; no afirmar paridad remota verificada.                  |

---

## Cadena real de `composer ci:check`

Definición actual en `composer.json` (orden **secuencial**; Composer aborta ante exit ≠ 0):

| #   | Paso en `ci:check`                                               | Comando efectivo                                      |
| --- | ---------------------------------------------------------------- | ----------------------------------------------------- |
| 1   | `npm run check`                                                  | `vp check` (formato/lint front según config Voidzero) |
| 2   | `npm run types:check`                                            | `vue-tsc --noEmit`                                    |
| 3   | `@types:check`                                                   | `phpstan analyse --memory-limit=512M`                 |
| 4   | `@test:ci` → `config:clear` + `@lint:check` + `php artisan test` | `pint --parallel --test`; Pest/PHPUnit                |
| 5   | (explícito)                                                      | `node --test tests/Unit/*.test.mjs`                   |

`test:ci` **no** repite PHPStan ni `vue-tsc` (cierre **H-08** documentado en Bloque 9).

**Workflow remoto** (mismo job, sin `continue-on-error: true`):

1. `composer install --no-interaction --prefer-dist`
2. `.env.example` → `.env`, `key:generate`, `touch database/database.sqlite`, `migrate --force`
3. `npm ci`
4. `composer ci:check`
5. `npm run build` → `vp build`

Si falla un paso, el job falla (fail-fast por defecto). El **build no** está dentro de `ci:check`; un error de compilación solo aparece en el **paso 5** del workflow, no en el comando local `composer ci:check` a menos que se ejecute `npm run build` aparte.

**Disparadores:** `push` a rama **`main`** y `pull_request` (`.github/workflows/tests.yml`). Un `push` solo a `j4/calidad-modernizacion` **no** dispara el workflow por `push`; solo vía PR (o merge a `main`).

---

## ¿Puede ocultarse un fallo?

| Mecanismo                                | ¿Oculta errores?                                           | Evidencia                                              |
| ---------------------------------------- | ---------------------------------------------------------- | ------------------------------------------------------ |
| `continue-on-error` en workflow          | **No** usado                                               | `tests.yml`                                            |
| Sub-scripts Composer anidados            | **No** — fallo propaga exit code                           | Comportamiento estándar Composer                       |
| `Composer\Config::disableProcessTimeout` | **No** — solo quita timeout                                | `ci:check`                                             |
| Pest en `:memory:` vs `migrate` en GA    | **No** oculta fallos PHP; Pest ignora el SQLite de archivo | `phpunit.xml` `force="true"` en `DB_DATABASE=:memory:` |
| `node --test tests/Unit/*.test.mjs`      | **No** incluye `tests/evaluacion-responsables/**`          | Glob fijo; carpeta de evaluación **fuera** de CI       |
| `vp check` solo en markdown              | Puede fallar por **docs** aunque la app compile            | Bloque 2 j4 (historial)                                |

No se detectó paso que marque fallos como éxito. La **separación** `ci:check` vs `npm run build` implica que en local alguien puede pasar `composer ci:check` sin haber compilado hasta ejecutar `npm run build` explícitamente (el workflow remoto sí exige build).

---

## Tabla de cobertura por requisito / riesgo

Leyenda **CI:** paso dentro de `composer ci:check` en workflow (sí/no). **Limitación:** hueco material respecto al riesgo.

| Requisito / riesgo                                                           | Comprobación que lo cubre                                                                                   | Comando / artefacto                                                | En CI (`ci:check` o job)                  | Limitación                                                                                               |
| ---------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------ | ----------------------------------------- | -------------------------------------------------------------------------------------------------------- |
| **Reglas de negocio — asignación responsable**                               | Pest Feature A4–A12, RA*, RI16; Action `AsignarResponsableSolicitud` ejercida vía HTTP                      | `php artisan test` (`test-ResponsableApiTest.php`)                 | Sí (`@test:ci`)                           | No prueba concurrencia ni UI de confirmación                                                             |
| **Reglas de negocio — transiciones estado**                                  | S6, T6, ST1; `puedeTransicionarA`; `TransicionarEstadoSolicitud`                                            | `test-SolicitudApiTest.php`, `test-SolicitudNormalizationTest.php` | Sí                                        | Sin job/batch programado                                                                                 |
| **Reglas de negocio — unidades / solicitudes altas**                         | S1–S4, U*, L*                                                                                               | Feature + Unit PHP                                                 | Sí                                        | Datos de prueba sintéticos, no seed de lab                                                               |
| **Contratos API — JSON `data`/`meta`, 422/404**                              | Feature APIs; Node mocks de URLs y cuerpos (SU6, RU1, U5, U6b)                                              | Pest + `node --test`                                               | Sí                                        | Node **no** valida servidor real; mock `fetch`                                                           |
| **Contratos API — listado filtros estado+responsable**                       | A9, A10, RF1, RF1b, L7; SU8/SU19 (cliente URL)                                                              | Pest + Node                                                        | Sí                                        | Filtro D3: lógica `responsableFiltroTrasCatalogo` solo en Node SU19 + grep panel                         |
| **Cliente HTTP — kinds success/validation/http/connection/protocol/aborted** | U6, U6b, `test-httpClient.test.mjs`, L1/L1b (carrera listado)                                               | `node --test`                                                      | Sí                                        | Carrera listado solo **UnidadesPanel**; resto paneles sin L1                                             |
| **Compilación frontend**                                                     | Bundling Vite + Vue                                                                                         | `npm run build` (`vp build`)                                       | **Solo paso 5 del job**, no en `ci:check` | Local puede omitir build; errores solo en workflow o build manual                                        |
| **Tipos TS en `resources/js`**                                               | `vue-tsc --noEmit`                                                                                          | `npm run types:check`                                              | Sí (paso 2)                               | `tsconfig.json` **include** solo `resources/js/**` — **`src/components` (paneles) no entran en vue-tsc** |
| **Tipos / sintaxis JS en `src/`**                                            | Indirectamente `vp build` en CI final                                                                       | `npm run build`                                                    | Sí (job)                                  | Sin `vue-tsc` sobre `src/`; errores de tipos allí solo en build                                          |
| **Estilo PHP**                                                               | Pint test                                                                                                   | `pint --parallel --test` vía `@lint:check`                         | Sí                                        | No cubre `src/` ni `tests/*.mjs`                                                                         |
| **Análisis estático PHP (app, routes, config)**                              | PHPStan nivel 7 (Larastan)                                                                                  | `phpstan analyse`                                                  | Sí (paso 3)                               | Paths: `app/`, `routes/`, `config/`, `database/` — **no** `src/` Vue/JS                                  |
| **Estilo / formato markdown y front (Voidzero)**                             | `vp check`                                                                                                  | `npm run check`                                                    | Sí (paso 1)                               | Puede bloquear CI por formato en `docs/jornada4/` sin fallo de app                                       |
| **Interacción visual (listados, formularios, diálogos)**                     | Aceptación manual MCP documentada (`aceptacion-ui.md`); Node **inspecciona fuente** (RU7, SU10, RU10, SU16) | No hay Playwright/Cypress en CI                                    | **No**                                    | A11, A9 pág. 2, 375px, parciales **fuera** de automatización                                             |
| **Teclado y foco (Shift+Tab, ConfirmDialog)**                                | Plan `test-inicio.md` IUS6; sin Pest/DOM                                                                    | —                                                                  | **No**                                    | `informe-auditoria.md`: Shift+Tab sin evidencia automatizada                                             |
| **Instalación reproducible**                                                 | Lockfiles                                                                                                   | GA: `composer install --prefer-dist`, `npm ci`                     | Sí (pasos previos a `ci:check`)           | Local puede usar `npm install`; no auditado en CI                                                        |
| **Auditoría vulnerabilidades deps**                                          | Manual / fuera de gate                                                                                      | `composer audit`, `npm audit` (documentado SEC-07)                 | **No**                                    | `mini-spec-ci-j4.md` — opcional, no bloqueante                                                           |
| **Seguridad — CORS / Origin**                                                | Parcial                                                                                                     | `test-UnidadSeguridadApiTest.php` (mutaciones unidades)            | Sí (Pest)                                 | Sin equivalente exhaustivo PATCH solicitudes/responsables + throttle SEC                                 |
| **Regresión menu / inicio**                                                  | IU1–IU6 Node, `test-InicioTest.php`                                                                         | Pest + Node                                                        | Sí                                        | Superficial (texto/estructura), no navegación real                                                       |
| **Profundización mutaciones / red**                                          | Informes P1–P2; tests añadidos (A6 refuerzo, cargaListado, etc.)                                            | Incluidos en suites anteriores si en árbol                         | Sí cuando están commiteados en rama       | Experimentos browser P2 **pendientes**                                                                   |

---

## Instalación desde lockfiles (detalle)

| Ecosistema           | CI                                                           | Local canónico (`mini-spec-ci-j4`) | Riesgo si se incumple |
| -------------------- | ------------------------------------------------------------ | ---------------------------------- | --------------------- |
| PHP                  | `composer install --no-interaction --prefer-dist`            | Mismo + `composer.lock`            | Versiones drift       |
| Node                 | `npm ci`                                                     | Mismo + `package-lock.json`        | Versiones drift       |
| Prohibido en spec CI | `composer setup`, `npm install`, `composer update` en runner | —                                  | Reproducibilidad      |

---

## Relación con informes jornada 4

| Documento                | Aporte a este informe                                                                                                               |
| ------------------------ | ----------------------------------------------------------------------------------------------------------------------------------- |
| `mini-spec-ci-j4.md`     | Contrato objetivo de paridad local/remota y orden de gates                                                                          |
| `resultado-ci.md`        | Última corrida local **documentada en Bloque 9** (124 Pest, 34 Node); **superada** en working tree actual (125/41) sin nuevo commit |
| `informe-auditoria.md`   | GA no corrido; SEC-07 audits fuera; aceptación UI parcial                                                                           |
| `estado-orquestacion.md` | H-01/H-08 cerrados en scripts; GA pendiente                                                                                         |
| `aceptacion-ui.md`       | Qué **no** cubre la automatización (A11, Shift+Tab, etc.)                                                                           |

---

## Tres limitaciones más importantes

1. **CI remoto no verificado en j4** — El workflow está alineado en papel con `composer ci:check` + `npm run build`, pero **no hay evidencia de ejecución en GitHub Actions** para la rama de trabajo ni para el working tree actual; cualquier diferencia de runner (extensiones PHP, SO) permanece desconocida hasta un PR/run archivado.

2. **Cobertura de interfaz y accesibilidad casi nula en automatización** — Lo visual, confirmaciones en pantalla, teclado/foco y flujos integrados Responsables↔Solicitudes dependen de aceptación manual (`aceptacion-ui.md`); los tests Node en Vue son en su mayoría **lectura de archivo** o mocks HTTP, no DOM ni navegador.

3. **Hueco entre análisis estático y compilación del código Vue “de negocio” en `src/`** — `vue-tsc` solo incluye `resources/js/**`; los paneles en `src/components` se validan principalmente al **`npm run build`** (paso final del job, **ausente** de `composer ci:check` local). Un desarrollador puede tener `ci:check` verde y fallar solo al compilar o en remoto en el paso de build.

---

## Referencias

- Workflow: [`.github/workflows/tests.yml`](../../../.github/workflows/tests.yml)
- Scripts: [`composer.json`](../../../composer.json), [`package.json`](../../../package.json)
- PHPUnit: [`phpunit.xml`](../../../phpunit.xml)
- Índice profundización: [`README.md`](README.md)
