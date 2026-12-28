<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import SelectorResponsables from './SelectorResponsables.vue';
import {
    asignarResponsableSolicitud,
    cambiarEstadoSolicitud,
    obtenerSolicitud,
} from '../services/solicitudesApi.js';
import { pedirConfirmacion } from '../confirmacion.js';
import { etiquetaResponsableSolicitud } from '../responsables.js';
import { etiquetaEstado, etiquetaTipo } from '../solicitudes.js';

const props = defineProps({
    solicitudId: {
        type: String,
        required: true,
    },
    consulta: {
        type: String,
        required: true,
    },
});

const solicitud = ref(null);
const cargando = ref(false);
const guardando = ref(false);
const error = ref('');
const mensajeExito = ref('');
const selectorResponsableVisible = ref(false);
const responsableElegido = ref(null);

function mensajeResultado(resultado) {
    const campo = resultado.errors?.responsable_id;

    if (Array.isArray(campo) && campo[0]) {
        return campo[0];
    }

    return resultado.message;
}

const admiteAsignacion = computed(
    () =>
        solicitud.value &&
        ['pendiente', 'en_proceso'].includes(solicitud.value.estado),
);

async function cargar() {
    cargando.value = true;
    error.value = '';

    const resultado = await obtenerSolicitud(props.solicitudId);
    cargando.value = false;

    if (!resultado.ok) {
        solicitud.value = null;
        error.value = resultado.message;
        return;
    }

    solicitud.value = resultado.data;
}

async function avanzar(estado) {
    if (estado === 'cerrada') {
        const aceptada = await pedirConfirmacion({
            titulo: 'Cerrar solicitud',
            accion: 'Cerrar',
            registro: `${solicitud.value.folio} — ${solicitud.value.titulo}`,
            mensaje: 'La solicitud quedará cerrada y solo se podrá consultar.',
        });

        if (!aceptada) {
            return;
        }
    }

    guardando.value = true;
    mensajeExito.value = '';
    error.value = '';

    const resultado = await cambiarEstadoSolicitud(props.solicitudId, estado);
    guardando.value = false;

    if (!resultado.ok) {
        error.value = resultado.message;
        return;
    }

    solicitud.value = resultado.data;
    mensajeExito.value =
        estado === 'cerrada' ? 'Solicitud cerrada.' : 'Solicitud en proceso.';
    selectorResponsableVisible.value = false;
}

function abrirSelectorResponsable() {
    selectorResponsableVisible.value = true;
    responsableElegido.value = solicitud.value?.responsable ?? null;
    mensajeExito.value = '';
    error.value = '';
}

function cancelarSelectorResponsable() {
    selectorResponsableVisible.value = false;
    responsableElegido.value = null;
}

async function confirmarAsignacion(responsable) {
    responsableElegido.value = responsable;

    const reasignando = Boolean(solicitud.value?.responsable);
    const accion = reasignando ? 'Reasignar' : 'Asignar';
    const titulo = reasignando
        ? 'Reasignar responsable'
        : 'Asignar responsable';

    const aceptada = await pedirConfirmacion({
        titulo,
        accion,
        registro: `${solicitud.value.folio} — ${responsable.nombre}`,
        mensaje: 'La solicitud quedará asignada al responsable seleccionado.',
    });

    if (!aceptada) {
        responsableElegido.value = solicitud.value?.responsable ?? null;
        return;
    }

    guardando.value = true;
    mensajeExito.value = '';
    error.value = '';

    const resultado = await asignarResponsableSolicitud(
        props.solicitudId,
        responsable.id,
    );
    guardando.value = false;

    if (!resultado.ok) {
        error.value = mensajeResultado(resultado);
        return;
    }

    solicitud.value = resultado.data;
    selectorResponsableVisible.value = false;
    responsableElegido.value = null;
    mensajeExito.value = reasignando
        ? 'Responsable reasignado.'
        : 'Responsable asignado.';
}

onMounted(cargar);
</script>

