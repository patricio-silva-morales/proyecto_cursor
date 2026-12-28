# Mini-Spec: solicitudes

Las reglas comunes del laboratorio están en [`AGENTS.md`](../../AGENTS.md). Asignación y catálogo de responsables: [`mini-spec-responsables.md`](mini-spec-responsables.md).

## Objetivo

Registrar y seguir solicitudes vinculadas a unidades.

## Datos

Solicitud pertenece a Unidad mediante `unidad_id`.

- `id`: identificador único numérico autogenerado
- `tipo`: obligatorio. `mantenimiento` o `insumos`.
- `titulo`: obligatorio, trim, máximo de 50 caracteres.
- `descripcion`: obligatorio, trim, máximo de 255 caracteres.
- `cantidad`: obligatorio numérico. Si es `insumos`, entero mayor a 0; si es `mantenimiento`, ausente o `null`.
- `estado`: obligatorio. `pendiente`, `en_proceso` o `cerrada`
- `folio`: obligatorio, único. `SOL-` seguido del id con un mínimo de seis dígitos
- `responsable_id`: nullable; la asignación se define en la mini-spec de responsables.

## Reglas

- Crear solo para unidades existentes y activas
- Laravel establece estado `pendiente` al crear
- En creación, **ignorar** `id`, `estado`, `folio` y **`responsable_id`** si el cliente los envía (la asignación solo vía `PATCH …/responsable`)
- Permitir `pendiente` → `en_proceso` → `cerrada`
- Rechazar saltos, retrocesos y cambios al mismo estado
- Una solicitud cerrada queda en lectura
- Desactivar la unidad conserva sus solicitudes y permite continuar las ya registradas
- No editar datos generales ni eliminar en este incremento

## API

```
GET  /api/solicitudes?estado=todas&responsable=todos&page=1&per_page=10
POST /api/solicitudes
GET  /api/solicitudes/{id}
PATCH /api/solicitudes/{id}/estado
PATCH /api/solicitudes/{id}/responsable   (ver mini-spec-responsables)
```

**Listado:** 200 con `data` y `meta`, como unidades. Orden: `id` descendente.

- `estado`: `todas` o un estado definido
- `responsable`: `todos`, `sin_asignar` o id de responsable existente (detalle en mini-spec-responsables)
- `page` ≥ 1; `per_page`: 10, 25 o 50
- Aplicar `estado` y `responsable` antes de paginar
- **Parámetros de listado inválidos:** 422 con `message` y `errors` (mismo criterio que unidades y responsables)

**Creación:** 201 con `data`. Ignorar `id`, `estado`, `folio` y `responsable_id` en el cuerpo.

**Detalle y transición de estado:** 200 con `data`.

**Validación de cuerpo y reglas de negocio:** 422 con `message` y `errors`.

**Identificador inexistente en la URL** (`GET`/`PATCH` por id): 404.

Cada solicitud en `data` incluye sus campos, `folio`, `unidad` (`id`, `codigo`, `nombre`) y `responsable` (`{ id, nombre, activo }` o `null`).

## Interfaz

Integrarse al menú y layout existentes.

- Listado paginado (componente compartido), registro y detalle
- Selector de unidades activas con búsqueda y paginación
- Cantidad visible solo para `insumos`
- Confirmar cierre
- Conservar valores y mostrar errores por campo
- Al volver del detalle, conservar filtros y paginación del listado (`estado`, `responsable`, `page`, `per_page` cuando aplique responsables)

Comportamiento de columna, filtro y asignación de responsable: `mini-spec-responsables.md` e `mini-spec-ui.md`.

## Aceptación

S1: Crear, recargar y recuperar la solicitud  
S2: Rechazar unidad inexistente o inactiva  
S3: Validar cantidad según tipo  
S4: Generar folio y estado desde Laravel  
S5: Mostrar detalle, unidad asociada y responsable (`null` o nombre)  
S6: Aceptar solo las transiciones permitidas  
S7: Conservar solicitudes al desactivar la unidad  
S8: Acceder desde el menú y mediante URL directa  
S9: Mantener las funcionalidades de unidades  

Criterios de responsables (A1–A12): `mini-spec-responsables.md`.

## Fuera de alcance

Adjuntos, inventario, compras y notificaciones.