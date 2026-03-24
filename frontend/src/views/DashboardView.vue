<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import BaseCard from '../components/ui/BaseCard.vue';
import PetEmptyIllustration from '../components/illustrations/PetEmptyIllustration.vue';
import type { Hospitalizacion, Grooming, Mascota } from '../types';
import { useToast } from '../composables/useToast';
import { useAuthStore } from '../stores/auth';
import { fetchDashboard } from '../services/petCareResources';
import { ApiError } from '../services/apiClient';
import { ROLE_IDS, canAccessRoute } from '../constants/roles';

const internados = ref<(Hospitalizacion & { mascota?: Mascota })[]>([]);
const proximosGrooming = ref<(Grooming & { mascota?: Mascota })[]>([]);
const alertasPreventivas = ref<
  { id: string; tipo: string; nombre: string; fecha: string; mascota: Mascota }[]
>([]);
const { addToast } = useToast();
const authStore = useAuthStore();

/** Veterinario y Grooming: panel informativo sin acciones (alertas, enlace gestionar grooming). */
const dashboardSoloLectura = computed(() => {
  const r = authStore.user?.id_rol;
  return r === ROLE_IDS.VETERINARIO || r === ROLE_IDS.GROOMING;
});
const puedeVerGroomingEnDashboard = computed(() => canAccessRoute(authStore.user?.id_rol, 'grooming'));

