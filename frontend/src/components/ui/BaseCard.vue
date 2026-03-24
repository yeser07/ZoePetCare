<script setup lang="ts">
defineProps<{
  title?: string;
  icon?: string;
  noPadding?: boolean;
}>();
</script>

<template>
  <div class="zoe-card h-100 d-flex flex-column">
    <div v-if="title || $slots.header" class="border-bottom px-4 py-3 d-flex align-items-center justify-content-between">
      <h5 class="mb-0 fw-semibold text-dark">
        <i v-if="icon" :class="['bi', icon, 'me-2 text-primary']"></i>
        {{ title }}
      </h5>
      <slot name="header-actions"></slot>
    </div>
    <div :class="['flex-grow-1', { 'p-4': !noPadding }]">
      <slot></slot>
    </div>
    <div v-if="$slots.footer" class="border-top px-4 py-3 bg-light rounded-bottom">
      <slot name="footer"></slot>
    </div>
  </div>
</template>
