<script setup>
import { onMounted, ref } from 'vue';

defineProps({
    modelValue: String,
      type: {
    type: String,
    default: 'text',
  },
     min: [String, Number],
  max: [String, Number],
});

defineEmits(['update:modelValue']);

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        ref="input"
        class="form-control text-uppercase border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
        :value="modelValue"
         :min="min"
           :type="type"
       :max="max"
        @input="$emit('update:modelValue', $event.target.value.toUpperCase())"
    >
</template>