/** Fecha local YYYY-MM-DD (misma convención que la vista de grooming). */
function ymdLocal(d = new Date()): string {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

onMounted(() => {
  void (async () => {
    if (!authStore.isAuthenticated) return;
    try {
      const d = await fetchDashboard({ fecha: ymdLocal() });
      internados.value = d.internados.filter((h) => h.estado === 'Internado');
      proximosGrooming.value = [...d.grooming_hoy].sort(
        (a, b) => new Date(a.fecha_servicio).getTime() - new Date(b.fecha_servicio).getTime()
      );
      const vAlerts = d.alertas_vacunas
        .filter((v) => v.proxima_dosis && v.mascota)
        .map((v) => ({
          id: `v-${v.id_vacuna}`,
          tipo: 'Vacuna',
          nombre: v.nombre_vacuna,
          fecha: v.proxima_dosis as string,
          mascota: v.mascota as Mascota
        }));
      const dAlerts = d.alertas_desparasitaciones
        .filter((x) => x.proxima_aplicacion && x.mascota)
        .map((x) => ({
          id: `d-${x.id_desparasitacion}`,
          tipo: 'Desparasitación',
          nombre: x.producto,
          fecha: x.proxima_aplicacion as string,
          mascota: x.mascota as Mascota
        }));
      alertasPreventivas.value = [...vAlerts, ...dAlerts].sort(
        (a, b) => new Date(a.fecha).getTime() - new Date(b.fecha).getTime()
      );
    } catch (e) {
      if (!(e instanceof ApiError)) console.error(e);
    }
  })();
});

const enviarAlerta = (item: any) => {
  addToast(`Alerta enviada al dueño de ${item.mascota.nombre} para su próxima ${item.tipo}.`, 'success');
};

const formatDate = (dateString: string) => {
  return new Date(dateString).toLocaleString('es-ES', {
    day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit'
  });
};
</script>

<template>
  <div class="row g-3">
    <!-- LEFT COLUMN: Summaries + Big Table -->
    <div class="col-lg-8 d-flex flex-column gap-3">
      <div class="row g-3">
        <div class="col-md-6">
          <BaseCard class="bg-primary text-white border-0 zoe-shadow h-100 py-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <h6 class="text-white-50 text-uppercase mb-1 small">Mascotas Internadas</h6>
                <h2 class="mb-0 fw-bold display-6">{{ internados.length }}</h2>
              </div>
              <div class="bg-white bg-opacity-25 rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                <i class="bi bi-heart-pulse fs-2 text-white"></i>
              </div>
            </div>
          </BaseCard>
        </div>
        <div class="col-md-6">
          <BaseCard class="bg-success text-white border-0 zoe-shadow h-100 py-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <h6 class="text-white-50 text-uppercase mb-1 small">Grooming (7 días)</h6>
                <h2 class="mb-0 fw-bold display-6">{{ proximosGrooming.length }}</h2>
              </div>
              <div class="bg-white bg-opacity-25 rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                <i class="bi bi-scissors fs-2 text-white"></i>
              </div>
            </div>
          </BaseCard>
        </div>
      </div>

      <BaseCard title="Hospitalizados (Internados)" icon="bi-heart-pulse-fill" :noPadding="true" class="flex-grow-1">        
        <div class="table-responsive" style="min-height: 550px;">
          <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
              <tr>
                <th class="ps-4 border-bottom-0 text-muted fw-semibold py-3 text-uppercase small">Paciente</th>
                <th class="border-bottom-0 text-muted fw-semibold py-3 text-center text-uppercase small">Estado Actual</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="internados.length === 0">
                <td colspan="2" class="text-center py-4 text-muted">
                  <PetEmptyIllustration title="Sin hospitalizados" height="100px">
                    <p class="small mb-0 mt-2">No hay hospitalizados activos.</p>
                  </PetEmptyIllustration>
                </td>
              </tr>
              <tr v-for="h in internados" :key="h.id_hospitalizacion">
                <td class="ps-4 py-3">
                  <div class="d-flex align-items-center">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 45px; height: 45px; font-weight: bold; font-size: 1.1rem;">
                      {{ (h.mascota?.nombre || '?').charAt(0) }}
                    </div>
                    <div>
                      <h6 class="mb-0 fw-bold text-dark">{{ h.mascota?.nombre || 'Mascota #' + h.id_mascota }}</h6>
                      <small class="text-muted d-block mt-1"><i class="bi bi-info-circle me-1"></i> {{ h.motivo_ingreso }}</small>
                    </div>
                  </div>
                </td>
                <td class="text-center py-3">
                  <span class="badge bg-danger rounded-pill px-3 py-2 fw-normal badge-pulse" style="font-size: 0.85rem;"><i class="bi bi-activity me-1"></i> Internado</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
    </div>

    <!-- RIGHT COLUMN: Sidebar (Grooming + Alerts) -->
    <div class="col-lg-4 d-flex flex-column gap-3">
      <BaseCard
        v-if="puedeVerGroomingEnDashboard"
        title="Próximos Grooming"
        icon="bi-scissors"
        :noPadding="true"
        class="flex-fill"
      >
        <div class="list-group list-group-flush" style="min-height: 285px; max-height: 300px; overflow-y: auto;">
          <div v-if="proximosGrooming.length === 0" class="p-3 text-center text-muted">
            <PetEmptyIllustration title="Sin grooming próximo" height="88px">
              <p class="small mb-0 mt-1">No hay turnos pendientes en los próximos 7 días.</p>
            </PetEmptyIllustration>
          </div>
          <div v-for="g in proximosGrooming" :key="g.id_grooming" class="list-group-item p-4 border-0 border-bottom bg-transparent">
            <div class="d-flex w-100 justify-content-between mb-2">
              <h6 class="mb-0 fw-bold text-dark">{{ g.mascota?.nombre || 'Mascota #' + g.id_mascota }}</h6>
              <span class="badge bg-info text-white rounded-pill">{{ g.numero_turno ?? '—' }}º Turno</span>
            </div>
            <p class="mb-0 text-muted small">
              <i class="bi bi-clock me-1"></i> {{ formatDate(g.fecha_servicio) }}
            </p>
          </div>
        </div>
        <template v-if="!dashboardSoloLectura" #footer>
          <RouterLink to="/grooming" class="btn btn-outline-secondary w-100 btn-sm">Gestionar Grooming</RouterLink>
        </template>
      </BaseCard>

      <BaseCard title="Alertas de Salud" icon="bi-bell" :noPadding="true" class="flex-fill">
        <div class="list-group list-group-flush" style="min-height: 285px; max-height: 300px; overflow-y: auto;">
          <div v-if="alertasPreventivas.length === 0" class="p-3 text-center text-muted">
            <PetEmptyIllustration title="Sin alertas" height="88px">
              <p class="small mb-0 mt-1">Sin alertas de vacunas o desparasitación.</p>
            </PetEmptyIllustration>
          </div>
          <div v-for="a in alertasPreventivas" :key="a.id" class="list-group-item p-4 border-0 border-bottom bg-transparent">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <div>
                <h6 class="mb-1 fw-bold text-dark">{{ a.mascota.nombre }}</h6>
                <span :class="a.tipo === 'Vacuna' ? 'bg-primary' : 'bg-cyan'" class="badge rounded-pill text-white px-3 py-1" style="font-size: 0.75rem;">
                  {{ a.tipo }}: {{ a.nombre }}
                </span>
              </div>
              <button
                v-if="!dashboardSoloLectura"
                type="button"
                class="btn btn-sm btn-outline-primary rounded-pill p-2"
                title="Enviar Notificación"
                @click="enviarAlerta(a)"
              >
                <i class="bi bi-send"></i>
              </button>
            </div>
            <p class="mb-0 text-muted small">
              <i class="bi bi-calendar-event me-1"></i> Próxima aplicación: {{ a.fecha }}
            </p>
          </div>
        </div>
      </BaseCard>
    </div>
  </div>
</template>

<style scoped>
.bg-cyan {
  background-color: #06B6D4 !important;
}

.badge-pulse {
  animation: pulse-red 2s infinite;
}

@keyframes pulse-red {
  0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7); }
  70% { transform: scale(1.05); box-shadow: 0 0 0 10px rgba(220, 53, 69, 0); }
  100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
}
</style>
