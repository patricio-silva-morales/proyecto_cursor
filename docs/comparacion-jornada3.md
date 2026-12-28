# Comparación jornada 3 — incremento Responsables

Registro comparativo entre el flujo **Individual** (worktree `j3-individual`, rama `j3/individual`) y el flujo **Multiagente** (plan A1–A5 en seis worktrees). No sustituye [`continuidad.md`](continuidad.md) ni [`preparacion-j3.md`](preparacion-j3.md).

**Última actualización de este archivo:** 2026-12-28 (condiciones comunes, hallazgos de revisión técnica; tiempos A1–A12 aún sin medir).

---

## Condiciones comunes (ambos flujos)

| Aspecto                                           | Valor registrado                                                                                                                                       | Fuente                                                                                                      |
| ------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------- |
| **Referencia base `j3-base`**                     | Etiqueta git `j3-base` → `d0c3d7ef95fbae8f21297025be12797bbbcea910` — _base y contratos jornada 3_ (2026-12-28 11:21:46 -0300)                         | `git rev-parse j3-base`                                                                                     |
| **Alcance del experimento**                       | Módulo **Responsables** (catálogo, asignación a solicitudes, filtros, menú) sobre laboratorio jornada 3                                                | [`continuidad.md`](continuidad.md), [`contexto-j3/plan-multiagente.md`](../contexto-j3/plan-multiagente.md) |
| **Mini-spec normativa**                           | [`docs/especificaciones/mini-spec-responsables.md`](especificaciones/mini-spec-responsables.md) (enlaces: solicitudes, navegación, UI, confirmaciones) | [`continuidad.md`](continuidad.md)                                                                          |
| **Reglas de asignación**                          | [`reglas-asignacion.md`](reglas-asignacion.md) (espejo de `contexto-j3/`; no sustituye la mini-spec)                                                   | [`continuidad.md`](continuidad.md)                                                                          |
| **Criterios de aceptación (total de referencia)** | **12** criterios **A1–A12** en la mini-spec de responsables                                                                                            | [`mini-spec-responsables.md`](especificaciones/mini-spec-responsables.md) § Aceptación                      |
| **Stack y reglas de proyecto**                    | Monolito Laravel + Inertia + Vue; API JSON `/api/*`; SQLite; sin `migrate:fresh`; pruebas en SQLite aislado; sin `alert`/`confirm`/`prompt` nativos    | [`contexto-j3/AGENTS.md`](../contexto-j3/AGENTS.md)                                                         |
| **Persistencia de laboratorio**                   | `database/jornada3.sqlite` por worktree (archivo local, no compartido entre carpetas)                                                                  | [`continuidad.md`](continuidad.md), [`preparacion-j3.md`](preparacion-j3.md)                                |
| **Verificación automatizada**                     | `composer ci:check`; `composer test`; `node --test tests/Unit/*.test.mjs`                                                                              | [`continuidad.md`](continuidad.md)                                                                          |
| **Arranque local**                                | `php artisan serve --host=127.0.0.1 --port=8000`; `npm run dev`                                                                                        | [`continuidad.md`](continuidad.md)                                                                          |

### Modelo empleado (agente / IA)

| Flujo           | Modelo documentado                                                                                                                                  |
| --------------- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Multiagente** | Agentes **A1–A5** deben crearse y ejecutarse con **Composer 2.5** en Cursor (sin sustituir por otros slugs salvo acuerdo explícito fuera del plan). | [`contexto-j3/plan-multiagente.md`](../contexto-j3/plan-multiagente.md) § Herramienta para crear especialistas |
| **Individual**  | _No consta en la documentación del repositorio._ Registrar aquí cuando quede definido para el experimento.                                          | —                                                                                                              |

### Herramientas disponibles (entorno comprobado)

Registro en [`preparacion-j3.md`](preparacion-j3.md) (diciembre 2026):

