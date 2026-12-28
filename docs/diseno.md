# Diseño

La aplicación tiene cuatro módulos de menú (Inicio, Unidades, Responsables y Solicitudes) con layout y sistema visual comunes. El criterio está en `especificaciones/mini-spec-ui.md`, `mini-spec-navegacion.md` y `mini-spec-confirmaciones.md`. Las reglas globales del laboratorio están en [`AGENTS.md`](../contexto-j3/AGENTS.md). Este documento describe la implementación actual.

## Superficie

Navegación con Inertia, sin Vue Router. Todas las pantallas usan `AppLayout.vue`: barra con el nombre de la aplicación, menú lateral en escritorio y menú desplegable en móvil (por debajo de 768 px).

| Ruta                | Contenido                                                      |
| ------------------- | -------------------------------------------------------------- |
| `/`                 | Inicio: título, texto breve y accesos a unidades y solicitudes |
| `/unidades`         | Mantenedor de unidades administrativas                         |
| `/responsables`     | Catálogo de responsables (alta, filtros, activar/desactivar)   |
| `/solicitudes`      | Listado y alta de solicitudes                                  |
| `/solicitudes/{id}` | Detalle, asignación de responsable y transiciones de estado    |

```text
[Gestión de Solicitudes]                    [Menú]   ← móvil

Inicio | Unidades | Responsables | Solicitudes   ← menú

Área de contenido del módulo activo
```

Los estilos del starter y su modo oscuro no se aplican al laboratorio.

## Sistema visual

Los tokens viven en `.unidades-app` dentro de `src/styles/unidades.css` y se comparten entre módulos.

| Token                         | Valor                   | Uso                                            |
| ----------------------------- | ----------------------- | ---------------------------------------------- |
| `--color-fondo`               | `#f8fafc`               | Fondo de página                                |
| `--color-superficie`          | `#ffffff`               | Filas, formulario y bloques                    |
| `--color-primario`            | `#1d4ed8`               | Acciones principales y sección actual del menú |
| `--color-texto`               | `#0f172a`               | Texto principal                                |
| `--color-texto-secundario`    | `#475569`               | Ayudas y avisos                                |
| `--color-error`               | `#991b1b`               | Errores                                        |
| `--color-exito`               | `#166534`               | Confirmaciones                                 |
| `--fuente`                    | `system-ui, sans-serif` | Toda la aplicación                             |
| `--texto-base`                | `16px`                  | Cuerpo                                         |
| `--espacio-1` a `--espacio-4` | 8, 16, 24 y 32 px       | Separación                                     |
| `--radio`                     | `8px`                   | Controles y filas                              |
| `--control-alto`              | `44px`                  | Alto mínimo de controles                       |

Los botones tienen hover. El primario oscurece el azul; el resto aclara fondo y borde.

## Componentes compartidos

| Componente          | Rol                                                                    |
| ------------------- | ---------------------------------------------------------------------- |
| `AppLayout.vue`     | Estructura, menú móvil y montaje de confirmaciones                     |
| `AppMenu.vue`       | Enlaces a los cuatro módulos y marca **Actual**                        |
| `ConfirmDialog.vue` | Diálogo propio para desactivar, descartar cambios y cerrar solicitudes |
| `Paginacion.vue`    | Paginación reutilizable en listados                                    |

La navegación con formularios sucios intercepta enlaces y visitas Inertia y pide confirmación antes de salir (`src/confirmacion.js`).

## Módulo unidades

| Componente          | Qué muestra                                                            |
| ------------------- | ---------------------------------------------------------------------- |
| `UnidadesPanel.vue` | Encabezado, búsqueda, filtro de estado, paginación, estados y mensajes |
| `UnidadForm.vue`    | Alta o edición                                                         |
| `UnidadesTable.vue` | Código, nombre, estado y acciones                                      |

Al cargar `/unidades` se ven título, **Nueva unidad**, búsqueda, filtro, paginación y listado. El formulario permanece oculto hasta crear o editar.

La búsqueda y el filtro de estado (`Todas`, `Activas`, `Inactivas`) se envían a la API junto con `page` y `per_page`. Tras crear, editar o cambiar estado, se vuelve a consultar el listado conservando esos parámetros.

En alta el botón principal dice **Guardar unidad**; en edición, **Guardar cambios**. **Cancelar** cierra el formulario; si hay cambios sin guardar, pide confirmación. Desactivar pide confirmación; activar no.

## Módulo responsables

| Componente                 | Rol                                                            |
| -------------------------- | -------------------------------------------------------------- |
| `ResponsablesPanel.vue`    | Encabezado, alta, búsqueda, filtro de actividad y paginación   |
| `ResponsableForm.vue`      | Alta de responsable (solo nombre)                              |
| `ResponsablesTable.vue`    | Nombre, estado y Activar/Desactivar                            |
| `SelectorResponsables.vue` | Solo responsables activos; búsqueda y paginación en asignación |

Desactivar pide confirmación propia; activar no. No hay edición de nombre ni baja de registros.

## Módulo solicitudes

| Componente             | Rol                                                                |
| ---------------------- | ------------------------------------------------------------------ |
| `SolicitudesPanel.vue` | Listado, filtros, paginación y alta                                |
| `SolicitudesTable.vue` | Columnas de listado y enlace al detalle con query conservada       |
| `SolicitudForm.vue`    | Alta; cantidad solo visible para insumos                           |
| `SolicitudDetalle.vue` | Detalle, unidad, responsable asignado, selector y cambio de estado |
| `SelectorUnidades.vue` | Unidades activas con búsqueda y paginación en el formulario        |

El listado muestra columna **Responsable** y filtro por responsable. En detalle, asignar o reasignar solo en `pendiente` o `en_proceso` con confirmación; la persona asignada inactiva sigue visible en lectura.

Cerrar una solicitud usa el diálogo propio. Al volver del detalle al listado se conservan `estado`, `responsable`, `page` y `per_page` en la URL.

## Estados de pantalla (mantenedores)

| Estado             | Qué ve la persona                                     |
| ------------------ | ----------------------------------------------------- |
| Carga              | Mensaje de carga y controles deshabilitados           |
| Lista vacía        | Aviso sin registros en el módulo                      |
| Cero coincidencias | Aviso cuando filtros o búsqueda no devuelven filas    |
| Error de listado   | Mensaje y **Reintentar**                              |
| Guardado           | “Guardando...” y sin reenvío                          |
| 422                | Cada error junto a su campo; se conservan los valores |
| Éxito              | Mensaje tras respuesta correcta de la API             |

## Escritorio y móvil

En escritorio el menú lateral ocupa 240 px. En móvil el menú se oculta hasta pulsar **Menú**; al elegir una sección se cierra.

Las filas de unidades usan cuatro columnas en escritorio; las de solicitudes, seis. Por debajo de 768 px las filas pasan a una columna con etiquetas visibles, sin scroll horizontal de página en los formularios y listados previstos por la mini-spec de UI.

## Accesibilidad prevista

Controles de al menos 44 px de alto. El estado no depende solo del color. Avisos de carga y éxito con `role="status"`; errores con `role="alert"`. La spec pide teclado y foco visible; la verificación automatizada del foco en Inicio quedó parcial (ver `pruebas/test-inicio.md`, IUS6).
