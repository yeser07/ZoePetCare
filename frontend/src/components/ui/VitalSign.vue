<script setup lang="ts">
defineProps<{
  type: 'weight' | 'temp';
  value: number | string;
}>();
</script>

<template>
  <span :class="['badge rounded-pill px-2 py-1 me-2 border', type === 'temp' ? 'bg-danger bg-opacity-10 text-danger border-danger' : 'bg-primary bg-opacity-10 text-primary border-primary']">
    <i :class="['bi me-1', type === 'temp' ? 'bi-thermometer-half' : 'bi-speedometer2']"></i>
    <span class="fw-semibold">{{ value }} {{ type === 'temp' ? '°C' : 'kg' }}</span>
  </span>
</template>
