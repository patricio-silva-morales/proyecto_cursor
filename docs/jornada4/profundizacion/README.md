# Profundización — informes post-jornada 4

Carpeta para **nuevos** informes de actividades encargadas después del cierre de jornada 4. No duplica ni re-ejecuta los bloques 2–12 ya cerrados en [`../estado-orquestacion.md`](../estado-orquestacion.md) ni repite corrección `protocol`, CI ni extracción `httpClient`.

## Informes (índice)

| Fecha      | Tema                      | Documentos                                                                                                                                 | Estado código                                       |
| ---------- | ------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------- |
| 2026-12-29 | Calidad de pruebas        | [`calidad-pruebas.md`](calidad-pruebas.md)                                                                                                 | A6 en Pest; **sin commit**                          |
| 2026-12-29 | Robustez red              | [`mini-spec-robustez-red.md`](mini-spec-robustez-red.md), [`robustez-red.md`](robustez-red.md)                                             | UnidadesPanel + `cargaListado`; **sin commit**      |
| 2026-12-29 | Transiciones estado       | [`arquitectura-transiciones.md`](arquitectura-transiciones.md), [`resultado-transiciones-refactor.md`](resultado-transiciones-refactor.md) | `TransicionarEstadoSolicitud` + ST1; **sin commit** |
| 2026-12-29 | Coherencia contratos (P4) | [`coherencia-contratos.md`](coherencia-contratos.md)                                                                                       | Análisis + D3 en cliente (`SU19`); **sin commit**   |
| 2026-12-29 | Alcance verificación (P5) | [`alcance-verificacion.md`](alcance-verificacion.md)                                                                                       | Auditoría CI local vs remoto; sin cambio workflow   |

Retoma general del repo: [`../../continuidad.md`](../../continuidad.md).

## Modo de trabajo

| Rol           | Función                                                                       |
| ------------- | ----------------------------------------------------------------------------- |
| Orquestador   | Una actividad a la vez; serializa escritores; commits solo cuando corresponda |
| Implementador | Pruebas y cambios de código                                                   |
| Auditor       | Revisión independiente (no confiar solo en resumen del implementador)         |
| Documentador  | Decisiones, resultados e informes en esta carpeta                             |

- Un solo escritor activo.
- Modelo de clase: **Composer 2.5** en subagentes (`j4-*`).
- Sin aprobar sin evidencia (salida de comandos, diff, auditoría).
- Datos **ficticios**; no alterar la base `database/jornada3.sqlite` de forma destructiva.

## Restricciones (AGENTS.md)

- Sin paquetes nuevos, sin secretos, sin `migrate:fresh` / reset.
- Sin push, merge a `main` ni modificación masiva de datos existentes salvo encargo explícito.

## Convención de nombres

`informe-<tema>-<YYYYMMDD>.md` o el nombre que indique el orquestador en cada actividad.

## Punto de partida

Rama: `j4/calidad-modernizacion` @ `f252206` (+ working tree profundización). Verificación: `composer ci:check` (**125** Pest + **40** Node).
