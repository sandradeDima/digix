<template>
  <div
    class="switch"
    :class="{ 'switch--active': modelValue,    'switch--disabled': disabled }"
    disabled="true"
    @click="$emit('update:modelValue', !modelValue)"  
  >
    <div class="switch__slider"></div>
  </div>
</template>

<script>
export default {
  props: {
    modelValue: {
      type: Boolean,
      default: false,
    },
       disabled: {
      type: Boolean,
      default: true, // siempre deshabilitado
    },
  },
  emits: ["update:modelValue"],
};
</script>

<style>
.switch {
  width: 60px;
  height: 30px;
  background-color: #ccc;
  border-radius: 15px;
  position: relative;
  cursor: pointer;
  transition: background-color 0.3s;
}

.switch--active {
  background-color: #4caf50;
}

.switch__slider {
  position: absolute;
  width: 26px;
  height: 26px;
  background-color: white;
  border-radius: 50%;
  top: 2px;
  left: 2px;
  transition: transform 0.3s;
}
.switch--disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.switch--active .switch__slider {
  transform: translateX(30px);
}
</style>
