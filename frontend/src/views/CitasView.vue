<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import ResourceCombobox from '../components/ui/ResourceCombobox.vue';
import { labelCliente, labelMascota, labelVeterinario, searchCliente, searchMascota, searchVeterinario } from '../composables/entityLabels';
import type { Cita, Cliente, Mascota, Veterinario } from '../types';
import { useNotify } from '../composables/useNotify';
import { useAuthStore } from '../stores/auth';
import { cancelarCita, createCita, getCitas } from '../services/citasService';
import { ApiError } from '../services/apiClient';
import { confirmDelete } from '../composables/useConfirmDelete';
import { fetchClientes, fetchMascotas, fetchVeterinarios } from '../services/petCareResources';

const selectedClienteId = ref<number | null>(null);
const clientes = ref<Cliente[]>([]);
const mascotas = ref<Mascota[]>([]);
const veterinarios = ref<Veterinario[]>([]);

const formData = ref({
  id_mascota: null as number | null,
  id_veterinario: null as number | null,
  fecha_hora: '',
  motivo: '',
  estado: 'Programada' as const
});

const isSubmitting = ref(false);
const cancelandoId = ref<number | null>(null);
const isModalOpen = ref(false);
const notify = useNotify();
const authStore = useAuthStore();
const citasData = ref<Cita[]>([]);

const loadAll = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    const [ci, c, m, v] = await Promise.all([
      getCitas(),
      fetchClientes({ soloActivos: true }),
      fetchMascotas({ soloActivos: true }),
      fetchVeterinarios({ soloActivos: true })
    ]);
    citasData.value = ci;
    clientes.value = c;
    mascotas.value = m.map((x) => ({
      id_mascota: x.id_mascota,
      id_cliente: x.id_cliente,
      id_especie: x.id_especie,
      id_raza: x.id_raza,
      nombre: x.nombre,
      fecha_nacimiento: x.fecha_nacimiento,
      sexo: x.sexo
    }));
    veterinarios.value = v;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

onMounted(() => {
  void loadAll();
});

const mascotasDelCliente = computed(() => {
  if (!selectedClienteId.value) return [];
  return mascotas.value.filter((m) => m.id_cliente === selectedClienteId.value);
});

const citasConInfo = computed(() => {
  return citasData.value.map((c) => ({
    ...c,
    mascota: mascotas.value.find((m) => m.id_mascota === c.id_mascota),
    veterinario: veterinarios.value.find((v) => v.id_veterinario === c.id_veterinario)
  }));
});

const submitForm = async () => {
  if (!selectedClienteId.value) return notify.warning('Selecciona un cliente.');
  if (!formData.value.id_mascota) return notify.warning('Selecciona una mascota.');
  if (!formData.value.fecha_hora) return notify.warning('Ingresa fecha y hora de la cita.');
  if (!formData.value.motivo.trim()) return notify.warning('Ingresa el motivo de la cita.');
  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');
  isSubmitting.value = true;
  try {
    const created = await createCita({
      id_mascota: formData.value.id_mascota!,
      id_veterinario: formData.value.id_veterinario,
      fecha_hora: formData.value.fecha_hora,
      motivo: formData.value.motivo
    });
    citasData.value = [...citasData.value, created];
    formData.value = { id_mascota: null, id_veterinario: null, fecha_hora: '', motivo: '', estado: 'Programada' };
    selectedClienteId.value = null;
    isModalOpen.value = false;
    notify.success('Cita programada con éxito.');
  } catch (error) {
    const msg = error instanceof ApiError ? error.message : 'No se pudo programar la cita.';
    notify.error(msg);
  } finally {
    isSubmitting.value = false;
  }
};

const formatDate = (ds: string) => {
  if (!ds) return 'N/A';
  return new Date(ds).toLocaleString('es-ES', { 
    day: '2-digit', month: '2-digit', year: 'numeric', 
    hour: '2-digit', minute: '2-digit' 
  });
};

const getStatusBadgeClass = (estado: string) => {
  switch (estado) {
    case 'Programada': return 'bg-primary';
    case 'Completada': return 'bg-success';
    case 'Cancelada': return 'bg-danger';
    default: return 'bg-secondary';
  }
};

const nombreMascota = (idMascota: number) =>
  mascotas.value.find((m) => m.id_mascota === idMascota)?.nombre ?? 'la mascota';

