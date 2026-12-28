# Mini-Spec: navegación de la aplicación

Las reglas comunes del laboratorio están en [`AGENTS.md`](../../AGENTS.md).

## Objetivo

Organizar Inicio, Unidades, Responsables y Solicitudes en una interfaz común.

## Navegación

- Inicio: `/`
- Unidades: `/unidades`
- Responsables: `/responsables`
- Solicitudes (listado): `/solicitudes`
- Detalle de solicitud: `/solicitudes/{id}`
- Permitir acceso directo, recarga y botones Atrás/Adelante.

Orden del menú: Inicio, Unidades, Responsables, Solicitudes.

## Estructura

- Nombre de la aplicación: Gestión de Solicitudes.
- Menú lateral en escritorio.
- Menú desplegable en móvil.
- Mostrar la sección activa con texto y diferenciación visual.
- Cada página tiene un título claro.
- El detalle de solicitud incluye ubicación y regreso al listado de Solicitudes.
- Reutilizar el sistema visual definido en `mini-spec-ui.md`.

Archivos principales:

- `src/layouts/AppLayout.vue` — estructura común
- `src/components/AppMenu.vue` — menú
- `resources/js/pages/Welcome.vue` — Inicio
- `resources/js/pages/Unidades.vue` — unidades
- `resources/js/pages/Responsables.vue` — responsables
- `resources/js/pages/Solicitudes.vue` — listado y detalle de solicitudes
- `src/components/UnidadesPanel.vue`, `ResponsablesPanel.vue`, `SolicitudesPanel.vue`, `SolicitudDetalle.vue`

Extender `src/confirmacion.js` con las rutas internas de responsables y solicitudes.

## Inicio

Mostrar una explicación breve y acceso a:

- Administrar unidades
- Consultar solicitudes

No mostrar en Inicio el módulo Responsables ni indicadores de otros mantenedores (el acceso es por menú).

## Interacción

- Cerrar el menú móvil al seleccionar una opción.
- Permitir uso con teclado y foco visible.
- Si hay cambios sin guardar, confirmar antes de navegar dentro de la aplicación mediante el diálogo propio.
- Cancelar conserva la página y el formulario.

## Aceptación

N1. Los módulos comparten estructura y estilos.  
N2. El menú identifica la sección actual.  
N3. Las rutas funcionan al abrirlas directamente y al recargar.  
N4. El menú funciona en escritorio y móvil.  
N5. Navegar no descarta silenciosamente cambios.  
N6. Cada mantenedor conserva sus funcionalidades.
