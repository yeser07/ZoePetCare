<script setup lang="ts">
import { onMounted } from 'vue';
import { RouterView } from 'vue-router';
import AppSidebar from './components/layout/AppSidebar.vue';
import TopHeader from './components/layout/TopHeader.vue';
import AppToast from './components/ui/AppToast.vue';
import { useTheme } from './composables/useTheme';

const { initTheme } = useTheme();

onMounted(() => {
  initTheme();
});
</script>

<template>
  <AppToast />
  <div v-if="!$route.meta.requiresAuth" class="min-vh-100 bg-light">
    <!-- Solo RouterView para Login/Landing -->
    <RouterView />
  </div>

  <div v-else class="d-flex w-100" style="min-height: 100vh;">
    <!-- Sidebar Fixed -->
    <AppSidebar />
    
    <!-- Main Content Area -->
    <div class="flex-grow-1 d-flex flex-column h-100 overflow-hidden min-w-0">
      <!-- Header -->
      <TopHeader />
      
      <!-- Router View (Scrollable Page Content) -->
      <main class="p-4 flex-grow-1 overflow-auto bg-light pb-5">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<style>
/* Global resets handled via Bootstrap, just layout specific overrides here */
html, body, #app {
  height: 100%;
  margin: 0;
  padding: 0;
}

main.overflow-auto {
  height: calc(100vh - 73px); /* 73px is roughly the header height */
  overflow-y: auto;
}

/* Responsive Sidebar Styling */
.sidebar {
  width: 280px;
  min-width: 280px;
  height: 100vh;
  flex-shrink: 0;
  transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  z-index: 1040;
}

.sidebar-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(15, 23, 42, 0.5);
  z-index: 1039;
  backdrop-filter: blur(2px);
  animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@media (max-width: 991.98px) {
  .sidebar {
    position: fixed;
    top: 0;
    left: 0;
    transform: translateX(-100%);
  }
  
  .sidebar.sidebar-open {
    transform: translateX(0);
  }
}
</style>