const onCancelar = async (c: Cita) => {
  if (!authStore.isAuthenticated) return;
  const ok = await confirmDelete({
    title: '¿Cancelar cita?',
    text: `Se cancelará la cita de ${nombreMascota(c.id_mascota)}. Confirma para proceder o cancela para no eliminar.`
  });
  if (!ok) return;
  cancelandoId.value = c.id_cita;
  try {
    const updated = await cancelarCita(c.id_cita);
    citasData.value = citasData.value.map((x) => (x.id_cita === updated.id_cita ? updated : x));
    notify.success('Cita cancelada.');
  } catch (error) {
    const msg = error instanceof ApiError ? error.message : 'No se pudo cancelar la cita.';
    notify.error(msg);
  } finally {
    cancelandoId.value = null;
  }
};
</script>

<template>
  <div class="row g-4">
    <BModal v-model="isModalOpen" title="Agendar Cita" no-footer centered>
      <form novalidate @submit.prevent="submitForm">
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Cliente *</label>
          <ResourceCombobox
            v-model="selectedClienteId"
            :items="clientes"
            :get-value="(c) => c.id_cliente"
            :get-label="labelCliente"
            :get-search-text="searchCliente"
            empty-text="Seleccionar cliente…"
          />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Mascota *</label>
          <ResourceCombobox
            v-model="formData.id_mascota"
            :items="mascotasDelCliente"
            :get-value="(m) => m.id_mascota"
            :get-label="labelMascota"
            :get-search-text="searchMascota"
            empty-text="Seleccionar mascota…"
            :disabled="!selectedClienteId"
          />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Veterinario (Opcional)</label>
          <ResourceCombobox
            v-model="formData.id_veterinario"
            :items="veterinarios"
            :get-value="(v) => v.id_veterinario"
            :get-label="labelVeterinario"
            :get-search-text="searchVeterinario"
            empty-text="Cualquier veterinario disponible"
            include-null-option
            null-option-label="Cualquier veterinario disponible"
          />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Fecha y Hora *</label>
          <input v-model="formData.fecha_hora" type="datetime-local" class="form-control bg-light" required />
        </div>
        <div class="mb-4">
          <label class="form-label text-muted mb-1">Motivo de la Cita *</label>
          <textarea v-model="formData.motivo" class="form-control bg-light" rows="2" placeholder="Ej. Revisión post-operatoria" required></textarea>
        </div>
        <div class="d-flex justify-content-end pt-3 border-top">
          <button type="submit" class="btn btn-primary rounded-pill px-4" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
            Agendar Cita
          </button>
        </div>
      </form>
    </BModal>

    <div class="col-12">
      <BaseCard title="Agenda de Citas" icon="bi-calendar3" :noPadding="true">
        <template #header-actions>
          <button class="btn btn-sm btn-primary rounded-pill px-3" @click="isModalOpen = true">
            <i class="bi bi-plus-lg me-1"></i> Nueva Cita
          </button>
        </template>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
              <tr>
                <th class="ps-4 text-muted border-bottom-0">Fecha y Hora</th>
                <th class="text-muted border-bottom-0">Paciente</th>
                <th class="text-muted border-bottom-0">Motivo</th>
                <th class="text-muted border-bottom-0">Médico</th>
                <th class="text-muted border-bottom-0 text-center">Estado</th>
                <th class="pe-4 text-muted border-bottom-0 text-end">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="citasData.length === 0">
                <td colspan="6" class="text-center py-4 text-muted">No hay citas registradas.</td>
              </tr>
              <tr v-for="c in citasConInfo" :key="c.id_cita">
                <td class="ps-4">
                   <div class="fw-bold text-primary">{{ formatDate(c.fecha_hora).split(',')[0] }}</div>
                   <small class="text-muted">{{ formatDate(c.fecha_hora).split(',')[1] }}</small>
                </td>
                <td>
                  <h6 class="mb-0 fw-bold">{{ c.mascota?.nombre || 'N/A' }}</h6>
                </td>
                <td><small class="text-secondary">{{ c.motivo }}</small></td>
                <td>
                  <small v-if="c.veterinario">Dr. {{ c.veterinario.apellido }}</small>
                  <small v-else class="text-muted italic">Sin asignar</small>
                </td>
                <td class="text-center">
                  <span class="badge rounded-pill fw-normal px-3" :class="getStatusBadgeClass(c.estado)">
                    {{ c.estado }}
                  </span>
                </td>
                <td class="pe-4 text-end">
                  <button
                    v-if="c.estado === 'Programada'"
                    type="button"
                    class="btn btn-sm btn-outline-danger rounded-pill"
                    :disabled="cancelandoId === c.id_cita"
                    @click="onCancelar(c)"
                  >
                    <span
                      v-if="cancelandoId === c.id_cita"
                      class="spinner-border spinner-border-sm me-1"
                      role="status"
                    ></span>
                    Cancelar
                  </button>
                  <span v-else class="text-muted small">—</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
    </div>
  </div>
</template>
