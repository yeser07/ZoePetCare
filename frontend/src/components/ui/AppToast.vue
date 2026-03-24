<script setup lang="ts">
import { useToast } from '../../composables/useToast';
import { TransitionGroup } from 'vue';

const { toasts, removeToast } = useToast();

const getBgClass = (type?: string) => {
  switch(type) {
    case 'danger': return 'text-bg-danger';
    case 'warning': return 'text-bg-warning';
    case 'info': return 'text-bg-info';
    case 'success':
    default: return 'text-bg-primary';
  }
};

const getIconClass = (type?: string) => {
  switch(type) {
    case 'danger': return 'bi-exclamation-octagon-fill';
    case 'warning': return 'bi-exclamation-triangle-fill';
    case 'info': return 'bi-info-circle-fill';
    case 'success':
    default: return 'bi-check-circle-fill';
  }
};
</script>

<template>
  <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
    <TransitionGroup name="toast-list">
      <div v-for="toast in toasts" :key="toast.id" 
           class="toast show align-items-center border-0 rounded-3 shadow-lg zoe-toast" 
           :class="getBgClass(toast.type)" 
           role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
          <div class="toast-body fw-medium d-flex align-items-center">
            <i class="bi fs-5 me-2" :class="getIconClass(toast.type)"></i>
            {{ toast.message }}
          </div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" aria-label="Close" @click="removeToast(toast.id)"></button>
        </div>
      </div>
    </TransitionGroup>
  </div>
</template>

<style scoped>
.toast-list-enter-active,
.toast-list-leave-active {
  transition: all 0.3s ease;
}
.toast-list-enter-from {
  opacity: 0;
  transform: translateX(100px);
}
.toast-list-leave-to {
  opacity: 0;
  transform: translateY(-20px);
}
</style>
