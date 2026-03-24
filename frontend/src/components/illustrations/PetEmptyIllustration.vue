<script setup lang="ts">
/**
 * Estado vacío con Phosphor Icons (licencia MIT).
 * @see https://phosphoricons.com/
 */
import { PhDog, PhHeart } from '@phosphor-icons/vue';

withDefaults(
  defineProps<{
    title?: string;
    height?: string;
  }>(),
  { title: '', height: '120px' }
);
</script>

<template>
  <div class="pet-empty text-center py-2">
    <div
      class="pet-empty-wrap mx-auto position-relative d-inline-flex align-items-end justify-content-center"
      :style="{ height, minWidth: '140px' }"
      role="img"
      :aria-label="title || 'Sin datos'"
    >
      <span class="shadow-oval" aria-hidden="true" />
      <PhDog class="pet-empty-dog" weight="duotone" :size="72" />
      <PhHeart class="pet-empty-heart" weight="duotone" :size="34" />
    </div>
    <slot />
  </div>
</template>

<style scoped>
.pet-empty-wrap {
  position: relative;
}

.shadow-oval {
  position: absolute;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 78%;
  height: 14px;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.06);
  pointer-events: none;
}

.pet-empty-dog {
  color: var(--zoe-empty-pet, #a8c4e8);
  position: relative;
  z-index: 1;
}

.pet-empty-heart {
  position: absolute;
  top: 0;
  right: 0;
  color: var(--zoe-empty-heart, rgba(220, 53, 69, 0.45));
  z-index: 2;
  transform-box: fill-box;
  transform-origin: center;
  animation: gentle 3s ease-in-out infinite;
}

@keyframes gentle {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-5px);
  }
}
</style>
