# Preparación de worktrees jornada 3

Registro de entorno local para el plan multiagente (diciembre 2026). Reglas globales en [`AGENTS.md`](../AGENTS.md). No sustituye [`continuidad.md`](continuidad.md).

## Herramientas comprobadas

| Herramienta | Versión  |
| ----------- | -------- |
| PHP         | 8.3.33   |
| Composer    | 2.5.8    |
| Node        | v24.15.0 |
| npm         | 11.12.1  |

Gestor JS: **npm** (`package-lock.json` en cada copia). Instalación: `npm ci` (sin regenerar el lock).

## Correspondencia git worktree

Salida de `git worktree list` (raíz `proyecto1` en `main`):

| Carpeta                                 | Rama             | Rol plan    |
| --------------------------------------- | ---------------- | ----------- |
| `C:/Proyectos/Cursor-ia/j3-individual`  | `j3/individual`  | Integrador  |
| `C:/Proyectos/Cursor-ia/j3-integracion` | `j3/integracion` | Integración |
| `C:/Proyectos/Cursor-ia/j3-datos`       | `j3/datos`       | Datos       |
| `C:/Proyectos/Cursor-ia/j3-api`         | `j3/api`         | API         |
| `C:/Proyectos/Cursor-ia/j3-frontend`    | `j3/frontend`    | Frontend    |
| `C:/Proyectos/Cursor-ia/j3-calidad`     | `j3/calidad`     | Calidad     |

Todas las correspondencias coinciden con el mapa acordado (`j3-*` → `j3/…`). Commit común al preparar: `d0c3d7e`.

## Procedimiento aplicado (por worktree, en serie)

1. `git status -sb` (sin cambiar de rama ni descartar cambios).
2. `composer install --no-interaction --no-scripts` (lock existente). Aviso Composer: lock no alineado con `composer.json` — **no** se ejecutó `update`.
3. Tras corregir `routes/web.php` (sin `settings.php`), `composer install` normal debe completar `package:discover`.
4. `npm ci` cuando hay `package-lock.json`.
5. `.env` creado desde `.env.example` si faltaba; `DB_CONNECTION=sqlite` y `DB_DATABASE=database/jornada3.sqlite` (archivo **dentro** del worktree).
6. `APP_KEY` generada solo si estaba vacía.
7. Touch de `database/jornada3.sqlite` si faltaba; `php artisan config:clear`; `db:show`; `php artisan migrate` (solo pendientes; sin seeders, sin `fresh`/`refresh`).

## Estado por worktree

| Worktree       | Rama           | Dependencias                                    | Base SQLite                        | Comprobaciones                                              | Estado    |
| -------------- | -------------- | ----------------------------------------------- | ---------------------------------- | ----------------------------------------------------------- | --------- |
| j3-individual  | j3/individual  | vendor + node_modules; locks sin cambios en git | `database/jornada3.sqlite` (local) | migrate OK; `npm run build`; Pest **105/105** (28 dic 2026) | **Listo** |
| j3-integracion | j3/integracion | idem                                            | idem                               | idem; Pest **124/124**; Node **33/33**                      | **Listo** |
| j3-datos       | j3/datos       | idem                                            | idem                               | idem                                                        | **Listo** |
| j3-api         | j3/api         | idem                                            | idem                               | idem                                                        | **Listo** |
| j3-frontend    | j3/frontend    | idem                                            | idem                               | idem                                                        | **Listo** |
| j3-calidad     | j3/calidad     | idem                                            | idem                               | idem                                                        | **Listo** |

**Sincronización (dic. 2026):** se copiaron desde `proyecto1` rutas, backend responsables, front, migraciones, docs y tests; se eliminó `routes/settings.php` stub; en cada copia: `composer install`, `php artisan migrate`, `npm ci`, `npm run build`.

**Git / secretos:** `.env` ignorado; `database/*.sqlite*` ignorado (`database/.gitignore`); `vendor/` y `node_modules/` ignorados. Ningún cambio en `composer.lock` ni `package-lock.json`.

**Pruebas:** conteos por rama en [`continuidad.md`](continuidad.md) (28 dic 2026: individual **105**, integración **124** Pest; integración **33** Node). SQLite en memoria en `phpunit.xml`. Node: `node --test tests/Unit/*.test.mjs`.

**Git:** commit `f6972e0` en `main`; las ramas `j3/*` avanzaron por fast-forward al mismo commit. Sin `git push` a remoto. Sin servidores ni seeders automáticos.
