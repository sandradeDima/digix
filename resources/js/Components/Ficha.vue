<template>


  <div>
        <svg width="100" height="100" viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg"
        data-bs-toggle="tooltip" data-bs-placement="top"
        data-bs-custom-class="custom-tooltip"
        :data-bs-title="'Bs. '+ formatearMoneda(value)"
        
        >
                <circle cx="256" cy="256" r="256" :fill="color" />
                <circle cx="256" cy="256" r="200" fill="white" />
                <circle cx="256" cy="256" r="170" :fill="color" />
                <circle cx="256" cy="256" r="140" fill="white" />

                <g fill="white" transform="translate(256,256)">
                  <use href="#stripe" transform="rotate(0)" />
                  <use href="#stripe" transform="rotate(45)" />
                  <use href="#stripe" transform="rotate(90)" />
                  <use href="#stripe" transform="rotate(135)" />
                  <use href="#stripe" transform="rotate(180)" />
                  <use href="#stripe" transform="rotate(225)" />
                  <use href="#stripe" transform="rotate(270)" />
                  <use href="#stripe" transform="rotate(315)" />
                </g>

                  <text x="256" y="262" text-anchor="middle" class="content-monto"
                    fill="black"
                    font-family="Arial"
                    dominant-baseline="middle"   
                    font-weight="bold"
                    :font-size="calcularFontSize(value)"
                    >
                      {{ value }}  
                    </text>

                <defs>
                  <rect id="stripe" x="-30" y="-240" width="60" height="30" rx="4" />
                </defs>
          </svg>

  </div>
</template>

<script setup>
import { computed } from 'vue';
import { onMounted } from 'vue';
// import { abreviarNumero } from '@/Pages/Utils/formatNumber';
import { formatearMoneda } from '@/Pages/Utils/formatNumber';

const props = defineProps({
  value: Number,
  color: String,  
});




const calcularFontSize = (texto) => {
   const textoStr = texto.toString();
  
  if (textoStr.length <= 4) return 80;
  if (textoStr.length <= 6) return 70;
  if (textoStr.length <= 9) return 55;
  return 80;
};

onMounted(() => {
  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
    new bootstrap.Tooltip(el)
  })
})
 
</script>

<style scoped>
.custom-tooltip {
  --bs-tooltip-bg: #222;
  --bs-tooltip-color: #fff;
  --bs-tooltip-border-radius: .5rem;
}

.chip {
  width: 100px;  
  height: 100px;  
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: bold;
  font-size: 1.8em;
  border: 4px solid rgba(0, 0, 0, 0.2);  
  box-shadow: inset 0 0 0 4px rgba(255, 255, 255, 0.3);  
}

.chip-value {
  text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
}
</style>