| Herramienta | Versión  |
| ----------- | -------- |
| PHP         | 8.3.33   |
| Composer    | 2.5.8    |
| Node        | v24.15.0 |
| npm         | 11.12.1  |

Gestor JS: **npm** (`npm ci` con `package-lock.json` existente). IDE/laboratorio: **Cursor** (multiagente según plan).

Comandos de proyecto relevantes: `composer install`, `php artisan migrate` (solo pendientes; sin `fresh`/`refresh`), `npm ci`, `npm run build`, `composer test` / `composer ci:check`.

### Datos de prueba

| Elemento                      | Descripción registrada                                                                                                                                                                 |
| ----------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **BD local**                  | `database/jornada3.sqlite` por worktree; creada/actualizada con `php artisan migrate`.                                                                                                 |
| **Seed de laboratorio**       | [`continuidad.md`](continuidad.md) indica `php artisan db:seed` con **`LaboratorioSeeder`** (unidades y solicitudes ficticias), **manual**, no en el arranque automático de worktrees. |
| **Preparación multiagente**   | Sin seeders automáticos al preparar worktrees ([`preparacion-j3.md`](preparacion-j3.md)).                                                                                              |
| **Pruebas automatizadas**     | PHPUnit/Pest con SQLite **`:memory:`** forzado en `phpunit.xml` (`DB_CONNECTION` / `DB_DATABASE` con `force="true"`).                                                                  |
| **Conteo Pest (28 dic 2026)** | **Individual:** **105/105** (`j3/individual`). **Integración:** **124/124** (`j3/integracion`) — ver [`continuidad.md`](continuidad.md).                                               |
| **Node (28 dic 2026)**        | **Integración:** **33/33** en `tests/Unit/*.test.mjs`. Individual: ejecutar el mismo comando en su worktree para el número vigente.                                                    |
| **Evaluación Responsables**   | Casos en `tests/evaluacion-responsables/` (referencia / promoción según plan A5); no inventar cobertura hasta registrar promoción.                                                     |

**Nota:** En el árbol actual, `DatabaseSeeder` no invoca `LaboratorioSeeder`; el seeder de laboratorio puede no estar presente aún. Ajustar esta fila cuando exista en el repo o tras confirmar seed manual en ejecución.

### Contexto git adicional (no es `j3-base`)

Para trazabilidad de la preparación documentada en [`preparacion-j3.md`](preparacion-j3.md):

| Referencia                                                        | Commit                                                                                                 |
| ----------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------ |
| Sincronización responsables en `main` / fast-forward ramas `j3/*` | `f6972e0db71b26ca13cd43a4fb8c7ce165e94887`                                                             |
| HEAD del worktree `j3-individual` al crear este documento         | `66e049037c7f12245d48715d57a4f363d6a0502c` — _Documentar commit f6972e0 en ramas j3 via fast-forward._ |

Partir de **`j3-base`** (`d0c3d7e…`) como línea base común del experimento; los commits posteriores reflejan estado del repo al preparar o documentar, no redefinen la base.

### Mapa Multiagente (referencia)

| Worktree         | Rama             | Rol en plan     |
| ---------------- | ---------------- | --------------- |
| `j3-individual`  | `j3/individual`  | Integrador (A1) |
| `j3-integracion` | `j3/integracion` | Integración     |
| `j3-datos`       | `j3/datos`       | Datos (A2)      |
| `j3-api`         | `j3/api`         | API (A3)        |
| `j3-frontend`    | `j3/frontend`    | Frontend (A4)   |
| `j3-calidad`     | `j3/calidad`     | Calidad (A5)    |

Detalle de agentes, propiedad de archivos e hitos: [`contexto-j3/plan-multiagente.md`](../contexto-j3/plan-multiagente.md).

---

## Hallazgos de revisión técnica (Responsables)

Revisión en solo lectura entre worktrees `j3-individual` y `j3-integracion` (dic. 2026), contra `contexto-j3/especificaciones/mini-spec-responsables.md` y extensiones de solicitudes.

