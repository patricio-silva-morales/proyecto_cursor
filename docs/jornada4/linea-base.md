# Línea base técnica — Jornada 4 (Bloque 2)

## Fecha y hora (aproximada)

2026-12-29, ~10:50 ART (UTC−3).

## Rama activa al cierre del bloque

| Campo           | Valor                                                               |
| --------------- | ------------------------------------------------------------------- |
| Rama            | `j4/calidad-modernizacion`                                          |
| HEAD            | `6fc8203bb629176bf5091ee3608ed429c3aef73b`                          |
| Tracking remoto | Sin upstream configurado en esta rama (solo `main` → `origin/main`) |

### Cómo se obtuvo la rama

1. Al iniciar el bloque el repositorio **ya estaba** en `j4/calidad-modernizacion`.
2. Se inspeccionó la rama **antes** de reutilizarla:
    - `git log main..j4/calidad-modernizacion` → **sin commits** propios.
    - `git log j4/calidad-modernizacion..main` → **sin commits** en `main` que falten en j4.
    - `merge-base` = `6fc8203` (mismo puntero que `main` y `j4/calidad-modernizacion`).
3. **No** se creó rama nueva: reutilizar `j4/calidad-modernizacion` apunta al mismo HEAD que `main`; es el punto de partida acordado para calidad y modernización.

## Snapshot git

### `git status -sb` (al cierre)

```
## j4/calidad-modernizacion
 M docs/continuidad.md
 M proyecto.zip
?? docs/.preparacion-j3-local.patch
?? docs/jornada4/
```

### Últimos commits relevantes (`git log -5 --oneline`)

```
6fc8203 Registrar SHA de etiquetas j3-integrado-main y j4-base en integracion-j3.md.
1b1760e Cerrar integracion j3 en main: verificacion, j4-base y PHPStan en CI.
87851b3 Documentar incremento Responsables y cierre operativo j3/integracion.
615d0ef Integrar pruebas de Responsables
aa69907 Integrar frontend de Responsabilidad
```

## Cambios locales no commiteados (no modificados en este bloque)

| Estado          | Ruta                                                                       |
| --------------- | -------------------------------------------------------------------------- |
| Modificado      | `docs/continuidad.md`                                                      |
| Modificado      | `proyecto.zip`                                                             |
| Sin seguimiento | `docs/.preparacion-j3-local.patch`                                         |
| Sin seguimiento | `docs/jornada4/` (directorio completo, incluye este archivo tras creación) |

## Instalación de dependencias

| Comando            | Resultado                                    |
| ------------------ | -------------------------------------------- |
| `composer install` | **Omitido** — `vendor/autoload.php` presente |
| `npm ci`           | **Omitido** — `node_modules/` presente       |

No se ejecutaron `composer setup`, migraciones ni seeders (según alcance del bloque).

## Verificaciones automáticas

| Comando                             | Resultado          | Notas                                                                                                                                                                                                                                                                                                                                                                                   |
| ----------------------------------- | ------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `composer ci:check`                 | **Fallo** (exit 1) | Falló en el primer paso: `npm run check` (`vp check`). Formato pendiente en 7 archivos bajo `docs/jornada4/` (README y especialistas, estado-orquestación, informe auditor, plan). **No** se alcanzaron `npm run types:check` (PHPStan), `@lint:check` ni `php artisan test`. No fue fallo de memoria PHPStan; el repo ya usa `--memory-limit=512M` en `composer.json` → `types:check`. |
| `node --test tests/Unit/*.test.mjs` | **Éxito** (exit 0) | 33 tests, 0 fallos (~188 ms)                                                                                                                                                                                                                                                                                                                                                            |
| `npm run build`                     | **Éxito** (exit 0) | `vp build` OK (~1,2 s); aviso npm sobre `devdir` en env; aviso opcional `fontaine` en plugin de fuentes                                                                                                                                                                                                                                                                                 |

## Versiones útiles

| Herramienta | Versión                        |
| ----------- | ------------------------------ |
| PHP         | 8.3.33 (cli, ZTS, Windows x64) |
| Node.js     | v24.15.0                       |

## Limitaciones del bloque

- No se normalizó formato markdown (`vp check --fix`) sobre `docs/jornada4/` para no alterar artefactos del orquestador/documentador sin encargo explícito.
- `composer ci:check` en rojo por formato de documentación; la línea base **no** confirma Pest/PHPStan/Pint en esta pasada.
- No `git stash`, `reset`, merge a `main`, push ni cambios en worktrees.
- Sin commits en este bloque (solo documentación de línea base añadida por el implementador).
- Entorno Windows / PowerShell; aviso `npm` sobre variable de entorno `devdir`.

## Referencias

- Reglas de laboratorio: `AGENTS.md`
- Suite objetivo documentada: `docs/continuidad.md`, `docs/integracion-j3.md`
