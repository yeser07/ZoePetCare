<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import PaginationBar from '../components/ui/PaginationBar.vue';
import ResourceCombobox from '../components/ui/ResourceCombobox.vue';
import { labelEspecie, searchEspecie } from '../composables/entityLabels';
import type { Especie, Raza } from '../types';
import type { PaginatedMeta } from '../types/api';
import { useNotify } from '../composables/useNotify';
import { confirmDelete } from '../composables/useConfirmDelete';
import { useAuthStore } from '../stores/auth';
import {
  fetchEspeciesLookup,
  fetchRazasPaged,
  createRaza,
  updateRaza,
  deleteRaza
} from '../services/petCareResources';
import { ApiError } from '../services/apiClient';

const razas = ref<(Raza & { especie?: Especie })[]>([]);
const razasMeta = ref<PaginatedMeta | null>(null);
const especiesOptions = ref<Especie[]>([]);
const page = ref(1);
const busqueda = ref('');
const busquedaDebounced = ref('');
const loading = ref(false);
const isModalOpen = ref(false);
const isEditOpen = ref(false);
const isSubmitting = ref(false);
const selectedEspecieId = ref<number | null>(null);
const razaNombre = ref('');
const editId = ref<number | null>(null);
const editEspecieId = ref<number | null>(null);
const editNombre = ref('');
let debTimer: ReturnType<typeof setTimeout> | null = null;

const notify = useNotify();
const authStore = useAuthStore();

watch(busqueda, (v) => {
  if (debTimer) clearTimeout(debTimer);
  debTimer = setTimeout(() => {
    busquedaDebounced.value = v.trim();
    page.value = 1;
    void load();
  }, 400);
});

watch(page, () => {
  void load();
});

const loadEspecies = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    especiesOptions.value = await fetchEspeciesLookup({ limit: 100 });
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

const load = async () => {
  if (!authStore.isAuthenticated) return;
  loading.value = true;
  try {
    const pr = await fetchRazasPaged({
      page: page.value,
      per_page: 15,
      q: busquedaDebounced.value || undefined
    });
    razas.value = pr.data;
    razasMeta.value = pr.meta;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  void loadEspecies();
  void load();
});

const openCreate = () => {
  selectedEspecieId.value = null;
  razaNombre.value = '';
  isModalOpen.value = true;
};

const openEdit = (r: Raza & { especie?: Especie }) => {
  editId.value = r.id_raza;
  editEspecieId.value = r.id_especie;
  editNombre.value = r.nombre_raza;
  isEditOpen.value = true;
};

const getEspecieName = (id: number) => {
  return especiesOptions.value.find((e) => e.id_especie === id)?.nombre_especie ?? razas.value.find((r) => r.id_especie === id)?.especie?.nombre_especie ?? 'Desconocida';
};

const submitCreate = async () => {
  if (!selectedEspecieId.value || !razaNombre.value.trim() || !authStore.isAuthenticated) return;
  isSubmitting.value = true;
  try {
    await createRaza({
      id_especie: selectedEspecieId.value,
      nombre_raza: razaNombre.value.trim()
    });
    selectedEspecieId.value = null;
    razaNombre.value = '';
    isModalOpen.value = false;
    page.value = 1;
    await load();
    notify.success('Raza creada.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo crear.');
  } finally {
    isSubmitting.value = false;
  }
};

const submitEdit = async () => {
  if (!editId.value || !editEspecieId.value || !editNombre.value.trim() || !authStore.isAuthenticated) return;
  isSubmitting.value = true;
  try {
    await updateRaza(editId.value, {
      id_especie: editEspecieId.value,
      nombre_raza: editNombre.value.trim()
    });
    isEditOpen.value = false;
    await load();
    notify.success('Raza actualizada.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo actualizar.');
  } finally {
    isSubmitting.value = false;
  }
};

const eliminar = async (r: Raza) => {
  const ok = await confirmDelete({
    title: 'Eliminar raza',
    text: `¿Eliminar "${r.nombre_raza}"?`
  });
  if (!ok || !authStore.isAuthenticated) return;
  try {
    await deleteRaza(r.id_raza);
    await load();
    notify.success('Raza eliminada.');
  } catch (err) {
    notify.error(err instanceof ApiError ? err.message : 'No se pudo eliminar.');
  }
};

</script>

<template>
  <div class="row g-4">
    <BModal
      v-model="isModalOpen"
      title="Nueva raza"
      size="sm"
      no-footer
      centered
      @hide="selectedEspecieId = null; razaNombre = ''"
    >
      <form novalidate @submit.prevent="submitCreate">
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Especie *</label>
          <ResourceCombobox
            v-model="selectedEspecieId"
            :items="especiesOptions"
            :get-value="(e) => e.id_especie"
            :get-label="labelEspecie"
            :get-search-text="searchEspecie"
            placeholder="Buscar especie…"
            empty-text="Seleccionar especie"
          />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Nombre raza *</label>
          <input v-model="razaNombre" type="text" class="form-control" placeholder="Ej. Pastor Alemán" required />
        </div>
        <div class="d-flex justify-content-end">
          <button type="submit" class="btn btn-primary" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
            Crear
          </button>
        </div>
      </form>
    </BModal>

    <BModal v-model="isEditOpen" title="Editar raza" size="sm" no-footer centered @hide="editId = null">
      <form novalidate @submit.prevent="submitEdit">
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Especie *</label>
          <ResourceCombobox
            v-model="editEspecieId"
            :items="especiesOptions"
            :get-value="(e) => e.id_especie"
            :get-label="labelEspecie"
            :get-search-text="searchEspecie"
            placeholder="Buscar especie…"
            empty-text="Seleccionar especie"
          />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Nombre raza *</label>
          <input v-model="editNombre" type="text" class="form-control" required />
        </div>
        <div class="d-flex justify-content-end">
          <button type="submit" class="btn btn-primary" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
            Guardar
          </button>
        </div>
      </form>
    </BModal>

    <div class="col-12">
      <BaseCard title="Razas" icon="bi-bookmark">
        <template #header-actions>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <input
              v-model="busqueda"
              type="search"
              class="form-control form-control-sm"
              style="min-width: 160px"
              placeholder="Buscar raza…"
            />
            <button class="btn btn-sm btn-primary rounded-pill px-3" @click="openCreate">
              <i class="bi bi-plus-lg me-1"></i> Nueva
            </button>
          </div>
        </template>
        <PaginationBar v-if="razasMeta" :meta="razasMeta" :disabled="loading" @update:page="page = $event" />
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead class="bg-light">
              <tr>
                <th class="ps-3 text-muted">Especie</th>
                <th class="text-muted">Raza</th>
                <th class="text-muted text-end pe-3">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="razas.length === 0">
                <td colspan="3" class="text-center text-muted py-4">Sin resultados.</td>
              </tr>
              <tr v-for="r in razas" :key="r.id_raza">
                <td class="ps-3">
                  <span class="badge bg-light text-dark border">{{ getEspecieName(r.id_especie) }}</span>
                </td>
                <td class="fw-semibold">{{ r.nombre_raza }}</td>
                <td class="text-end pe-3">
                  <button class="btn btn-sm btn-outline-secondary me-1" title="Editar" @click="openEdit(r)">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button class="btn btn-sm btn-outline-danger" title="Eliminar" @click="eliminar(r)">
                    <i class="bi bi-trash"></i>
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
