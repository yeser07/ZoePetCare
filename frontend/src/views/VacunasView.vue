<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import PaginationBar from '../components/ui/PaginationBar.vue';
import ResourceCombobox from '../components/ui/ResourceCombobox.vue';
import { labelCliente, labelMascota, searchCliente, searchMascota } from '../composables/entityLabels';
import type { Cliente, Mascota, Vacuna } from '../types';
import type { PaginatedMeta } from '../types/api';
import { useNotify } from '../composables/useNotify';
import { useAuthStore } from '../stores/auth';
import { fetchClientes, fetchMascotas, fetchVacunas, createVacuna } from '../services/petCareResources';
import { ApiError } from '../services/apiClient';

const selectedClienteId = ref<number | null>(null);
const clientes = ref<Cliente[]>([]);
const mascotas = ref<Mascota[]>([]);
const vacunas = ref<(Vacuna & { mascota?: Mascota })[]>([]);
const vacunasMeta = ref<PaginatedMeta | null>(null);
const page = ref(1);
const busqueda = ref('');
const busquedaDebounced = ref('');
const loadingVacunas = ref(false);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

watch(busqueda, (v) => {
  if (debounceTimer) clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => {
    busquedaDebounced.value = v.trim();
    page.value = 1;
    void loadVacunasList();
  }, 400);
});

watch(page, () => {
  void loadVacunasList();
});

const formData = ref({
  id_mascota: null as number | null,
  nombre_vacuna: '',
  fecha_aplicacion: new Date().toISOString().split('T')[0],
  proxima_dosis: ''
});

const isSubmitting = ref(false);
const isModalOpen = ref(false);
const notify = useNotify();
const authStore = useAuthStore();

const loadCatalogos = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    const [c, m] = await Promise.all([
      fetchClientes({ soloActivos: true }),
      fetchMascotas({ soloActivos: true })
    ]);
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
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

const loadVacunasList = async () => {
  if (!authStore.isAuthenticated) return;
  loadingVacunas.value = true;
  try {
    const pr = await fetchVacunas({
      page: page.value,
      per_page: 15,
      q: busquedaDebounced.value || undefined
    });
    vacunas.value = pr.data;
    vacunasMeta.value = pr.meta;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  } finally {
    loadingVacunas.value = false;
  }
};

const load = async () => {
  await loadCatalogos();
  await loadVacunasList();
};

onMounted(() => {
  void load();
});

const mascotasDelCliente = computed(() => {
  if (!selectedClienteId.value) return [];
  return mascotas.value.filter((m) => m.id_cliente === selectedClienteId.value);
});

const vacunasConInfo = computed(() => {
  return vacunas.value.map((v) => ({
    ...v,
    mascota: v.mascota || mascotas.value.find((m) => m.id_mascota === v.id_mascota)
  }));
});

const submitForm = async () => {
  if (!selectedClienteId.value) return notify.warning('Selecciona un cliente.');
  if (!formData.value.id_mascota) return notify.warning('Selecciona una mascota.');
  if (!formData.value.nombre_vacuna.trim()) return notify.warning('Ingresa el nombre de la vacuna.');
  if (!formData.value.fecha_aplicacion) return notify.warning('Ingresa la fecha de aplicación.');
  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');
  isSubmitting.value = true;
  try {
    await createVacuna({
      id_mascota: formData.value.id_mascota,
      nombre_vacuna: formData.value.nombre_vacuna,
      fecha_aplicacion: formData.value.fecha_aplicacion,
      proxima_dosis: formData.value.proxima_dosis || null,
      id_consulta: null
    });
    page.value = 1;
    await loadVacunasList();
    formData.value = {
      id_mascota: null,
      nombre_vacuna: '',
      fecha_aplicacion: new Date().toISOString().split('T')[0],
      proxima_dosis: ''
    };
    selectedClienteId.value = null;
    isModalOpen.value = false;
    notify.success('Vacuna registrada con éxito.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo registrar.');
  } finally {
    isSubmitting.value = false;
  }
};

const formatDate = (ds: string) => {
  if (!ds) return 'N/A';
  return new Date(ds).toLocaleDateString();
};
</script>

<template>
  <div class="row g-4">
    <BModal v-model="isModalOpen" title="Registrar Vacunación" no-footer centered>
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
          <label class="form-label text-muted mb-1">Nombre de Vacuna *</label>
          <input v-model="formData.nombre_vacuna" type="text" class="form-control bg-light" placeholder="Ej. Rabia, Quíntuple" required />
        </div>
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Fecha Aplicación *</label>
            <input v-model="formData.fecha_aplicacion" type="date" class="form-control bg-light" required />
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Próxima Dosis</label>
            <input v-model="formData.proxima_dosis" type="date" class="form-control bg-light" />
          </div>
        </div>
        <div class="d-flex justify-content-end pt-3 border-top">
          <button type="submit" class="btn btn-primary rounded-pill px-4" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
            Registrar Vacuna
          </button>
        </div>
      </form>
    </BModal>

    <div class="col-12">
      <BaseCard title="Historial de Vacunación" icon="bi-shield-check" :noPadding="true">
        <template #header-actions>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <input
              v-model="busqueda"
              type="search"
              class="form-control form-control-sm rounded-pill"
              style="min-width: 180px; max-width: 260px"
              placeholder="Buscar vacuna o mascota…"
              aria-label="Buscar en vacunas"
            />
            <button class="btn btn-sm btn-primary rounded-pill px-3" @click="isModalOpen = true">
              <i class="bi bi-plus-lg me-1"></i> Nueva Vacuna
            </button>
          </div>
        </template>
        <PaginationBar v-if="vacunasMeta" :meta="vacunasMeta" :disabled="loadingVacunas" @update:page="page = $event" />
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
              <tr>
                <th class="ps-4 text-muted border-bottom-0">Mascota</th>
                <th class="text-muted border-bottom-0">Vacuna</th>
                <th class="text-muted border-bottom-0">Fecha</th>
                <th class="text-muted border-bottom-0">Próxima</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="vacunas.length === 0">
                <td colspan="4" class="text-center py-4 text-muted">No hay registros de vacunas.</td>
              </tr>
              <tr v-for="v in vacunasConInfo" :key="v.id_vacuna">
                <td class="ps-4">
                  <div class="fw-bold">{{ v.mascota?.nombre || 'Desconocida' }}</div>
                </td>
                <td>{{ v.nombre_vacuna }}</td>
                <td>{{ formatDate(v.fecha_aplicacion) }}</td>
                <td>
                  <span
                    v-if="v.proxima_dosis"
                    class="badge bg-warning bg-opacity-10 text-dark fw-normal border border-warning border-opacity-25"
                  >
                    {{ formatDate(v.proxima_dosis) }}
                  </span>
                  <span v-else class="text-muted small">N/A</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
    </div>
  </div>
</template>
