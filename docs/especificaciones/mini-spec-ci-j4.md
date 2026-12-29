# Mini-spec: CI local y remoto (jornada 4)

Reglas del laboratorio en [`AGENTS.md`](../../AGENTS.md). Estado previo documentado en [`docs/jornada4/auditoria-inicial.md`](../jornada4/auditoria-inicial.md) (**H-01**, **H-08**), [`docs/jornada4/seguridad-y-entrega.md`](../jornada4/seguridad-y-entrega.md) (**SEC-06**, **SEC-07**).

**Este documento define el contrato de CI** tras el Bloque 9. No afirma que GitHub Actions esté en verde hasta que exista un **run remoto** con salida archivada (véase §Validación local vs remota).

---

## Objetivo

1. **Paridad:** un único comando local (`composer ci:check`) y el job remoto ejecutan la **misma** batería de comprobaciones.
2. **Cobertura JS:** incluir `node --test tests/Unit/*.test.mjs` en ese comando (cierra **H-01** / **SEC-07** frente a `docs/continuidad.md`).
3. **Eficiencia:** eliminar pasadas duplicadas de PHPStan/vue-tsc (**H-08**) y **un solo** `npm run build` en el runner (no repetir el build de `composer setup`).
4. **Reproducibilidad:** instalación desde **lockfiles** (`composer install`, `npm ci`).
5. **Entrega:** Dependabot para Actions, Composer y npm, sin upgrades inmediatos agresivos (**SEC-06**).

Fuera de alcance en este bloque (salvo acuerdo explícito): `composer audit` / `npm audit` como gate obligatorio en CI (**SEC-07** punto opcional), ampliar triggers de workflow a ramas distintas de las ya definidas.

---

## Comando canónico: `composer ci:check`

Debe ejecutar, **en este orden**, sin `continue-on-error` implícito (cualquier fallo aborta el script):

| #   | Gate                        | Comando efectivo                           | Notas                                                                     |
| --- | --------------------------- | ------------------------------------------ | ------------------------------------------------------------------------- |
| 1   | Formato markdown (Voidzero) | `npm run check` → `vp check`               | Afecta `docs/**` y demás `.md` del árbol configurado por el proyecto.     |
| 2   | Tipos Vue/TS                | `npm run types:check` → `vue-tsc --noEmit` | Una sola pasada por ejecución de `ci:check`.                              |
| 3   | Análisis estático PHP       | `phpstan analyse --memory-limit=512M`      | Una sola pasada (no repetir dentro del mismo `ci:check`).                 |
| 4   | Estilo PHP                  | `pint --parallel --test`                   | Equivalente a `@lint:check`.                                              |
| 5   | Pest (Feature/Unit PHP)     | `php artisan test`                         | Tras `php artisan config:clear` si el script `test` de Composer lo exige. |
| 6   | Tests Node del cliente      | `node --test tests/Unit/*.test.mjs`        | Suite documentada (**34** tests tras U6b, Bloque 8); obligatoria en CI.   |

**No** debe invocarse un sub-script que vuelva a ejecutar PHPStan o `vue-tsc` si ya corrieron en los pasos 2–3 (**H-08**). El script Composer `test` puede seguir existiendo para desarrollo, pero `ci:check` debe componer los pasos de forma explícita o delegar en un script `test:ci` sin duplicar estáticos.

Referencias de estado **antes** del Bloque 9 (solo lectura, no contrato futuro):

```64:77:c:\\Proyectos\\Cursor-ia\\proyecto1\\composer.json
        "ci:check": [
            "Composer\\Config::disableProcessTimeout",
            "npm run check",
            "npm run types:check",
            "@test"
        ],
        "test": [
            "@php artisan config:clear --ansi",
            "@lint:check",
            "@types:check",
            "@php artisan test"
        ],
```

---

## Base de datos en CI (SQLite temporal)

| Contexto                    | Comportamiento esperado                                                                                                                                                                                                                                                                                                                                            |
| --------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Pest / PHPUnit**          | `phpunit.xml` fuerza `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:` — la suite PHP **no** depende del fichero `database/database.sqlite` del workspace.                                                                                                                                                                                                           |
| **Runner (GitHub Actions)** | Preparación mínima de aplicación: `.env` desde `.env.example`, `APP_KEY` generado, fichero SQLite **efímero** en el job (p. ej. `touch database/database.sqlite` + `php artisan migrate --force`) solo si algún paso previo al Pest lo requiere (config cache, smoke). **No** usar `migrate:fresh`, `reset` ni borrar datos de un entorno local del desarrollador. |
| **Laboratorio local**       | SQLite persistente del desarrollador; las reglas de `AGENTS.md` siguen vigentes.                                                                                                                                                                                                                                                                                   |

Los tests de API en CI deben seguir ejecutándose contra la BD aislada de PHPUnit (`:memory:`), coherente con las reglas de pruebas del proyecto.

---

## CI remoto: `.github/workflows/tests.yml`

### Disparadores y permisos

- **on:** `push` a `main` y `pull_request` (sin cambiar el alcance salvo decisión de equipo).
- **permissions:** mínimo necesario — `contents: read` a nivel de workflow; `persist-credentials: false` en checkout.
- **Sin** `continue-on-error: true` en pasos del job.

