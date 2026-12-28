<script setup>
import { computed, reactive } from 'vue';
import { LONGITUD_NOMBRE } from '../responsables.js';

const props = defineProps({
    errores: {
        type: Object,
        default: () => ({}),
    },
    guardando: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['guardar', 'cancelar']);

const valores = reactive({ nombre: '' });
const iniciales = reactive({ nombre: '' });

const tieneCambios = computed(
    () => valores.nombre.trim() !== iniciales.nombre.trim(),
);

function enviar() {
    emit('guardar', { nombre: valores.nombre });
}

function mensajeCampo(campo) {
    const mensajes = props.errores?.[campo];

    if (!Array.isArray(mensajes) || mensajes.length === 0) {
        return '';
    }

    return mensajes[0];
}

defineExpose({ tieneCambios });
</script>

<template>
    <form class="unidades-formulario" @submit.prevent="enviar">
        <h2 class="unidades-subtitulo">Nuevo responsable</h2>

        <div class="unidades-campo">
            <label class="unidades-etiqueta" for="responsable-nombre">
                Nombre <span class="unidades-requerido">*</span>
            </label>
            <input
                id="responsable-nombre"
                v-model="valores.nombre"
                type="text"
                :maxlength="LONGITUD_NOMBRE"
                aria-required="true"
                :aria-invalid="Boolean(mensajeCampo('nombre'))"
                aria-describedby="responsable-nombre-error"
                :disabled="guardando"
            />
            <p
                id="responsable-nombre-error"
                class="unidades-error"
                role="alert"
            >
                {{ mensajeCampo('nombre') }}
            </p>
        </div>

        <div class="unidades-acciones">
            <button
                class="unidades-primario"
                type="submit"
                :disabled="guardando"
            >
                {{ guardando ? 'Guardando...' : 'Guardar responsable' }}
            </button>
            <button
                type="button"
                :disabled="guardando"
                @click="emit('cancelar')"
            >
                Cancelar
            </button>
        </div>
    </form>
</template>
