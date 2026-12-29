# Resultado — Bloque 9 (CI)

**Rama:** `j4/calidad-modernizacion`  
**Contrato:** [`mini-spec-ci-j4.md`](../especificaciones/mini-spec-ci-j4.md), [`plan-ci.md`](plan-ci.md)  
**Implementador:** sesión Bloque 9 (sin commit; orquestador commitea).

---

## Archivos tocados

| Archivo                                         | Cambio                                                                                                                                                                                                                  |
| ----------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `composer.json`                                 | `ci:check` sin `@test` (H-08); nuevo `test:ci` (Pint + Pest); `node --test tests/Unit/*.test.mjs` en CI local (H-01). `composer test` sin cambios.                                                                      |
| `.github/workflows/tests.yml`                   | Sin `composer setup`; `composer install`, `.env` + `key:generate`, SQLite efímero + `migrate --force`, `npm ci`, `composer ci:check`, `npm run build` al final. SHAs y `permissions`/`persist-credentials` conservados. |
| `.github/dependabot.yml`                        | Ecosistemas `composer` y `npm` en `/`, schedule semanal, `cooldown.default-days: 5`, grupos (SEC-06).                                                                                                                   |
| `docs/jornada4/resultado-ci.md`                 | Este informe.                                                                                                                                                                                                           |
| Formato `vp check --fix` (sin cambio semántico) | `docs/especificaciones/mini-spec-calidad-j4.md`, varios `docs/jornada4/*.md` ya trackeados, `docs/pruebas/test-unidades.md`, `src/services/unidadesApi.js`.                                                             |

**No tocado:** `docs/continuidad.md` (regla H-05 / alcance implementador).  
**No tocado:** `composer.lock`, `package-lock.json`, upgrades de dependencias.  
**SEC-07 opcional:** `composer audit` / `npm audit` no añadidos al workflow.

### `composer.json` — scripts relevantes

- **`ci:check`:** `npm run check` → `npm run types:check` → `@types:check` (PHPStan, una vez) → `@test:ci` → `node --test tests/Unit/*.test.mjs`.
- **`test:ci`:** `config:clear`, `@lint:check`, `php artisan test` (sin PHPStan).
- **`test`:** igual que antes (incluye `@types:check` para desarrollo local).

---

## Verificación local

### `composer ci:check`

- **Exit code:** `0` (PASS)
- **Resumen:**
    - `npm run check` — pass (96 archivos formateados)
    - `npm run types:check` (`vue-tsc`) — pass
    - `phpstan analyse` — pass (0 errores)
    - `pint --test` — pass
    - `php artisan test` (Pest) — **124** tests, **820** assertions, pass
    - `node --test tests/Unit/*.test.mjs` — **34** tests pass

### `npm run build`

- **Exit code:** `0` (PASS)
- Build Vite completado (~1.2s transformación; assets en `public/build/`).

---

## Validación remota GitHub Actions

### Push rama `j4/calidad-modernizacion` (2026-12-29)

- **Remoto:** `origin` → `github.com/patricio-silva-morales/proyecto_cursor`
- **HEAD publicado:** `5ec08e5` (commits profundización `11feeb6`, `2bc8fab`, `5ec08e5` sobre cierre j4)
- **Verificación local pre-push:** `composer ci:check` (125 Pest, 41 Node) y `npm run build` — exit 0

### Pull request y workflow

- **PR:** abrir manualmente (CLI `gh` no disponible en el entorno del orquestador):
  https://github.com/patricio-silva-morales/proyecto_cursor/compare/main...j4/calidad-modernizacion?expand=1
- **Disparador Actions:** el job `tests` corre en `pull_request` (y `push` a `main`); hasta que exista el PR, **no** hay run archivado.
- **Run id / URL:** pendiente de pegar tras el primer workflow en el PR (mini-spec §Validación local vs remota).

---

## Riesgos residuales

- Primer run en GA puede fallar si el runner difiere en extensiones PHP o caché; lockfiles y secuencia alinean con local.
- Dependabot abrirá PRs semanales (composer/npm); no implica merge automático (cooldown 5 días).
- Archivos markdown j4 **sin trackear** en la rama pueden requerir `npm run check:fix` antes del primer CI si se añaden al repo sin formatear.

---

## Criterios mini-spec (autocomprobación)

| Id                                                          | Estado local  |
| ----------------------------------------------------------- | ------------- |
| A1 — `node --test` en `ci:check`                            | OK            |
| A2 — Una pasada PHPStan + vue-tsc en `ci:check`             | OK            |
| A3 — Workflow `install` + `npm ci`; un `build` al final     | OK (diff)     |
| A4 — `permissions: contents: read`; sin `continue-on-error` | OK (diff)     |
| A5 — Dependabot actions + composer + npm                    | OK (diff)     |
| A6 — Informe distingue local vs remoto                      | OK (este doc) |
