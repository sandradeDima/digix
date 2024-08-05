<script setup>
defineProps({
    message: String,
});
</script>

<template>
    <div v-show="message">
        <small class="text-sm text-danger">
            {{ message }}
        </small>
    </div>
</template>
