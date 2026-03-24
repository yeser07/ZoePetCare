<script setup lang="ts">
/**
 * Composición hero con Phosphor Icons (licencia MIT).
 * @see https://phosphoricons.com/
 */
import { PhCat, PhDog, PhHeart, PhHospital, PhPawPrint } from '@phosphor-icons/vue';

defineProps<{
  /** Ancho del bloque ilustración */
  width?: string;
}>();
</script>

<template>
  <div
    class="pet-clinic-hero-ph"
    :style="{ width: width ?? '100%', maxWidth: '420px' }"
    role="img"
    aria-hidden="true"
  >
    <div class="hero-blob" />
    <PhPawPrint class="deco deco-paw deco-paw-tl" weight="duotone" :size="44" />
    <PhPawPrint class="deco deco-paw deco-paw-br" weight="duotone" :size="40" />

    <div class="hero-icons-row">
      <div class="bubble bubble-dog">
        <PhDog weight="duotone" :size="76" />
      </div>
      <div class="bubble bubble-main">
        <PhHospital weight="duotone" :size="100" />
      </div>
      <div class="bubble bubble-cat">
        <PhCat weight="duotone" :size="76" />
      </div>
    </div>

    <PhHeart class="deco deco-heart" weight="duotone" :size="42" />
  </div>
</template>

<style scoped>
.pet-clinic-hero-ph {
  position: relative;
  margin-inline: auto;
  aspect-ratio: 440 / 320;
  min-height: 260px;
}

.hero-blob {
  position: absolute;
  inset: 18% 6% 12%;
  border-radius: 50%;
  background: var(--zoe-hero-blob, rgba(13, 110, 253, 0.1));
  z-index: 0;
}

.hero-icons-row {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: flex-end;
  justify-content: center;
  gap: 0.35rem;
  height: 100%;
  padding: 8% 4% 14%;
}

.bubble {
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.82);
  box-shadow:
    0 12px 40px rgba(13, 110, 253, 0.12),
    0 2px 8px rgba(0, 0, 0, 0.04);
  border: 1px solid rgba(13, 110, 253, 0.08);
}

.bubble-dog {
  width: 108px;
  height: 108px;
  color: var(--zoe-hero-dog, #c49464);
  transform: translateY(14px);
}

.bubble-main {
  width: 138px;
  height: 138px;
  color: var(--zoe-hero-cross, #198754);
  margin-bottom: 28px;
}

.bubble-cat {
  width: 108px;
  height: 108px;
  color: var(--zoe-hero-cat, #7a8088);
  transform: translateY(10px);
}

.deco {
  position: absolute;
  z-index: 2;
  pointer-events: none;
}

.deco-paw {
  color: var(--zoe-hero-paw, #6c9bd1);
  opacity: 0.45;
}

.deco-paw-tl {
  top: 6%;
  left: 4%;
  transform: rotate(-18deg);
}

.deco-paw-br {
  bottom: 10%;
  right: 6%;
  transform: rotate(22deg);
}

.deco-heart {
  top: 14%;
  right: 18%;
  color: var(--zoe-hero-heart, rgba(220, 53, 69, 0.55));
  animation: hero-heart 3.2s ease-in-out infinite;
}

@keyframes hero-heart {
  0%,
  100% {
    transform: translateY(0) scale(1);
  }
  50% {
    transform: translateY(-6px) scale(1.04);
  }
}
</style>