<template>
    <main class="unidades-panel">
        <p class="app-ubicacion">Solicitudes / Detalle</p>
        <h1 class="unidades-titulo">Detalle de solicitud</h1>

        <p v-if="cargando" class="unidades-aviso" role="status">
            Cargando solicitud…
        </p>

        <div
            v-else-if="error && !solicitud"
            class="unidades-estado"
            role="alert"
        >
            <p class="unidades-error">{{ error }}</p>
            <button type="button" @click="cargar">Reintentar</button>
        </div>

        <section v-else-if="solicitud" class="unidades-superficie">
            <p v-if="mensajeExito" class="unidades-exito" role="status">
                {{ mensajeExito }}
            </p>
            <p v-if="error" class="unidades-error" role="alert">{{ error }}</p>
            <dl class="solicitud-datos">
                <div>
                    <dt>Folio</dt>
                    <dd>{{ solicitud.folio }}</dd>
                </div>
                <div>
                    <dt>Título</dt>
                    <dd>{{ solicitud.titulo }}</dd>
                </div>
                <div>
                    <dt>Descripción</dt>
                    <dd>{{ solicitud.descripcion }}</dd>
                </div>
                <div>
                    <dt>Tipo</dt>
                    <dd>{{ etiquetaTipo(solicitud.tipo) }}</dd>
                </div>
                <div v-if="solicitud.tipo === 'insumos'">
                    <dt>Cantidad</dt>
                    <dd>{{ solicitud.cantidad }}</dd>
                </div>
                <div>
                    <dt>Estado</dt>
                    <dd>{{ etiquetaEstado(solicitud.estado) }}</dd>
                </div>
                <div>
                    <dt>Unidad</dt>
                    <dd>
                        {{ solicitud.unidad.codigo }} —
                        {{ solicitud.unidad.nombre }}
                    </dd>
                </div>
                <div>
                    <dt>Responsable</dt>
                    <dd>
                        {{
                            etiquetaResponsableSolicitud(solicitud.responsable)
                        }}
                        <span
                            v-if="
                                solicitud.responsable &&
                                !solicitud.responsable.activo
                            "
                            class="unidades-aviso"
                        >
                            (inactivo)
                        </span>
                    </dd>
                </div>
            </dl>

            <section
                v-if="admiteAsignacion && selectorResponsableVisible"
                class="unidades-formulario"
            >
                <h2 class="unidades-subtitulo">
                    {{
                        solicitud.responsable
                            ? 'Reasignar responsable'
                            : 'Asignar responsable'
                    }}
                </h2>
                <SelectorResponsables
                    :responsable-id="
                        responsableElegido?.id ??
                        solicitud.responsable?.id ??
                        null
                    "
                    :deshabilitado="guardando"
                    @seleccionar="confirmarAsignacion"
                />
                <p v-if="responsableElegido" class="unidades-aviso">
                    Responsable elegido: {{ responsableElegido.nombre }}
                </p>
                <div class="unidades-acciones">
                    <button
                        type="button"
                        :disabled="guardando"
                        @click="cancelarSelectorResponsable"
                    >
                        Cancelar
                    </button>
                </div>
            </section>

            <div class="unidades-acciones">
                <button
                    v-if="admiteAsignacion && !selectorResponsableVisible"
                    type="button"
                    :disabled="guardando"
                    @click="abrirSelectorResponsable"
                >
                    {{
                        solicitud.responsable
                            ? 'Reasignar responsable'
                            : 'Asignar responsable'
                    }}
                </button>
                <button
                    v-if="solicitud.estado === 'pendiente'"
                    class="unidades-primario"
                    type="button"
                    :disabled="guardando"
                    @click="avanzar('en_proceso')"
                >
                    Pasar a en proceso
                </button>
                <button
                    v-if="solicitud.estado === 'en_proceso'"
                    class="unidades-primario"
                    type="button"
                    :disabled="guardando"
                    @click="avanzar('cerrada')"
                >
                    Cerrar
                </button>
                <p
                    v-if="solicitud.estado === 'cerrada'"
                    class="unidades-aviso"
                    role="status"
                >
                    Esta solicitud está cerrada y solo se puede consultar.
                </p>
                <Link class="app-acceso" :href="`/solicitudes?${consulta}`">
                    Volver a Solicitudes
                </Link>
            </div>
        </section>
    </main>
</template>
