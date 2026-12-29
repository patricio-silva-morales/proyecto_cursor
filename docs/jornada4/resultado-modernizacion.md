# Resultado Bloque 11 — Modernización HTTP

Rama: `j4/calidad-modernizacion`. Cierre **H-03**: transporte en `src/services/httpClient.js` (`requestJson`).

## Diff resumido

- Nuevo `httpClient.js` con helpers internos y `requestJson` (paridad `requestUnidades` post `648e0f3`).
- `unidadesApi.js`: solo dominio; `export { requestJson as requestUnidades }`.
- `responsablesApi.js` / `solicitudesApi.js`: import `requestJson` desde `httpClient.js`.
- `docs/arquitectura.md`: fila Cliente HTTP actualizada.
- Tests Node sin cambios (opción A: U6/U6b siguen importando `requestUnidades` desde `unidadesApi.js`).

## Humo navegador (opcional)

Servidor en `http://127.0.0.1:8000` activo.

| Ruta            | Resultado                                                                      |
| --------------- | ------------------------------------------------------------------------------ |
| `/unidades`     | OK — listado cargado (paginación «Página 1 de 2», acciones Editar/Desactivar). |
| `/responsables` | OK — shell y «Cargando responsables…»; título y filtros presentes.             |
| `/solicitudes`  | OK — shell y «Cargando solicitudes…»; título y filtros presentes.              |

Build de producción incluye chunk `httpClient-*.js` en manifest.

## Nota CI

`vp check --fix` sobre `docs/jornada4/revision-ci.md` y `docs/jornada4/resultado-modernizacion.md` (formato Markdown) fue necesario para `composer ci:check` verde en este worktree; no es parte del refactor HTTP.

---

## `node --test tests/Unit/*.test.mjs`

```text
✔ IU1 Welcome shows the Inicio title, short text and module links (1.521ms)
✔ IU2 Welcome does not render lists, forms or indicators (0.847ms)
✔ IU3 AppMenu marks Inicio as the current section on / (1.3705ms)
✔ IU5 AppMenu lists Responsables between Unidades and Solicitudes (0.3571ms)
✔ IU6 Welcome keeps Inicio without a responsables shortcut (0.2502ms)
✔ IU4 AppLayout shows the app name, menu and content slot (0.3503ms)
✔ RU1 listarResponsables sends q, activo, page and per_page with defaults (35.6273ms)
✔ RU2 crearResponsable posts JSON with nombre (1.5767ms)
✔ RU3 cambiarEstadoResponsable patches activo (0.4288ms)
✔ RU4 asignarResponsableSolicitud patches responsable_id (0.2729ms)
✔ RU5 listarResponsables can request only inactive records (0.3086ms)
✔ RU6 etiquetaResponsableSolicitud shows Sin asignar or nombre (0.2086ms)
✔ RU7 ResponsablesPanel registers searches filters and confirms deactivate (0.8193ms)
✔ RU8 ResponsablesTable shows nombre estado and toggle action (0.3647ms)
✔ RU9 SelectorResponsables lists only active responsables with search (0.3798ms)
✔ RU10 SolicitudDetalle assigns with confirmation and hides action when closed (0.5075ms)
✔ RU11 SolicitudesPanel labels inactive responsables and resets page on filter (0.5204ms)
✔ RU12 AppMenu includes Responsables route and section (0.4394ms)
✔ RU13 confirmacion.js treats /responsables as internal navigation (1.3162ms)
✔ RU14 ResponsableForm keeps field errors and blocks double submit while saving (0.5009ms)
✔ SU6 listarSolicitudes sends estado, page and per_page with defaults (30.3595ms)
✔ SU7 crearSolicitud posts JSON and omits cantidad for mantenimiento payloads (1.903ms)
✔ SU8 consultaListado and queryListado keep valid list params and restore defaults (0.4245ms)
✔ SU9 etiquetaTipo and etiquetaEstado show the Spanish labels (0.1689ms)
✔ SU10 SolicitudForm shows cantidad only for insumos and omits it for mantenimiento (0.7401ms)
✔ SU11 SolicitudesTable shows the list columns and keeps the query on detail links (0.4336ms)
✔ SU12 empty list messages distinguish no records from no matches (0.4132ms)
✔ SU16 SolicitudesPanel syncs responsable filter with API and URL (0.7759ms)
✔ SU13 SelectorUnidades requests only active units with search and pagination (0.6474ms)
✔ SU17 asignarResponsableSolicitud patches the assignment endpoint (0.5957ms)
✔ SU18 consultaListado restores responsable default when the value is invalid (0.3073ms)
✔ U5 listarUnidades trims q and omits the parameter when it is blank (31.1887ms)
✔ U6 requestUnidades distinguishes success, validation, http and connection errors (1.275ms)
✔ U6b requestUnidades treats invalid JSON and 2xx without data as protocol (1.5727ms)
ℹ tests 34
ℹ suites 0
ℹ pass 34
ℹ fail 0
ℹ cancelled 0
ℹ skipped 0
ℹ todo 0
ℹ duration_ms 191.9777
```

