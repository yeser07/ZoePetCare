<script setup lang="ts">
import { computed } from 'vue';
import { PhList, PhMoonStars, PhSignOut, PhSun } from '@phosphor-icons/vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import { useTheme } from '../../composables/useTheme';
import { sidebarState } from '../../composables/useSidebar';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const { isDarkMode, toggleTheme } = useTheme();

const pageTitle = computed(() => {
  const name = route.name?.toString() || '';
  if (!name) return 'Zoe Pet Care';
  return name.charAt(0).toUpperCase() + name.slice(1);
});

const handleLogout = async () => {
  await authStore.logout();
  await router.push({ name: 'login' });
};
</script>

<template>
  <header class="bg-white border-bottom p-3 d-flex justify-content-between align-items-center zoe-shadow-sm sticky-top">
    <div class="d-flex align-items-center gap-3">
      <button
        type="button"
        class="btn btn-light d-lg-none rounded-circle border shadow-sm p-2 d-flex align-items-center justify-content-center"
        @click="sidebarState.toggle()"
        title="Abrir menú"
        aria-label="Abrir menú"
      >
        <PhList :size="22" weight="duotone" class="text-dark" aria-hidden="true" />
      </button>
      <div>
        <h4 class="mb-0 fw-bold text-dark">{{ pageTitle }}</h4>
        <small class="text-muted d-none d-md-block" v-if="pageTitle === 'Dashboard'">Resumen General del Sistema</small>
      </div>
    </div>
    <div class="d-flex align-items-center gap-3">
      <button
        type="button"
        class="btn btn-theme-toggle rounded-pill px-3 py-2 d-flex align-items-center justify-content-center gap-1"
        @click="toggleTheme"
        title="Alternar modo oscuro"
      >
        <PhMoonStars v-if="isDarkMode" :size="22" weight="fill" class="text-warning" aria-hidden="true" />
        <PhSun v-else :size="22" weight="fill" class="text-warning" aria-hidden="true" />
      </button>
      <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-1" @click="handleLogout">
        <PhSignOut :size="18" weight="duotone" aria-hidden="true" />
        Salir
      </button>
    </div>
  </header>
</template>

<style scoped>
.zoe-shadow-sm {
  box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
}

.btn-theme-toggle {
  border: none;
  background-color: transparent;
  color: inherit;
}

.btn-theme-toggle:hover,
.btn-theme-toggle:focus,
.btn-theme-toggle:active {
  background-color: rgba(100, 116, 139, 0.08);
  border: none;
}

:global([data-bs-theme="dark"]) .btn-theme-toggle {
  border: none;
  background-color: transparent;
}

:global([data-bs-theme="dark"]) .btn-theme-toggle:hover,
:global([data-bs-theme="dark"]) .btn-theme-toggle:focus,
:global([data-bs-theme="dark"]) .btn-theme-toggle:active {
  background-color: rgba(51, 65, 85, 0.45);
  border: none;
}
</style>
