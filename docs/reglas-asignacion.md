# Reglas de asignación (responsables ↔ solicitudes)

Documento de referencia para implementación, pruebas y revisión. El contrato normativo sigue en [`especificaciones/mini-spec-responsables.md`](especificaciones/mini-spec-responsables.md) y [`especificaciones/mini-spec-solicitudes.md`](especificaciones/mini-spec-solicitudes.md). Este archivo no los sustituye ni los modifica.

## Reglas vigentes (laboratorio)

1. **Solicitudes abiertas y responsables activos**  
   Solo las solicitudes en estado **pendiente** o **en_proceso** pueden recibir una **nueva** asignación o una **reasignación**. El `responsable_id` debe apuntar a un responsable **existente y activo** en el momento de guardar la asignación vía API.

2. **Desactivar conserva asociaciones**  
   Desactivar un responsable (`activo: false`) **no** borra ni anula `responsable_id` en las solicitudes ya vinculadas. Esas asignaciones siguen siendo consultables en listado y detalle (incluido el indicador de responsable inactivo cuando corresponda en la interfaz).

3. **Asignar no cambia el estado de la solicitud**  
   `PATCH /api/solicitudes/{id}/responsable` actualiza únicamente la relación con el responsable. El **estado** (`pendiente`, `en_proceso`, `cerrada`) y el resto de campos de la solicitud permanecen iguales salvo `updated_at` y el vínculo de responsable.

4. **Solicitudes cerradas**  
   Una solicitud **cerrada** no admite cambios de asignación mientras rijan estas reglas: la operación debe **rechazarse** (422) sin alterar datos persistidos.

5. **Sin desasignación**  
   No existe operación aprobada que deje la solicitud con `responsable_id` en `null` después de haber sido asignada; solo reasignación a otro responsable activo en solicitudes abiertas.

6. **Idempotencia**  
   Repetir la asignación al mismo responsable activo en una solicitud abierta no produce efectos de negocio adicionales.

## Relación con otros módulos

- La **creación** de solicitudes ignora `responsable_id` en el POST; la asignación es un paso posterior en detalle (interfaz) vía el endpoint de asignación.
- Las reglas de **transición de estado** (por ejemplo cerrar) siguen siendo exclusivas de `PATCH …/estado` y no se disparan al asignar.

## Propuesta pendiente (no aprobada)

> Un borrador propone **permitir reasignar solicitudes cerradas** (cambiar `responsable_id` aunque `estado` sea `cerrada`).  
> **La propuesta no está aprobada.** Hasta decisión explícita del equipo y actualización de las mini-specs, el laboratorio mantiene el rechazo de asignación en solicitudes cerradas descrito en la regla 4.

No implementar ni documentar en pruebas de aceptación comportamiento derivado de esta propuesta salvo instrucción posterior.