---

## `composer ci:check`

Ejecutado 2026-12-29; **exit code 0**.

```text
> npm run check

> check
> vp check

pass: All 104 files are correctly formatted (741ms, 12 threads)
pass: Found no warnings or lint errors in 37 files (556ms, 12 threads)
> npm run types:check

> types:check
> vue-tsc --noEmit

> phpstan analyse --memory-limit=512M
{"tool":"phpstan","result":"passed","errors":0}
> @php artisan config:clear --ansi

 INFO  Configuration cache cleared successfully.

> pint --parallel --test
{"tool":"pint","result":"passed"}
> @php artisan test
{"tool":"pest","result":"passed","tests":124,"passed":124,"assertions":820,"duration_ms":11678}
> node --test tests/Unit/*.test.mjs
✔ IU1 Welcome shows the Inicio title, short text and module links (0.7841ms)
✔ IU2 Welcome does not render lists, forms or indicators (0.5582ms)
✔ IU3 AppMenu marks Inicio as the current section on / (1.2946ms)
✔ IU5 AppMenu lists Responsables between Unidades and Solicitudes (0.3123ms)
✔ IU6 Welcome keeps Inicio without a responsables shortcut (0.1926ms)
✔ IU4 AppLayout shows the app name, menu and content slot (0.3907ms)
✔ RU1 listarResponsables sends q, activo, page and per_page with defaults (23.8443ms)
✔ RU2 crearResponsable posts JSON with nombre (1.4524ms)
✔ RU3 cambiarEstadoResponsable patches activo (0.6841ms)
✔ RU4 asignarResponsableSolicitud patches responsable_id (0.6653ms)
✔ RU5 listarResponsables can request only inactive records (0.5205ms)
✔ RU6 etiquetaResponsableSolicitud shows Sin asignar or nombre (0.2574ms)
✔ RU7 ResponsablesPanel registers searches filters and confirms deactivate (1.3076ms)
✔ RU8 ResponsablesTable shows nombre estado and toggle action (0.7232ms)
✔ RU9 SelectorResponsables lists only active responsables with search (0.6833ms)
✔ RU10 SolicitudDetalle assigns with confirmation and hides action when closed (0.8493ms)
✔ RU11 SolicitudesPanel labels inactive responsables and resets page on filter (0.8297ms)
✔ RU12 AppMenu includes Responsables route and section (0.557ms)
✔ RU13 confirmacion.js treats /responsables as internal navigation (0.6662ms)
✔ RU14 ResponsableForm keeps field errors and blocks double submit while saving (0.8176ms)
✔ SU6 listarSolicitudes sends estado, page and per_page with defaults (29.3834ms)
✔ SU7 crearSolicitud posts JSON and omits cantidad for mantenimiento payloads (1.1787ms)
✔ SU8 consultaListado and queryListado keep valid list params and restore defaults (0.414ms)
✔ SU9 etiquetaTipo and etiquetaEstado show the Spanish labels (0.1614ms)
✔ SU10 SolicitudForm shows cantidad only for insumos and omits it for mantenimiento (1.0475ms)
✔ SU11 SolicitudesTable shows the list columns and keeps the query on detail links (0.849ms)
✔ SU12 empty list messages distinguish no records from no matches (0.5435ms)
✔ SU16 SolicitudesPanel syncs responsable filter with API and URL (0.5302ms)
✔ SU13 SelectorUnidades requests only active units with search and pagination (0.8119ms)
✔ SU17 asignarResponsableSolicitud patches the assignment endpoint (0.6961ms)
✔ SU18 consultaListado restores responsable default when the value is invalid (0.2899ms)
✔ U5 listarUnidades trims q and omits the parameter when it is blank (34.2212ms)
✔ U6 requestUnidades distinguishes success, validation, http and connection errors (1.7227ms)
✔ U6b requestUnidades treats invalid JSON and 2xx without data as protocol (0.6574ms)
ℹ tests 34
ℹ suites 0
ℹ pass 34
ℹ fail 0
ℹ cancelled 0
ℹ skipped 0
ℹ todo 0
ℹ duration_ms 191.18
```

