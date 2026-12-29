# Aceptación UI — Responsables (Bloque 4, jornada 4)

## Metadatos

| Campo       | Valor                                      |
| ----------- | ------------------------------------------ |
| Fecha       | 2026-12-29                                 |
| Rama        | `j4/calidad-modernizacion`                 |
| Commit HEAD | `6fc8203bb629176bf5091ee3608ed429c3aef73b` |

## Entorno

| Componente           | Estado                                                                                                                  |
| -------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| Laravel              | `http://127.0.0.1:8000` (ya en ejecución, no se duplicó)                                                                |
| Vite (`npm run dev`) | `http://localhost:5173` (ya en ejecución)                                                                               |
| Base local           | `database/jornada3.sqlite` (solo datos ficticios nuevos en recorrido)                                                   |
| Navegador MCP        | **Sí** — `cursor-ide-browser` (navigate, snapshot, click, fill, select_option, press_key, CDP Emulation 375px)          |
| Automatizado         | `php artisan test --filter=Responsable` → 36 passed; `node --test tests/Unit/test-responsablesApi.test.mjs` → 14 passed |

## Escenarios obligatorios (resumen)

| #   | Escenario                                 | Estado   | Notas                                                                                 |
| --- | ----------------------------------------- | -------- | ------------------------------------------------------------------------------------- |
| 1   | Alta y validación (A1, A2)                | Aprobado | UI completa                                                                           |
| 2   | Asignación y reasignación (A4, A7)        | Aprobado | Solicitud SOL-000007                                                                  |
| 3   | Cancelación conservando datos (A8)        | Aprobado | Diálogo asignación y formulario alta                                                  |
| 4   | Desactivación y asociaciones (A3 parcial) | Aprobado | Cancelar/confirmar desactivar; detalle con inactivo; **reactivar** no ejecutado en UI |
| 5   | Filtros y paginación (A9, RL4)            | Parcial  | Filtros combinados OK; **página 2 con >10 casos** no alcanzable con datos actuales    |
| 6   | Retorno detalle con query                 | Aprobado | `estado`, `responsable`, `page`, `per_page`                                           |
| 7   | Doble envío                               | Aprobado | Botones `Guardando...` / deshabilitados                                               |
| 8   | Teclado y foco                            | Parcial  | Tab y Escape en confirmación; **Shift+Tab** no registrado explícitamente              |
| 9   | Viewport 375px                            | Aprobado | `scrollWidth === clientWidth` en ambas rutas                                          |
| 10  | Cambio previo al guardar (A12)            | Aprobado | Rechazo UI + API; ver limitación de pestañas                                          |

## Casos A1–A12 y complementos

