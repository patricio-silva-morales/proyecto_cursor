# Plan CI — Bloque 9 (Implementador)

**Repositorio:** `c:\Proyectos\Cursor-ia\proyecto1`  
**Contrato:** [`docs/especificaciones/mini-spec-ci-j4.md`](../especificaciones/mini-spec-ci-j4.md)  
**Hallazgos / seguridad:** **H-01**, **H-08** ([`auditoria-inicial.md`](auditoria-inicial.md)); **SEC-06**, **SEC-07** ([`seguridad-y-entrega.md`](seguridad-y-entrega.md))  
**Documentador:** Bloque 9 paso 1 (este plan).  
**Sin commits** en la pasada del Documentador; el Implementador entrega diff + evidencia de comandos.

---

## Objetivo del Implementador

Alinear `composer ci:check`, `.github/workflows/tests.yml` y `.github/dependabot.yml` con la mini-spec CI j4, sin nuevos paquetes, sin tocar secretos, sin `migrate:fresh` ni borrado de datos locales.

---

## Paso 1 — `composer.json` (scripts)

### 1.1 Redefinir `ci:check`

Sustituir la composición actual que termina en `@test` (que re-ejecuta `@types:check` / PHPStan — **H-08**) por una secuencia explícita:

1. `Composer\Config::disableProcessTimeout` (mantener)
2. `npm run check`
3. `npm run types:check` (`vue-tsc`)
4. `phpstan analyse --memory-limit=512M` (o `@types:check` **una vez**, sin repetir más abajo)
5. `@lint:check`
6. `@php artisan config:clear --ansi` (si hace falta para Pest)
7. `@php artisan test`
8. `node --test tests/Unit/*.test.mjs`

**Criterio:** al ejecutar `composer ci:check`, el log muestra **una** pasada de `phpstan analyse` y **una** de `vue-tsc`.

### 1.2 Script `test` (desarrollo)

Opciones válidas (elegir una, documentar en el informe de resultado):

- **A)** Dejar `test` como está para `composer test` local, sabiendo que duplica PHPStan respecto a `ci:check`; o
- **B)** Quitar `@types:check` de `test` y documentar que el análisis estático completo es `composer ci:check` o `composer types:check`.

No eliminar Pest ni Pint del flujo de desarrollo sin sustituto.

### 1.3 Verificación local (obligatoria en informe)

```bash
composer ci:check
```

Pegar salida (o resumen con exit code) en `docs/jornada4/resultado-correcciones.md` o archivo que indique el orquestador. Si falla en `vp check` por markdown j4, ver Paso 5 opcional.

**Prueba de regresión H-01:** introducir fallo temporal en un `*.test.mjs`, confirmar que `composer ci:check` sale con error; revertir antes del commit.

---

## Paso 2 — `.github/workflows/tests.yml`

### 2.1 Eliminar `composer setup`

Reemplazar el paso **Setup Application** que hoy ejecuta `composer setup` (install + migrate + `npm install` + **build**) por pasos explícitos:

| Orden sugerido   | Run                                                                                                     |
| ---------------- | ------------------------------------------------------------------------------------------------------- |
| Dependencias PHP | `composer install --no-interaction --prefer-dist`                                                       |
| Entorno          | Copiar `.env.example` → `.env`; `php artisan key:generate`                                              |
| SQLite del job   | Crear fichero temporal en el runner (p. ej. `database/database.sqlite`) y `php artisan migrate --force` |
| Dependencias JS  | `npm ci`                                                                                                |

### 2.2 Ejecutar checks y build

| Orden       | Run                 |
| ----------- | ------------------- |
| Gates       | `composer ci:check` |
| Build único | `npm run build`     |

**No** ejecutar `npm run build` antes de `ci:check` en el mismo job. **No** usar `npm install` en CI.

### 2.3 Permisos y robustez

- Conservar `permissions: contents: read`.
- Checkout con `persist-credentials: false`.
- **No** añadir `continue-on-error: true`.
- Mantener pins SHA en `actions/checkout`, `setup-php`, `setup-node`.

### 2.4 Verificación remota

Tras push/PR, adjuntar en informe **URL o id del workflow run**. No declarar «Actions verde» sin ese run (**mini-spec** §Validación local vs remota).

---

## Paso 3 — `.github/dependabot.yml`

Ampliar manteniendo el bloque actual de `github-actions` (schedule semanal, cooldown, grupo).

Añadir dos entradas `updates`:

- `package-ecosystem: composer`, `directory: "/"`
- `package-ecosystem: npm`, `directory: "/"`

Para cada una:

- `schedule.interval: weekly` (coherente con Actions)
- `cooldown` con `default-days` (p. ej. 5) y/o `groups` para agrupar parches
- Sin política de «abrir PR y mergear el mismo día»; el cooldown evita upgrades inmediatos en cascada (**SEC-06**)

No tocar `composer.lock` / `package-lock.json` manualmente salvo que un PR de Dependabot lo haga en su propio alcance.

---

## Paso 4 — Opcional: auditorías (**SEC-07**, no bloqueante del Bloque 9)

Si el orquestador lo autoriza en el mismo bloque:

- Paso separado en workflow o script: `composer audit` y/o `npm audit --audit-level=moderate`
- Definir si fallan el job o solo registran salida
- **Sin** `continue-on-error` si se declaran bloqueantes

Si no se implementa, dejar constancia en el informe de implementación.

---

## Paso 5 — Opcional: formato markdown (`vp check`)

Si `composer ci:check` falla en el primer paso por `.md` en `docs/jornada4/` (estado conocido desde línea base j4):

```bash
npm run check -- --fix
```

o `npm run check:fix` según `package.json`.

Limitar el alcance a archivos de documentación afectados; volver a ejecutar `composer ci:check`. Puede hacerlo Implementador o Documentador en paso doc-only acordado con el orquestador.

---

## Paso 6 — Documentación (solo si el orquestador lo encarga)

Este plan **no** exige al Implementador editar `docs/continuidad.md` (**H-05**). Si el orquestador pide alineación en el mismo bloque:

- §Arranque / §Pruebas: un solo comando `composer ci:check` incluye Pest **y** `node --test`
- Referenciar esta mini-spec

---

## Criterios de salida (checklist)

| #   | Criterio                                            | Evidencia             |
| --- | --------------------------------------------------- | --------------------- |
| 1   | `ci:check` con Node + sin duplicar PHPStan/vue-tsc  | Log local             |
| 2   | Workflow sin `composer setup`; `install` + `npm ci` | Diff `tests.yml`      |
| 3   | Un solo `npm run build` en el job, tras `ci:check`  | Diff `tests.yml`      |
| 4   | Dependabot: actions + composer + npm                | Diff `dependabot.yml` |
| 5   | Run de Actions (si hay remoto)                      | URL/run id            |
| 6   | Sin `continue-on-error`; permisos mínimos           | Revisión YAML         |

---

## Roles posteriores

| Rol              | Acción                                                                                                                            |
| ---------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| **Auditor**      | Contrastar diff con mini-spec; marcar en `revision-correcciones.md` pruebas ejecutadas vs pendientes; no asumir GA verde sin run. |
| **Documentador** | Actualizar `estado-orquestacion.md` / continuidad solo si el orquestador cierra el hito con evidencia.                            |

---

## Fuera de alcance

- Tests nuevos de seguridad (SEC-03–05), extracción `apiClient` (H-03), cambios en `confirmacion.js` (H-06).
- Añadir paquetes npm/Composer.
- `migrate:fresh`, `reset`, borrado de `database/database.sqlite` del desarrollador.
