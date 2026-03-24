<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import PaginationBar from '../components/ui/PaginationBar.vue';
import ResourceCombobox from '../components/ui/ResourceCombobox.vue';
import { labelCliente, labelMascota, searchCliente, searchMascota } from '../composables/entityLabels';
import type { Cliente, Mascota, Desparasitacion } from '../types';
import type { PaginatedMeta } from '../types/api';
import { useNotify } from '../composables/useNotify';
import { useAuthStore } from '../stores/auth';
import { fetchClientes, fetchMascotas, fetchDesparasitaciones, createDesparasitacion } from '../services/petCareResources';
import { ApiError } from '../services/apiClient';

const selectedClienteId = ref<number | null>(null);
const clientes = ref<Cliente[]>([]);
const mascotas = ref<Mascota[]>([]);
const desparasitaciones = ref<(Desparasitacion & { mascota?: Mascota })[]>([]);
const desparasitacionesMeta = ref<PaginatedMeta | null>(null);
const page = ref(1);
const busqueda = ref('');
const busquedaDebounced = ref('');
const loadingLista = ref(false);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

watch(busqueda, (v) => {
  if (debounceTimer) clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => {
    busquedaDebounced.value = v.trim();
    page.value = 1;
    void loadDesparasitacionesList();
  }, 400);
});

watch(page, () => {
  void loadDesparasitacionesList();
});

const formData = ref({
  id_mascota: null as number | null,
  tipo: 'Interna' as 'Interna' | 'Externa' | 'Ambas',
  producto: '',
  fecha_aplicacion: new Date().toISOString().split('T')[0],
  proxima_aplicacion: ''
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

const loadDesparasitacionesList = async () => {
  if (!authStore.isAuthenticated) return;
  loadingLista.value = true;
  try {
    const pr = await fetchDesparasitaciones({
      page: page.value,
      per_page: 15,
      q: busquedaDebounced.value || undefined
    });
    desparasitaciones.value = pr.data;
    desparasitacionesMeta.value = pr.meta;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  } finally {
    loadingLista.value = false;
  }
};

const load = async () => {
  await loadCatalogos();
  await loadDesparasitacionesList();
};

onMounted(() => {
  void load();
});

const mascotasDelCliente = computed(() => {
  if (!selectedClienteId.value) return [];
  return mascotas.value.filter((m) => m.id_cliente === selectedClienteId.value);
});

const desparasitacionesConInfo = computed(() => {
  return desparasitaciones.value.map((d) => ({
    ...d,
    mascota: d.mascota || mascotas.value.find((m) => m.id_mascota === d.id_mascota)
  }));
});

const submitForm = async () => {
  if (!selectedClienteId.value) return notify.warning('Selecciona un cliente.');
  if (!formData.value.id_mascota) return notify.warning('Selecciona una mascota.');
  if (!formData.value.producto.trim()) return notify.warning('Ingresa el producto de desparasitación.');
  if (!formData.value.fecha_aplicacion) return notify.warning('Ingresa la fecha de aplicación.');
  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');
  isSubmitting.value = true;
  try {
    await createDesparasitacion({
      id_mascota: formData.value.id_mascota,
      tipo: formData.value.tipo,
      producto: formData.value.producto,
      fecha_aplicacion: formData.value.fecha_aplicacion,
      proxima_aplicacion: formData.value.proxima_aplicacion || null,
      id_consulta: null
    });
    page.value = 1;
    await loadDesparasitacionesList();
    formData.value = {
      id_mascota: null,
      tipo: 'Interna',
      producto: '',
      fecha_aplicacion: new Date().toISOString().split('T')[0],
      proxima_aplicacion: ''
    };
    selectedClienteId.value = null;
    isModalOpen.value = false;
    notify.success('Desparasitación registrada con éxito.');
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
    <BModal v-model="isModalOpen" title="Registrar Desparasitación" no-footer centered>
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
          <label class="form-label text-muted mb-1">Tipo *</label>
          <select v-model="formData.tipo" class="form-select bg-light" required>
            <option value="Interna">Interna</option>
            <option value="Externa">Externa</option>
            <option value="Ambas">Ambas</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Producto / Marca *</label>
          <input v-model="formData.producto" type="text" class="form-control bg-light" placeholder="Ej. NexGard, Drontal" required />
        </div>
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Fecha Aplicación *</label>
            <input v-model="formData.fecha_aplicacion" type="date" class="form-control bg-light" required />
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Próxima Aplicación</label>
            <input v-model="formData.proxima_aplicacion" type="date" class="form-control bg-light" />
          </div>
        </div>
        <div class="d-flex justify-content-end pt-3 border-top">
          <button type="submit" class="btn btn-primary rounded-pill px-4" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
            Registrar Desparasitación
          </button>
        </div>
      </form>
    </BModal>

    <div class="col-12">
      <BaseCard title="Historial de Desparasitación" icon="bi-check-all" :noPadding="true">
        <template #header-actions>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <input
              v-model="busqueda"
              type="search"
              class="form-control form-control-sm rounded-pill"
              style="min-width: 180px; max-width: 260px"
              placeholder="Buscar producto o mascota…"
              aria-label="Buscar en desparasitaciones"
            />
            <button class="btn btn-sm btn-primary rounded-pill px-3" @click="isModalOpen = true">
              <i class="bi bi-plus-lg me-1"></i> Nueva Desparasitación
            </button>
          </div>
        </template>
        <PaginationBar
          v-if="desparasitacionesMeta"
          :meta="desparasitacionesMeta"
          :disabled="loadingLista"
          @update:page="page = $event"
        />
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
              <tr>
                <th class="ps-4 text-muted border-bottom-0">Mascota</th>
                <th class="text-muted border-bottom-0">Tipo</th>
                <th class="text-muted border-bottom-0">Producto</th>
                <th class="text-muted border-bottom-0">Fecha</th>
                <th class="text-muted border-bottom-0">Próxima</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="desparasitaciones.length === 0">
                <td colspan="5" class="text-center py-4 text-muted">No hay registros de desparasitación.</td>
              </tr>
              <tr v-for="d in desparasitacionesConInfo" :key="d.id_desparasitacion">
                <td class="ps-4">
                  <div class="fw-bold">{{ d.mascota?.nombre || 'Desconocida' }}</div>
                </td>
                <td>{{ d.tipo }}</td>
                <td>{{ d.producto }}</td>
                <td>{{ formatDate(d.fecha_aplicacion) }}</td>
                <td>
                  <span
                    v-if="d.proxima_aplicacion"
                    class="badge bg-info bg-opacity-10 text-dark fw-normal border border-info border-opacity-25"
                  >
                    {{ formatDate(d.proxima_aplicacion) }}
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
