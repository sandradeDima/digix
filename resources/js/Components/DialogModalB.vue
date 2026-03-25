<script setup>
import Modal from './Modal.vue';
import { computed } from 'vue';

const emit = defineEmits(['close']);

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '1xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
});

const close = () => {
    emit('close');
};

const widthValue = computed(() => {
    return {
        'sm': '300px',
        'md': '500px',
        'lg': '800px',
        'xl': '1140px',
        '2xl': '1320px',
        'max': '95%'
    }[props.maxWidth] || props.maxWidth; // Si pasas '900px' directamente, también funcionará
});

</script>

<template>


        <div
        v-show="show"
        class="modal fade"
        :class="{ 'show d-block': show }"
        style="background: rgba(0,0,0,0.5);"
        id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
            <div class="modal-dialog" :style="{ maxWidth: widthValue }">
                <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">
                        <slot name="title" />
                    </h1>
                    <button type="button" @click="close" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <slot name="content" />
                </div>
                <div class="modal-footer">
                    <slot name="footer" />
                   
                </div>
                </div>
            </div>
        </div>

</template>
<style scoped>
.modal-dialog {
    /* Ajusta el ancho al 90% de la pantalla y define un máximo */
    max-width: 90% !important; 
    width: 1200px; 
}

/* Opcional: Centrar verticalmente */
.modal-dialog {
    display: flex;
    align-items: center;
    min-height: calc(100% - 3.5rem);
}
</style>