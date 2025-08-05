<script setup>
defineProps({
  type: {
    type: String,
    default: "submit",
  },
  loading: {
    type: Boolean,
    default: "submit",
  },
});
</script>

<template>
  <button
    :type="type"
    class="btn btn-primary items-center px-4 py-2 rounded-md font-semibold text-white "
    :class="{ 'opacity-25': loading }"
    :disabled="loading"
    >
    <div class="spinner-border" role="status" v-if="loading">
        <span class="visually-hidden">Cargando...</span>
    </div>
    <slot />
  </button>
</template>
<style scoped>
.spinner-border{
    width:1.1rem;
    height: 1.1rem;
}
</style>