| Tema                                                                       | `j3/integracion`                                 | `j3/individual`                                                                          |
| -------------------------------------------------------------------------- | ------------------------------------------------ | ---------------------------------------------------------------------------------------- |
| Listado `/api/solicitudes` con `estado`/`page`/`per_page` inválidos        | **422** (`IndexSolicitudRequest`)                | **404** vía `failedValidation`                                                           |
| PATCH `/api/solicitudes/{id}/responsable` con `responsable_id` inexistente | **404** en controlador                           | **422** (validación `exists` en Form Request)                                            |
| `AsignarResponsableSolicitud`                                              | Transacción y locks documentados en arquitectura | Sin transacción en la Action revisada                                                    |
| UI detalle asignación                                                      | Flujo con responsable elegido explícito          | Implementación equivalente en superficie                                                 |
| Documentación operativa (`docs/`)                                          | Alineada al incremento (dic. 2026)               | Alineada; brecha **código vs contrato** registrada en [`continuidad.md`](continuidad.md) |
| Pest automatizado                                                          | **124/124**                                      | **105/105** (verde en copia medida)                                                      |

**Recomendación provisional:** usar `j3/integracion` como referencia de **contrato HTTP** y capa de aplicación hasta cerrar la brecha en `j3/individual` (o documentar excepción explícita).

---

## Métricas comparativas

Completar **solo** con mediciones o registros observados durante el experimento. Usar `—` mientras no haya dato.

| Métrica                         | Individual                                                      | Multiagente                  |
| ------------------------------- | --------------------------------------------------------------- | ---------------------------- |
| **Hora de inicio**              | —                                                               | —                            |
| **Fin de implementación**       | —                                                               | —                            |
| **Tiempo de coordinación**      | —                                                               | —                            |
| **Tiempo de integración**       | —                                                               | —                            |
| **Tiempo de corrección**        | —                                                               | —                            |
| **Criterios aprobados y total** | — / 12 (A1–A12)                                                 | — / 12 (A1–A12)              |
| **Defectos encontrados**        | 2 desalineaciones HTTP vs mini-spec (ver § Hallazgos)           | 0 en rama integración medida |
| **Regresiones**                 | —                                                               | —                            |
| **Intervenciones humanas**      | —                                                               | —                            |
| **Consumo observados**          | —                                                               | —                            |
| **Pendientes**                  | Ver § Pendientes comunes y anotar aquí lo específico del flujo. | Idem.                        |

### Pendientes comunes (laboratorio, no asignados aún a una columna)

Tomados de [`continuidad.md`](continuidad.md) al redactar este archivo:

- Confirmar **IUS6** (foco/teclado en menú y accesos de Inicio).
- Recorrido manual **A1–A12** (`pruebas/test-responsables.md`).
- Cerrar brecha HTTP en `j3/individual` o actualizar tests si se mantiene comportamiento legacy.

---

## Convenciones para registrar datos

1. **Tiempos:** duración o marcas de reloj con zona horaria; indicar si incluyen esperas humanas o solo tiempo agente.
2. **Criterios:** numerator = criterios A1–A12 verificados y aceptados; denominador **12** salvo que la mini-spec cambie.
3. **Consumo:** tokens, coste, CPU u otra métrica solo si fue capturada en la herramienta; no estimar.
4. **Defectos / regresiones:** enlace a issue, test fallido o commit de corrección cuando exista.

---

## Referencias

- [`continuidad.md`](continuidad.md) — estado del laboratorio y arranque.
- [`contexto-j3/AGENTS.md`](../contexto-j3/AGENTS.md) — reglas de arquitectura y laboratorio.
- [`preparacion-j3.md`](preparacion-j3.md) — worktrees, herramientas y preparación.
- [`contexto-j3/plan-multiagente.md`](../contexto-j3/plan-multiagente.md) — roles A1–A5 e integración.
