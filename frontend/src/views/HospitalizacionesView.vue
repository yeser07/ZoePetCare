<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import type { Hospitalizacion, Mascota, Veterinario } from '../types';
import { useNotify } from '../composables/useNotify';
import { useAuthStore } from '../stores/auth';
import { fetchHospitalizaciones, darAltaHospitalizacion } from '../services/petCareResources';
import { ApiError } from '../services/apiClient';

type FilaHospitalizacion = Hospitalizacion & { mascota?: Mascota; veterinario?: Veterinario };

const historico = ref<FilaHospitalizacion[]>([]);
const notify = useNotify();
const authStore = useAuthStore();

const isDetalleOpen = ref(false);
const seleccionada = ref<FilaHospitalizacion | null>(null);

const load = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    const rows = await fetchHospitalizaciones();
    historico.value = [...rows].sort(
      (a, b) => new Date(b.fecha_ingreso).getTime() - new Date(a.fecha_ingreso).getTime()
    );
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

onMounted(() => {
  void load();
});

const formatDateTime = (isoDate: string | null) => {
  if (!isoDate) return '-';
  const d = new Date(isoDate);
  return d.toLocaleDateString() + ' ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

const getMascotaNombre = (h: Hospitalizacion & { mascota?: Mascota }) => {
  return h.mascota?.nombre || `Desconocida (${h.id_mascota})`;
};

const getVetNombre = (h: Hospitalizacion & { veterinario?: Veterinario }) => {
  const v = h.veterinario;
  return v ? `Dr. ${v.apellido}` : 'Sin asignar';
};

const getVetNombreCompleto = (h: FilaHospitalizacion) => {
  const v = h.veterinario;
  return v ? `Dr. ${v.nombre} ${v.apellido}` : 'Sin asignar';
};

const etiquetaEstado = (estado: Hospitalizacion['estado']) => {
  switch (estado) {
    case 'Internado':
      return 'Internado';
    case 'Alta':
      return 'Alta médica';
    case 'Observacion':
      return 'Observación';
    default:
      return estado;
  }
};

const abrirDetalle = (h: FilaHospitalizacion) => {
  seleccionada.value = h;
  isDetalleOpen.value = true;
};

const cerrarDetalle = () => {
  isDetalleOpen.value = false;
};

const alCerrarDetalle = () => {
  seleccionada.value = null;
};

const darDeAlta = async (id: number, options?: { cerrarDetalleTrasExito?: boolean }) => {
  if (!authStore.isAuthenticated) return;
  try {
    const { hospitalizacion } = await darAltaHospitalizacion(id);
    historico.value = historico.value.map((x) => (x.id_hospitalizacion === id ? hospitalizacion : x));
    notify.success('Paciente dado de alta exitosamente.');
    if (options?.cerrarDetalleTrasExito) {
      cerrarDetalle();
    }
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo dar de alta.');
  }
};
</script>

<template>
  <div class="row g-4">
    <BModal
      v-model="isDetalleOpen"
      title="Detalle de hospitalización"
      size="lg"
      centered
      no-footer
      body-class="pt-0"
      @hidden="alCerrarDetalle"
    >
      <template v-if="seleccionada">
        <div class="border-bottom pb-3 mb-3">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <span
              class="badge rounded-pill px-3 py-2"
              :class="
                seleccionada.estado === 'Internado'
                  ? 'bg-danger'
                  : seleccionada.estado === 'Observacion'
                    ? 'bg-warning text-dark'
                    : 'bg-success'
              "
            >
              {{ etiquetaEstado(seleccionada.estado) }}
            </span>
            <span class="text-muted small">ID #{{ seleccionada.id_hospitalizacion }}</span>
          </div>
        </div>

        <dl class="row mb-0 small">
          <dt class="col-sm-4 text-muted">Paciente</dt>
          <dd class="col-sm-8 fw-semibold">{{ getMascotaNombre(seleccionada) }}</dd>

          <dt class="col-sm-4 text-muted">Veterinario</dt>
          <dd class="col-sm-8">{{ getVetNombreCompleto(seleccionada) }}</dd>

          <dt class="col-sm-4 text-muted">Fecha de ingreso</dt>
          <dd class="col-sm-8">{{ formatDateTime(seleccionada.fecha_ingreso) }}</dd>

          <template v-if="seleccionada.fecha_alta">
            <dt class="col-sm-4 text-muted">Fecha de alta</dt>
            <dd class="col-sm-8">{{ formatDateTime(seleccionada.fecha_alta) }}</dd>
          </template>

          <dt class="col-sm-4 text-muted">Motivo de ingreso</dt>
          <dd class="col-sm-8 text-break">{{ seleccionada.motivo_ingreso || '—' }}</dd>

          <dt class="col-sm-4 text-muted">Cuidados especiales</dt>
          <dd class="col-sm-8 text-break">{{ seleccionada.cuidados_especiales || 'Sin indicaciones especiales' }}</dd>
        </dl>

        <div v-if="seleccionada.estado === 'Internado'" class="d-flex justify-content-end gap-2 pt-3 mt-3 border-top">
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" @click="cerrarDetalle">Cerrar</button>
          <button
            type="button"
            class="btn btn-success rounded-pill px-4"
            @click="darDeAlta(seleccionada.id_hospitalizacion, { cerrarDetalleTrasExito: true })"
          >
            <i class="bi bi-box-arrow-right me-1"></i> Dar de alta
          </button>
        </div>
        <div v-else class="d-flex justify-content-end pt-3 mt-3 border-top">
          <button type="button" class="btn btn-primary rounded-pill px-4" @click="cerrarDetalle">Cerrar</button>
        </div>
      </template>
    </BModal>

    <div class="col-12">
      <BaseCard title="Directorio de Hospitalizaciones" icon="bi-bandaid">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 text-dark">
            <thead class="bg-light">
              <tr>
                <th class="ps-4 text-muted border-bottom-0">Paciente / Fecha Ingreso</th>
                <th class="text-muted border-bottom-0">Médico</th>
                <th class="text-muted border-bottom-0">Motivo y Cuidados</th>
                <th class="text-muted border-bottom-0">Estado</th>
                <th class="text-muted border-bottom-0 text-end pe-4">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="historico.length === 0">
                <td colspan="5" class="text-center py-4 text-muted">No hay hospitalizaciones registradas.</td>
              </tr>
              <tr v-for="h in historico" :key="h.id_hospitalizacion">
                <td class="ps-4 w-25">
                  <h6 class="mb-1 fw-bold text-primary">{{ getMascotaNombre(h) }}</h6>
                  <small class="text-muted"><i class="bi bi-calendar-event me-1"></i> {{ formatDateTime(h.fecha_ingreso) }}</small>
                </td>
                <td>
                  <span class="badge bg-light text-dark border"
                    ><i class="bi bi-person-badge text-info me-1"></i> {{ getVetNombre(h) }}</span
                  >
                </td>
                <td class="w-25">
                  <p class="mb-1 fw-medium lh-sm small">{{ h.motivo_ingreso }}</p>
                  <small class="text-muted text-truncate d-block" style="max-width: 200px;">
                    <i class="bi bi-info-circle me-1"></i> {{ h.cuidados_especiales || 'Sin indicaciones especiales' }}
                  </small>
                </td>
                <td>
                  <span
                    v-if="h.estado === 'Internado'"
                    class="badge-pulse badge bg-danger text-white border border-danger px-3 py-2 shadow-sm rounded-pill"
                  >
                    <i class="bi bi-heart-pulse-fill me-1"></i> Internado
                  </span>
                  <span v-else class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                    <i class="bi bi-check-circle-fill me-1"></i> Alta Médica
                    <small class="ms-1 d-block opacity-75 fw-normal" style="font-size: 0.65rem;">{{
                      formatDateTime(h.fecha_alta)
                    }}</small>
                  </span>
                </td>
                <td class="text-end pe-4">
                  <button
                    v-if="h.estado === 'Internado'"
                    type="button"
                    class="btn btn-sm btn-outline-success fw-semibold rounded-pill px-3"
                    title="Dar el Alta al Paciente"
                    @click="darDeAlta(h.id_hospitalizacion)"
                  >
                    <i class="bi bi-box-arrow-right me-1"></i> Dar Alta
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm btn-light border ms-2 rounded-circle"
                    title="Ver detalle"
                    @click="abrirDetalle(h)"
                  >
                    <i class="bi bi-eye text-primary"></i>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
    </div>
  </div>
</template>

<style scoped>
.badge-pulse {
  animation: pulse-red 2s infinite;
}

@keyframes pulse-red {
  0% {
    transform: scale(1);
    box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
  }
  70% {
    transform: scale(1.05);
    box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
  }
  100% {
    transform: scale(1);
    box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
  }
}
</style>