(Salida limpia omitiendo avisos `npm warn` / `Composer\Config` de PowerShell.)

---

## `npm run build`

Ejecutado 2026-12-29; **exit code 0**.

```text
> build
> vp build

[plugin @laravel/vite-plugin-wayfinder] Types generated for actions, routes, form variants
[plugin laravel:fonts] Optimized font fallbacks require the optional "fontaine" package. Install it, or set "optimizedFallbacks: false" on your fonts to disable the feature.
transforming...
✓ 608 modules transformed.
rendering chunks...
computing gzip size...
public/build/manifest.json                                       3.84 kB │ gzip:  0.68 kB
public/build/fonts-manifest.json                                 5.74 kB │ gzip:  0.71 kB
public/build/assets/instrument-sans-400-normal-DRC__1Mx.woff2   16.86 kB
public/build/assets/instrument-sans-500-normal-Dk9ku72i.woff2   17.23 kB
public/build/assets/instrument-sans-600-normal-B7fBEWYG.woff2   17.40 kB
public/build/assets/instrument-sans-400-normal-D1W7dsQl.woff    21.24 kB
public/build/assets/instrument-sans-500-normal-Z6ESRlEs.woff    21.65 kB
public/build/assets/instrument-sans-600-normal-B9e8oLYv.woff    21.67 kB
public/build/assets/fonts-C9MNnjVw.css                           2.35 kB │ gzip:  0.38 kB
public/build/assets/AppLayout-Bk_DB6FX.css                       7.55 kB │ gzip:  1.67 kB
public/build/assets/app-C4iWLoGA.css                            39.24 kB │ gzip:  7.66 kB
public/build/assets/responsablesApi-C9iNzomR.js                  0.68 kB │ gzip:  0.38 kB
public/build/assets/unidadesApi-CtuiKIxR.js                      0.71 kB │ gzip:  0.36 kB
public/build/assets/Welcome-BNb0b0n7.js                          0.80 kB │ gzip:  0.44 kB
public/build/assets/httpClient-C7tMzeYr.js                       2.27 kB │ gzip:  1.08 kB
public/build/assets/AppLayout-yVPrsnc0.js                        5.53 kB │ gzip:  2.29 kB
public/build/assets/Responsables-BxbaRgsD.js                     7.28 kB │ gzip:  2.78 kB
public/build/assets/Unidades-Cyb9lRQg.js                         8.49 kB │ gzip:  3.08 kB
public/build/assets/Solicitudes-ZoT0zjFC.js                     22.45 kB │ gzip:  6.26 kB
public/build/assets/app-CjYjyYvC.js                            198.74 kB │ gzip: 67.12 kB

✓ built in 1.29s
```