### Instalación (lockfiles)

| Paso | Comando                                           | Prohibido en CI                              |
| ---- | ------------------------------------------------- | -------------------------------------------- |
| PHP  | `composer install --no-interaction --prefer-dist` | `composer update`, `composer setup` completo |
| Node | `npm ci`                                          | `npm install`                                |

Versiones de herramientas: PHP **8.3**, Node **22** (alineado al workflow actual). Acciones de terceros con **SHA** fijo; actualizaciones vía Dependabot, no a mano en cada PR.

### Secuencia del job (post-Bloque 9)

1. Checkout
2. setup-php + setup-node
3. **Preparar app (ligera):** `composer install`, copiar `.env`, `key:generate`, SQLite temporal del job + `migrate --force` si aplica
4. `npm ci`
5. **`composer ci:check`** (toda la batería de la tabla anterior, **sin** `npm run build` dentro de `ci:check`)
6. **`npm run build` una vez** — comprobación de que el frontend compila tras los gates; **no** duplicar este build en un paso previo tipo `composer setup`

Estado **antes** del Bloque 9: el workflow ejecutaba `composer setup` (incluye `npm install` + `npm run build`) y luego `composer ci:check`, con build duplicado y sin `node --test` en `ci:check`.

### Auditorías de dependencias

**SEC-07:** hoy `composer ci:check` y el workflow **no** exigen `composer audit` ni `npm audit`. Quedan como mejora opcional; si se añaden, deben ser pasos explícitos y con política acordada (fallo vs informativo), nunca con `continue-on-error` si se declaran bloqueantes.

---

## Dependabot (`.github/dependabot.yml`)

Contrato tras Bloque 9:

| `package-ecosystem` | `directory` | Política                                                                               |
| ------------------- | ----------- | -------------------------------------------------------------------------------------- |
| `github-actions`    | `/`         | Mantener: schedule semanal, **cooldown** (p. ej. `default-days: 5`), agrupación        |
| `composer`          | `/`         | Nuevo: mismas ideas — sin merges inmediatos; cooldown o agrupación para no inundar PRs |
| `npm`               | `/`         | Nuevo: idem                                                                            |

**Sin upgrades inmediatos:** usar `cooldown` y/o `groups` en los tres ecosistemas; evitar `open-pull-requests-limit` desmesurado. Los PRs de Dependabot **no** sustituyen la verificación humana del plan de clase ni un run de Actions en la rama.

---

## Validación local vs ejecución remota

| Afirmación                                   | Cuándo es válida                                                                                                                   |
| -------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| «`composer ci:check` en verde en mi máquina» | Solo con salida pegada en informe j4 o mensaje de implementador **en esa sesión/commit**.                                          |
| «CI / GitHub Actions en verde»               | Solo con **enlace o id de workflow run** (o log exportado) del repositorio remoto **después** de aplicar los cambios del Bloque 9. |
| «Paridad local/remota»                       | Mismo `composer ci:check` en ambos; diferencias de SO permitidas si lockfiles y versiones PHP/Node coinciden.                      |

El Documentador y el Auditor **no** documentan GA verde por inferencia a partir de continuidad histórica o de una pasada local anterior (**H-05**).

---

## Formato de documentación (`vp check`)

Si `npm run check` falla solo en markdown bajo `docs/jornada4/` (u otros `.md`):

- Corrección permitida en documentación: `npm run check -- --fix` o `npm run check:fix` (`package.json` → `vp check --fix`).
- No relajar reglas de `vp check` ni excluir carpetas sin acuerdo del orquestador.

---

## Aceptación (Bloque 9)

- **A1** — `composer ci:check` incluye `node --test tests/Unit/*.test.mjs`; un fallo en un `*.test.mjs` hace fallar CI local y remoto (**H-01**).
- **A2** — Una sola ejecución de PHPStan y de `vue-tsc` por `ci:check` (**H-08**).
- **A3** — Workflow usa `composer install` + `npm ci`; no `composer setup` completo; **un** `npm run build` al final del job.
- **A4** — `permissions: contents: read`; sin `continue-on-error` en el job.
- **A5** — Dependabot cubre `github-actions`, `composer` y `npm` con cooldown/agrupación (**SEC-06**).
- **A6** — Informe de cierre del bloque distingue verificación local y run de Actions (**SEC-07** / trazabilidad entrega).

---

## Trazabilidad

| Id         | Relación con este mini-spec                                                                                                |
| ---------- | -------------------------------------------------------------------------------------------------------------------------- |
| **H-01**   | Brecha: CI sin `node --test` → cerrada en **A1**.                                                                          |
| **H-08**   | Deuda: PHPStan duplicado vía `@test` → cerrada en **A2**.                                                                  |
| **SEC-07** | CI sin Node ni auditorías → Node obligatorio; auditorías opcionales.                                                       |
| **SEC-06** | Dependabot solo Actions → ampliado en **A5**.                                                                              |
| **H-05**   | Desalineación continuidad vs comando único → actualizar `docs/continuidad.md` en hito posterior si el orquestador lo pide. |

Plan de implementación: [`docs/jornada4/plan-ci.md`](../jornada4/plan-ci.md).
