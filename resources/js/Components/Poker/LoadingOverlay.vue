<template>
  <div v-if="show" class="loading-overlay">
    <div class="spinner"></div>
    <!-- <p>Cargando...</p> -->
  </div>
</template>

<script setup>
defineProps({
  show: Boolean
});
</script>

<style scoped>
.loading-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.45);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  z-index: 9999;
}

.spinner {
  width: 60px;
  height: 60px;
  border: 6px solid #eee;
  /* border-top: 6px solid #3490dc; */
  border-top: 6px solid #198754;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  /* 28a745 0f5132 198754*/
}

p{
  color:white;
  margin-top:10px;
  font-weight:bold;
}

@keyframes spin {
  0% { transform: rotate(0deg);}
  100% { transform: rotate(360deg);}
}
</style>