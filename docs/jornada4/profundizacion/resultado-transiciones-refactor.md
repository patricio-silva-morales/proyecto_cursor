# Refactor transiciones de estado — proceso y resultado

**Fecha:** 2026-12-29  
**Base documental:** [`arquitectura-transiciones.md`](arquitectura-transiciones.md) (opción **B** — Action invokable).  
**Alcance:** extracción de dominio para `PATCH …/estado`; sin nuevos estados, reapertura, historial, notificaciones ni comandos Artisan de cierre automático.

---

## Proceso ejecutado

| Paso | Acción                                                   | Evidencia                                                                                        |
| ---- | -------------------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| 1    | Releer informe P3 y patrón `AsignarResponsableSolicitud` | Mensaje 422 y `puedeTransicionarA` sin cambio de contrato                                        |
| 2    | Crear `App\Actions\TransicionarEstadoSolicitud`          | Transacción + `lockForUpdate` en la fila solicitud; `ValidationException` en transición inválida |
| 3    | Adelgar `SolicitudController::updateEstado`              | Resolución 404 en controlador; delegación en Action; respuesta `SolicitudResource`               |
| 4    | Prueba directa del invokable                             | Pest **ST1** en `tests/Feature/test-SolicitudApiTest.php`                                        |
| 5    | Regresión                                                | `composer ci:check` (ver sección Resultado)                                                      |
| 6    | Actualizar `docs/arquitectura.md` (capa Dominio)         | Mención de la nueva Action                                                                       |

**Decisiones tomadas**

- **Locks:** se añadió `lockForUpdate` solo sobre `solicitudes`, alineado con la recomendación opcional del informe P3, sin replicar locks de responsable en asignación.
- **422:** de manual en controlador a `ValidationException` (mismo texto en `errors.estado`; S6/T6 siguen usando `assertJsonValidationErrors`).
- **Modelo:** `puedeTransicionarA` permanece como única matriz de transiciones; la Action no duplica reglas.

**Fuera de alcance (sin cambio)**

- Frontend (`SolicitudDetalle.vue`, `solicitudesApi.js`).
- `AsignarResponsableSolicitud` y validaciones de estado en asignación.
- Scheduler / `routes/console.php`.

---

## Resultado resumido

| Criterio                                   | Estado                                                                   |
| ------------------------------------------ | ------------------------------------------------------------------------ |
| Operación reutilizable sin HTTP            | **Sí** — inyectar `TransicionarEstadoSolicitud` en un futuro comando/job |
| Contrato API (`mini-spec-solicitudes`, S6) | **Sin cambio funcional** previsto                                        |
| Pruebas nuevas                             | **ST1** (Action)                                                         |
| Pruebas regresión clave                    | S4, S6, T6, T7, A6, A12 vía suite completa                               |

**Archivos tocados**

| Archivo                                            | Cambio                 |
| -------------------------------------------------- | ---------------------- |
| `app/Actions/TransicionarEstadoSolicitud.php`      | Nuevo                  |
| `app/Http/Controllers/Api/SolicitudController.php` | `updateEstado` delega  |
| `tests/Feature/test-SolicitudApiTest.php`          | ST1                    |
| `docs/arquitectura.md`                             | Dominio                |
| Este informe                                       | Documentación del hito |

**Verificación** (2026-12-29):

| Comando             | Resultado                   |
| ------------------- | --------------------------- |
| `composer ci:check` | **Verde**                   |
| Pest                | **125/125** (incl. **ST1**) |
| Node                | **40/40**                   |
| PHPStan / Pint      | Sin incidencias             |

---

## Próximos pasos opcionales

1. Commit del bloque P3 (código + ST1 + este informe + actualización de `arquitectura-transiciones.md` §implementación).
2. Test Node de `cambiarEstadoSolicitud` (hueco ya documentado en P3).
3. Comando Artisan que use la Action cuando exista requisito de negocio para cierres programados.

---

## Referencias

- [`arquitectura-transiciones.md`](arquitectura-transiciones.md)
- [`../estado-orquestacion.md`](../estado-orquestacion.md)
- [`../../continuidad.md`](../../continuidad.md)
