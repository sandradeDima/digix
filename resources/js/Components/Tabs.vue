<script setup>
import { ref } from "vue";

const props = defineProps({
  tabs: {
    type: Array,
    required: true,
  },
});

const activeTab = ref(0);

function setActiveTab(index) {
  activeTab.value = index;
}
</script>

<template>
  <div class="tabs-container">
    <div class="tab-headers">
      <button
        v-for="(tab, index) in props.tabs"
        :key="index"
        @click="setActiveTab(index)"
        :class="['tab-button', { active: activeTab === index }]"
      >
        {{ tab.title }}
      </button>
    </div>
    <div class="border rounded-2 p-3 my-3">
      <div v-for="(tab, index) in props.tabs" :key="index">
        <div v-show="activeTab === index">
          <slot :name="'tab-content-' + tab.id"></slot>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.tabs-container {
  margin-top: 20px;
}

.tab-headers {
  display: flex;
  align-items: center;
  margin-bottom: 16px;
  flex-wrap: wrap;
  gap: 4px; /* Espacio entre botones */
}

.tab-button {
  border: none !important;
  background-color: #f8fafc;
  cursor: pointer;
  padding: 10px 24px;
  font-size: 16px;
  color: #64748b;
  transition: all 0.3s ease;
  border-radius: 6px;
  font-weight: 500;
  position: relative;
}

/* Separador entre botones (excepto el último) */
.tab-button:not(:last-child)::after {
  content: "";
  position: absolute;
  right: -2px;
  top: 50%;
  transform: translateY(-50%);
  height: 16px;
  width: 1px;
  background-color: #e2e8f0;
}

.tab-button:hover {
  background-color: #e2e8f0;
  color: #475569;
}

.tab-button.active {
  background-color: #8b8b8b;
  color: #ffffff;
  font-weight: 700; /* Texto en negrilla */
  box-shadow: 0 2px 4px rgba(37, 99, 235, 0.2);
}

.tab-button.active::after {
  display: none; /* Ocultar separador cuando está activo */
}
</style>
