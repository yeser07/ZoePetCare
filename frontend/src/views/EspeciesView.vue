<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import PaginationBar from '../components/ui/PaginationBar.vue';
import type { Especie } from '../types';
import type { PaginatedMeta } from '../types/api';
import { useNotify } from '../composables/useNotify';
import { confirmDelete } from '../composables/useConfirmDelete';
import { useAuthStore } from '../stores/auth';
import {
  fetchEspeciesPaged,
  createEspecie,
  updateEspecie,
  deleteEspecie
} from '../services/petCareResources';
import { ApiError } from '../services/apiClient';

const especies = ref<Especie[]>([]);
const especiesMeta = ref<PaginatedMeta | null>(null);
const page = ref(1);
const busqueda = ref('');
const busquedaDebounced = ref('');
const loading = ref(false);
const isModalOpen = ref(false);
const isEditOpen = ref(false);
const isSubmitting = ref(false);
const especieNombre = ref('');
const editId = ref<number | null>(null);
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

const load = async () => {
  if (!authStore.isAuthenticated) return;
  loading.value = true;
  try {
    const pr = await fetchEspeciesPaged({
      page: page.value,
      per_page: 15,
      q: busquedaDebounced.value || undefined
    });
    especies.value = pr.data;
    especiesMeta.value = pr.meta;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  void load();
});

const openCreate = () => {
  especieNombre.value = '';
  isModalOpen.value = true;
};

const openEdit = (e: Especie) => {
  editId.value = e.id_especie;
  editNombre.value = e.nombre_especie;
  isEditOpen.value = true;
};

const submitCreate = async () => {
  if (!especieNombre.value.trim()) return;
  if (!authStore.isAuthenticated) return;
  isSubmitting.value = true;
  try {
    await createEspecie(especieNombre.value.trim());
    especieNombre.value = '';
    isModalOpen.value = false;
    page.value = 1;
    await load();
    notify.success('Especie creada.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo crear.');
  } finally {
    isSubmitting.value = false;
  }
};

const submitEdit = async () => {
  if (!editId.value || !editNombre.value.trim() || !authStore.isAuthenticated) return;
  isSubmitting.value = true;
  try {
    await updateEspecie(editId.value, {
      nombre_especie: editNombre.value.trim()
    });
    isEditOpen.value = false;
    await load();
    notify.success('Especie actualizada.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo actualizar.');
  } finally {
    isSubmitting.value = false;
  }
};

const eliminar = async (e: Especie) => {
  const ok = await confirmDelete({
    title: 'Eliminar especie',
    text: `¿Eliminar "${e.nombre_especie}"? No se puede deshacer si tiene razas asociadas.`
  });
  if (!ok || !authStore.isAuthenticated) return;
  try {
    await deleteEspecie(e.id_especie);
    await load();
    notify.success('Especie eliminada.');
  } catch (err) {
    notify.error(err instanceof ApiError ? err.message : 'No se pudo eliminar.');
  }
};
</script>

<template>
  <div class="row g-4">
    <BModal v-model="isModalOpen" title="Nueva especie" no-footer centered @hide="especieNombre = ''">
      <form novalidate @submit.prevent="submitCreate">
        <input v-model="especieNombre" type="text" class="form-control" placeholder="Nombre (ej. Ave)" required />
        <div class="d-flex justify-content-end mt-3">
          <button type="submit" class="btn btn-primary" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
            Crear
          </button>
        </div>
      </form>
    </BModal>

    <BModal v-model="isEditOpen" title="Editar especie" no-footer centered @hide="editId = null">
      <form novalidate @submit.prevent="submitEdit">
        <input v-model="editNombre" type="text" class="form-control" placeholder="Nombre" required />
        <div class="d-flex justify-content-end mt-3">
          <button type="submit" class="btn btn-primary" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-1"></span>
            Guardar
          </button>
        </div>
      </form>
    </BModal>

    <div class="col-12">
      <BaseCard title="Especies" icon="bi-tags">
        <template #header-actions>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <input
              v-model="busqueda"
              type="search"
              class="form-control form-control-sm"
              style="min-width: 160px"
              placeholder="Buscar…"
            />
            <button class="btn btn-sm btn-primary rounded-pill px-3" @click="openCreate">
              <i class="bi bi-plus-lg me-1"></i> Nueva
            </button>
          </div>
        </template>
        <PaginationBar v-if="especiesMeta" :meta="especiesMeta" :disabled="loading" @update:page="page = $event" />
        <ul class="list-group list-group-flush">
          <li v-if="especies.length === 0" class="list-group-item text-muted text-center small">Sin resultados.</li>
          <li
            v-for="e in especies"
            :key="e.id_especie"
            class="list-group-item d-flex justify-content-between align-items-center"
          >
            <span>{{ e.nombre_especie }}</span>
            <div class="d-flex gap-1 align-items-center">
              <span class="badge bg-light text-dark border">ID: {{ e.id_especie }}</span>
              <button class="btn btn-sm btn-outline-secondary" title="Editar" @click="openEdit(e)">
                <i class="bi bi-pencil"></i>
              </button>
              <button class="btn btn-sm btn-outline-danger" title="Eliminar" @click="eliminar(e)">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </li>
        </ul>
      </BaseCard>
    </div>
  </div>
</template>
