<script setup lang="ts">
import { ref, watch, onMounted } from 'vue';
import { BNav, BNavItem } from 'bootstrap-vue-next';
import {
  PhBed,
  PhBird,
  PhBug,
  PhCalendar,
  PhCat,
  PhClipboardText,
  PhFolderUser,
  PhHeartbeat,
  PhPawPrint,
  PhPill,
  PhScissors,
  PhShieldPlus,
  PhSquaresFour,
  PhStethoscope,
  PhUsers,
  PhUsersThree,
  PhX,
} from '@phosphor-icons/vue';
import { useAuthStore } from '../../stores/auth';
import { useRoute } from 'vue-router';
import { sidebarState } from '../../composables/useSidebar';
import { canAccessRoute } from '../../constants/roles';
import { fetchRoles } from '../../services/petCareResources';
import type { RolApi } from '../../types';

const navIconSize = 22;
const navIconWeight = 'duotone' as const;

const authStore = useAuthStore();
const route = useRoute();
const roles = ref<RolApi[]>([]);

const loadRoles = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    roles.value = await fetchRoles();
  } catch {
    roles.value = [];
  }
};

watch(
  () => authStore.isAuthenticated,
  (ok) => {
    if (ok) void loadRoles();
    else roles.value = [];
  }
);

onMounted(() => {
  if (authStore.isAuthenticated) void loadRoles();
});

const getRoleName = (id_rol?: number) => {
  if (!id_rol) return 'Sin rol';
  return roles.value.find((r) => r.id_rol === id_rol)?.nombre_rol || 'Sin rol';
};

const canAccess = (routeName: string) => {
  return canAccessRoute(authStore.user?.id_rol, routeName);
};

// Close sidebar automatically when path changes (mobile)
watch(() => route.path, () => {
  sidebarState.close();
});
</script>

<template>
  <div v-if="sidebarState.isOpen" class="sidebar-overlay d-lg-none" @click="sidebarState.close()"></div>
  <div class="sidebar bg-white border-end zoe-shadow d-flex flex-column" :class="{ 'sidebar-open': sidebarState.isOpen }" style="width: 280px; height: 100vh;">
    <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
      <h4 class="text-primary m-0 d-flex align-items-center gap-2">
        <PhHeartbeat :size="26" weight="fill" class="sidebar-brand-icon flex-shrink-0" aria-hidden="true" />
        <span>Zoe Pet Care</span>
      </h4>
      <button
        type="button"
        class="btn btn-sm btn-light d-lg-none shadow-sm rounded-circle d-flex align-items-center justify-content-center p-2"
        @click="sidebarState.close()"
        aria-label="Cerrar menú"
      >
        <PhX :size="22" weight="bold" aria-hidden="true" />
      </button>
    </div>
    <div class="p-3 flex-grow-1">
      <h6 class="text-muted text-uppercase mb-3 px-2" style="font-size: 0.8rem; letter-spacing: 1px;">Módulos</h6>
      <BNav vertical class="zoe-nav">
        <BNavItem v-if="canAccess('dashboard')" to="/dashboard" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhSquaresFour :size="navIconSize" :weight="navIconWeight" /></span>
          Dashboard
        </BNavItem>
        <BNavItem v-if="canAccess('clientes')" to="/clientes" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhUsers :size="navIconSize" :weight="navIconWeight" /></span>
          Clientes
        </BNavItem>
        <BNavItem v-if="canAccess('veterinarios')" to="/veterinarios" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhStethoscope :size="navIconSize" :weight="navIconWeight" /></span>
          Veterinarios
        </BNavItem>
        <BNavItem v-if="canAccess('mascotas')" to="/mascotas" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhPawPrint :size="navIconSize" :weight="navIconWeight" /></span>
          Mascotas
        </BNavItem>
        <BNavItem v-if="canAccess('especies')" to="/especies" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhBird :size="navIconSize" :weight="navIconWeight" /></span>
          Especies
        </BNavItem>
        <BNavItem v-if="canAccess('razas')" to="/razas" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhCat :size="navIconSize" :weight="navIconWeight" /></span>
          Razas
        </BNavItem>
        <BNavItem v-if="canAccess('consultas')" to="/consultas" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhClipboardText :size="navIconSize" :weight="navIconWeight" /></span>
          Consultas Médicas
        </BNavItem>
        <BNavItem v-if="canAccess('vacunas')" to="/vacunas" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhShieldPlus :size="navIconSize" :weight="navIconWeight" /></span>
          Vacunas
        </BNavItem>
        <BNavItem v-if="canAccess('desparasitaciones')" to="/desparasitaciones" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhBug :size="navIconSize" :weight="navIconWeight" /></span>
          Desparasitaciones
        </BNavItem>
        <BNavItem v-if="canAccess('citas')" to="/citas" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhCalendar :size="navIconSize" :weight="navIconWeight" /></span>
          Citas
        </BNavItem>
        <BNavItem v-if="canAccess('hospitalizaciones')" to="/hospitalizaciones" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhBed :size="navIconSize" :weight="navIconWeight" /></span>
          Hospitalizaciones
        </BNavItem>
        <BNavItem v-if="canAccess('expediente')" to="/expediente" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhFolderUser :size="navIconSize" :weight="navIconWeight" /></span>
          Expediente
        </BNavItem>
        <BNavItem v-if="canAccess('grooming')" to="/grooming" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhScissors :size="navIconSize" :weight="navIconWeight" /></span>
          Grooming
        </BNavItem>
        <BNavItem v-if="canAccess('recetas')" to="/recetas" active-class="active" class="mb-1 rounded">
          <span class="nav-icon me-2" aria-hidden="true"><PhPill :size="navIconSize" :weight="navIconWeight" /></span>
          Recetas
        </BNavItem>
      </BNav>

      <template v-if="canAccess('usuarios')">
        <h6 class="text-muted text-uppercase mt-4 mb-3 px-2" style="font-size: 0.8rem; letter-spacing: 1px;">Administración</h6>
        <BNav vertical class="zoe-nav">
          <BNavItem to="/usuarios" active-class="active" class="mb-1 rounded">
            <span class="nav-icon me-2" aria-hidden="true"><PhUsersThree :size="navIconSize" :weight="navIconWeight" /></span>
            Usuarios del Sistema
          </BNavItem>
        </BNav>
      </template>
    </div>
    <div class="p-4 border-top" v-if="authStore.user">
      <div class="d-flex align-items-center">
        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; text-transform: uppercase;">
          {{ authStore.user.nombre.substring(0,2) }}
        </div>
        <div class="ms-3 overflow-hidden">
          <p class="mb-0 fw-bold text-truncate">{{ authStore.user.nombre }}</p>
          <small class="text-muted">{{ getRoleName(authStore.user.id_rol) }}</small>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped lang="scss">
.sidebar-brand-icon {
  color: var(--bs-primary);
}

.zoe-nav {
  .nav-item {
    .nav-link {
      color: #4A5568;
      font-weight: 500;
      padding: 0.75rem 1rem;
      border-radius: 8px;
      transition: background-color 0.2s, color 0.2s;
      display: flex;
      align-items: center;

      .nav-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: currentColor;
        transition: transform 0.2s;
      }

      &:hover {
        background-color: #F7FAFC;
        color: #2C7A7B;

        .nav-icon {
          transform: scale(1.08);
        }
      }

      &.active {
        background-color: #E6FFFA;
        color: #2C7A7B;
        font-weight: 600;
      }
    }
  }
}
</style>