| Caso                                       | Estado    | Evidencia                                                                                                                                                                                                                                                                      | Notas                                                                                                       |
| ------------------------------------------ | --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------- |
| **A1** Registro y consulta activo          | Aprobado  | Pasos: Responsables → Nuevo → `  J4-ACEP-Ana Pérez  ` → Guardar; toast «Responsable creado.»; filtro Activos muestra nombre recortado. Screenshot: `page-2026-12-29T13-58-16-905Z.png`. API: `GET /api/responsables?q=J4-ACEP` → id 3, `activo: true`.                         |                                                                                                             |
| **A2** Nombre inválido                     | Aprobado  | Vacío → alert «El nombre es obligatorio.»; 101 caracteres → «El nombre no puede superar 100 caracteres.»; campo `invalid`, sin alta.                                                                                                                                           |                                                                                                             |
| **A3** Activar/desactivar con asociaciones | Parcial   | Desactivar J4-ACEP-Ana: diálogo propio; cancelar → sigue Activo; confirmar → «Responsable desactivado.» + botón Activar. Detalle SOL-000007: «J4-ACEP-Ana Pérez (inactivo)». **Paso reactivar en UI:** pendiente.                                                              | Asignación previa a Ana vía API para no consumir tiempo de UI (solicitud ya creada en A4).                  |
| **A4** Asignación coherente                | Aprobado  | Detalle SOL-000007 → Asignar → J4-ACEP-Ana → confirmar → «Responsable asignado.»; listado/coherencia validada en flujo posterior (filtro por responsable 3).                                                                                                                   |                                                                                                             |
| **A5** Inactivo rechazado                  | Aprobado  | Selector en SOL-000008 no lista J4-ACEP-Ana (inactiva); opciones solo activos (Ana seeder, Beto, Juan). Tras desactivar Beto, confirmar asignación → alert «El responsable debe estar activo.»                                                                                 | PATCH cerrado/inactivo cubierto en Pest.                                                                    |
| **A6** Solicitud cerrada                   | Aprobado  | SOL-000008 cerrada en UI: sin Asignar/Cerrar; mensaje consulta solo lectura. `PATCH /api/solicitudes/8/responsable` → HTTP 422.                                                                                                                                                |                                                                                                             |
| **A7** Reasignar sin cambiar estado        | Aprobado  | SOL-000007 en proceso: Ana → Beto; API antes/después: mismo folio, título, estado `en_proceso`; toast «Responsable reasignado.»                                                                                                                                                |                                                                                                             |
| **A8** Cancelar confirmación               | Aprobado  | Asignación: elegir responsable → Cancelar en diálogo → `responsable` sigue `null` (API). Formulario alta: Cancelar con cambios → «Descartar cambios» → Cancelar conserva formulario.                                                                                           |                                                                                                             |
| **A9** Filtros combinados                  | Parcial   | UI: `estado=en_proceso` + responsable 3 → muestra SOL-000007. API: `meta.total=1`. **No hay >10 filas** para probar página 2 (`pendiente` total=3 en API). Reset a página 1 al cambiar filtro: comportamiento RU11 en Node; no revalidado con URL `page=2` por falta de datos. |                                                                                                             |
| **A10** Filtro por inactivo                | Aprobado  | Responsable 3 (inactivo) en combo con etiqueta «(inactivo)»; listado incluye solicitud asignada.                                                                                                                                                                               |                                                                                                             |
| **A11** Sin regresión                      | Pendiente | Solo smoke de menú (Inicio, Unidades, Responsables, Solicitudes) durante navegación. **No** se recorrió alta/edición completa en Unidades ni transiciones extensas en Solicitudes.                                                                                             |                                                                                                             |
| **A12** Cambio previo al guardar           | Aprobado  | Detalle SOL-000008: elegir J4-ACEP-Beto, diálogo abierto; en **contexto paralelo** `PATCH /api/responsables/4/estado` `{activo:false}`; Confirmar → «El responsable debe estar activo.»; `responsable` permanece `null`.                                                       | Segunda pestaña del navegador no abierta; cambio externo vía API (equivalente funcional, ver limitaciones). |
| **RL4** Paginación responsables            | Aprobado  | UI: combos `por página` 10/25/50; API `activo=inactivos&q=J4-ACEP&per_page=25` → `total=2`.                                                                                                                                                                                    |                                                                                                             |
| **Query al volver**                        | Aprobado  | Listado `?estado=en_proceso&responsable=3&per_page=25` → detalle con mismos query params → Volver → URL restaurada.                                                                                                                                                            |                                                                                                             |
| **Doble envío**                            | Aprobado  | Guardar responsable/solicitud: control `Guardando...` y controles disabled hasta respuesta.                                                                                                                                                                                    |                                                                                                             |
| **375px**                                  | Aprobado  | CDP `Emulation.setDeviceMetricsOverride` 375×812; `/responsables` y `/solicitudes`: `scrollWidth=375`, `clientWidth=375`. Capturas en sesión MCP al navegar.                                                                                                                   |                                                                                                             |
| **Teclado**                                | Parcial   | Desactivar responsable: Tab enfoca Confirmar; Escape cierra diálogo; foco vuelve a Desactivar tras cancelar.                                                                                                                                                                   | Shift+Tab no documentado en esta sesión.                                                                    |

## Registro de datos creados (`J4-ACEP-*`)

| Tipo        | ID  | Identificador / nombre                    | Estado final (recorrido)              |
| ----------- | --- | ----------------------------------------- | ------------------------------------- |
| Responsable | 3   | J4-ACEP-Ana Pérez                         | Inactivo                              |
| Responsable | 4   | J4-ACEP-Beto                              | Inactivo (creado vía API para A7)     |
| Solicitud   | 7   | SOL-000007 — J4-ACEP-Solicitud asignación | En proceso; asignada a Ana (inactiva) |
| Solicitud   | 8   | SOL-000008 — J4-ACEP-A12                  | Cerrada; sin responsable              |

## Limitaciones del bloque

- **A11**: recorrido de regresión Unidades/Solicitudes/Inicio no exhaustivo (solo navegación y menú).
- **A9**: sin volumen de datos (>10 por filtro) en SQLite local para validar página 2 y `meta.total` vs UI en paginación.
- **A3**: reactivación de Ana no ejecutada en pantalla tras desactivar.
- **A12**: no se usó segunda pestaña del navegador; el cambio concurrente se aplicó con `PATCH` API (misma base SQLite), suficiente para validar rechazo 422 en UI pero **no** prueba de concurrencia real multiusuario.
- **Teclado**: Shift+Tab sin evidencia capturada.
- **Setup puntual**: reasignación de Ana en SOL-000007 vía API solo para preparar A3 sin tocar registros del seeder; altas principales en UI.
- **Evidencia visual**: capturas alojadas en el almacén de screenshots del MCP (`browser-screenshots`); no se versionan en el repo.

## Referencia automatizada

```text
php artisan test --filter=Responsable
# 36 passed (249 assertions)

node --test tests/Unit/test-responsablesApi.test.mjs
# 14 passed
```
