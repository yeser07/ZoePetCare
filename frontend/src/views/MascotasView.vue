<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import PaginationBar from '../components/ui/PaginationBar.vue';
import ResourceCombobox from '../components/ui/ResourceCombobox.vue';
import { labelCliente, labelClienteConTelefono, searchCliente } from '../composables/entityLabels';
import type { Cliente, Especie, Raza, MascotaWithRelations } from '../types';
import type { PaginatedMeta } from '../types/api';
import { useToast } from '../composables/useToast';
import { useNotify } from '../composables/useNotify';
import { confirmDelete } from '../composables/useConfirmDelete';
import { useAuthStore } from '../stores/auth';
import {
  fetchClientes,
  fetchEspeciesLookup,
  fetchRazasLookup,
  fetchMascotasPaged,
  createMascota,
  updateMascota,
  deleteMascota
} from '../services/petCareResources';
import { ApiError } from '../services/apiClient';

const isSubmitting = ref(false);
const isModalOpen = ref(false);
const isEditOpen = ref(false);
const { addToast } = useToast();
const notify = useNotify();
const authStore = useAuthStore();

const clientes = ref<Cliente[]>([]);
const especies = ref<Especie[]>([]);
const razasForCreate = ref<Raza[]>([]);
const razasForEdit = ref<Raza[]>([]);
const mascotas = ref<MascotaWithRelations[]>([]);
const mascotasMeta = ref<PaginatedMeta | null>(null);
const page = ref(1);
const busqueda = ref('');
const busquedaDebounced = ref('');
const loadingMascotas = ref(false);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

watch(busqueda, (v) => {
  if (debounceTimer) clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => {
    busquedaDebounced.value = v.trim();
    page.value = 1;
    void loadMascotas();
  }, 400);
});

watch(page, () => {
  void loadMascotas();
});

const formData = ref({
  id_cliente: null as null | number,
  id_especie: null as null | number,
  id_raza: null as null | number,
  nombre: '',
  fecha_nacimiento: '',
  sexo: 'M' as 'M' | 'F'
});

const editForm = ref({
  id_mascota: null as null | number,
  id_cliente: null as null | number,
  id_especie: null as null | number,
  id_raza: null as null | number,
  nombre: '',
  fecha_nacimiento: '',
  sexo: 'M' as 'M' | 'F',
  activo: true
});

const razasDisponibles = computed(() => razasForCreate.value);
const razasDisponiblesEdit = computed(() => razasForEdit.value);

const loadMascotas = async () => {
  if (!authStore.isAuthenticated) return;
  loadingMascotas.value = true;
  try {
    const pr = await fetchMascotasPaged({
      page: page.value,
      per_page: 12,
      q: busquedaDebounced.value || undefined
    });
    mascotas.value = pr.data;
    mascotasMeta.value = pr.meta;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  } finally {
    loadingMascotas.value = false;
  }
};

const loadCatalogos = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    const [c, e] = await Promise.all([
      fetchClientes({ soloActivos: true }),
      fetchEspeciesLookup({ limit: 100 })
    ]);
    clientes.value = c;
    especies.value = e;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

const loadRazasForCreate = async (idEspecie: number) => {
  if (!authStore.isAuthenticated) return;
  try {
    razasForCreate.value = await fetchRazasLookup({ id_especie: idEspecie, limit: 100 });
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

const loadRazasForEdit = async (idEspecie: number) => {
  if (!authStore.isAuthenticated) return;
  try {
    razasForEdit.value = await fetchRazasLookup({ id_especie: idEspecie, limit: 100 });
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

const loadAll = async () => {
  await Promise.all([loadMascotas(), loadCatalogos()]);
};

onMounted(() => {
  void loadAll();
});

watch(
  () => formData.value.id_especie,
  (idEsp) => {
    formData.value.id_raza = null;
    if (idEsp) void loadRazasForCreate(idEsp);
    else razasForCreate.value = [];
  }
);

watch(
  () => editForm.value.id_especie,
  (idEsp) => {
    editForm.value.id_raza = null;
    if (idEsp) void loadRazasForEdit(idEsp);
    else razasForEdit.value = [];
  }
);

const onEspecieChange = () => {
  formData.value.id_raza = null;
};

const submitForm = async () => {
  if (!formData.value.id_cliente) return notify.warning('Selecciona el cliente dueño.');
  if (!formData.value.nombre.trim()) return notify.warning('Ingresa el nombre de la mascota.');
  if (!formData.value.id_especie) return notify.warning('Selecciona la especie.');
  if (!formData.value.id_raza) return notify.warning('Selecciona la raza.');
  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');

  isSubmitting.value = true;
  try {
    await createMascota({
      id_cliente: formData.value.id_cliente,
      id_especie: formData.value.id_especie,
      id_raza: formData.value.id_raza,
      nombre: formData.value.nombre,
      sexo: formData.value.sexo,
      fecha_nacimiento: formData.value.fecha_nacimiento || undefined
    });
    isModalOpen.value = false;
    page.value = 1;
    await loadMascotas();
    addToast('Mascota registrada exitosamente en el sistema.', 'success');
    resetForm();
  } catch (e) {
    const msg = e instanceof ApiError ? e.message : 'No se pudo registrar la mascota.';
    notify.error(msg);
  } finally {
    isSubmitting.value = false;
  }
};

const resetForm = () => {
  formData.value = { id_cliente: null, id_especie: null, id_raza: null, nombre: '', fecha_nacimiento: '', sexo: 'M' };
};

const getClienteName = (id: number) => {
  const c = clientes.value.find((x) => x.id_cliente === id);
  return c ? `${c.nombre} ${c.apellido}` : 'Desconocido';
};

const getEspecieName = (id: number) => especies.value.find((e) => e.id_especie === id)?.nombre_especie;

const fmtDate = (v: string | null | undefined) => {
  if (!v) return '';
  return String(v).slice(0, 10);
};

const openEdit = (m: MascotaWithRelations) => {
  editForm.value = {
    id_mascota: m.id_mascota,
    id_cliente: m.id_cliente,
    id_especie: m.id_especie,
    id_raza: m.id_raza,
    nombre: m.nombre,
    fecha_nacimiento: fmtDate(m.fecha_nacimiento),
    sexo: m.sexo,
    activo: m.activo !== false
  };
  isEditOpen.value = true;
};

const submitEdit = async () => {
  if (!editForm.value.id_mascota || !authStore.isAuthenticated) return;
  if (!editForm.value.id_cliente || !editForm.value.id_especie || !editForm.value.id_raza) {
    return notify.warning('Completa dueño, especie y raza.');
  }
  if (!editForm.value.nombre.trim()) return notify.warning('Nombre obligatorio.');
  isSubmitting.value = true;
  try {
    const { mascota } = await updateMascota(editForm.value.id_mascota, {
      id_cliente: editForm.value.id_cliente,
      id_especie: editForm.value.id_especie,
      id_raza: editForm.value.id_raza,
      nombre: editForm.value.nombre,
      sexo: editForm.value.sexo,
      fecha_nacimiento: editForm.value.fecha_nacimiento || null,
      activo: editForm.value.activo
    });
    mascotas.value = mascotas.value.map((x) => (x.id_mascota === mascota.id_mascota ? mascota : x));
    isEditOpen.value = false;
    addToast('Mascota actualizada.', 'success');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo actualizar.');
  } finally {
    isSubmitting.value = false;
  }
};

const onDelete = async (m: MascotaWithRelations) => {
  if (!authStore.isAuthenticated) return;
  const ok = await confirmDelete({
    title: '¿Eliminar mascota?',
    text: `Se eliminará a ${m.nombre}. Confirma para proceder o cancela para no eliminar.`
  });
  if (!ok) return;
  try {
    await deleteMascota(m.id_mascota);
    addToast('Mascota eliminada.', 'success');
    await loadMascotas();
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo eliminar.');
  }
};
</script>

<template>
  <div>
    <BModal v-model="isModalOpen" title="Registrar Nueva Mascota" no-footer centered>
      <form novalidate @submit.prevent="submitForm">
        <div class="mb-3">
          <label class="form-label text-muted fw-semibold mb-1">Dueño (Cliente) *</label>
          <ResourceCombobox
            v-model="formData.id_cliente"
            :items="clientes"
            :get-value="(c) => c.id_cliente"
            :get-label="labelClienteConTelefono"
            :get-search-text="searchCliente"
            empty-text="Selecciona un cliente…"
          />
        </div>

        <div class="mb-3">
          <label class="form-label text-muted fw-semibold mb-1">Nombre de la Mascota *</label>
          <input v-model="formData.nombre" type="text" class="form-control bg-light" placeholder="Ej. Firulais" required />
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label text-muted fw-semibold mb-1">Especie *</label>
            <select v-model="formData.id_especie" @change="onEspecieChange" class="form-select bg-light" required>
              <option :value="null" disabled>Seleccionar</option>
              <option v-for="e in especies" :key="e.id_especie" :value="e.id_especie">
                {{ e.nombre_especie }}
              </option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted fw-semibold mb-1">Raza *</label>
            <select v-model="formData.id_raza" class="form-select bg-light" :disabled="!formData.id_especie" required>
              <option :value="null" disabled>Primero especie</option>
              <option v-for="r in razasDisponibles" :key="r.id_raza" :value="r.id_raza">
                {{ r.nombre_raza }}
              </option>
            </select>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label text-muted fw-semibold mb-1">Sexo *</label>
            <div class="d-flex gap-3 mt-1">
              <div class="form-check">
                <input class="form-check-input" type="radio" value="M" id="sexM" v-model="formData.sexo" />
                <label class="form-check-label" for="sexM">Macho</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" value="F" id="sexF" v-model="formData.sexo" />
                <label class="form-check-label" for="sexF">Hembra</label>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted fw-semibold mb-1">Fecha Nacimiento</label>
            <input v-model="formData.fecha_nacimiento" type="date" class="form-control bg-light" />
          </div>
        </div>

        <div class="d-flex justify-content-end mt-4 pt-3 border-top">
          <button type="submit" class="btn btn-primary px-4 rounded-pill" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
            <i v-else class="bi bi-floppy me-2"></i> Registrar Mascota
          </button>
        </div>
      </form>
    </BModal>

    <BModal v-model="isEditOpen" title="Editar Mascota" no-footer centered size="lg">
      <form v-if="editForm.id_mascota" novalidate @submit.prevent="submitEdit">
        <div class="mb-3">
          <label class="form-label text-muted fw-semibold mb-1">Dueño *</label>
          <ResourceCombobox
            v-model="editForm.id_cliente"
            :items="clientes"
            :get-value="(c) => c.id_cliente"
            :get-label="labelCliente"
            :get-search-text="searchCliente"
            empty-text="Selecciona dueño…"
          />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted fw-semibold mb-1">Nombre *</label>
          <input v-model="editForm.nombre" type="text" class="form-control bg-light" required />
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label text-muted fw-semibold mb-1">Especie *</label>
            <select v-model="editForm.id_especie" class="form-select bg-light" required>
              <option :value="null" disabled>Seleccionar</option>
              <option v-for="e in especies" :key="e.id_especie" :value="e.id_especie">{{ e.nombre_especie }}</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted fw-semibold mb-1">Raza *</label>
            <select v-model="editForm.id_raza" class="form-select bg-light" :disabled="!editForm.id_especie" required>
              <option :value="null" disabled>Primero especie</option>
              <option v-for="r in razasDisponiblesEdit" :key="r.id_raza" :value="r.id_raza">{{ r.nombre_raza }}</option>
            </select>
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label text-muted fw-semibold mb-1">Sexo *</label>
            <select v-model="editForm.sexo" class="form-select bg-light">
              <option value="M">Macho</option>
              <option value="F">Hembra</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted fw-semibold mb-1">Fecha nacimiento</label>
            <input v-model="editForm.fecha_nacimiento" type="date" class="form-control bg-light" />
          </div>
        </div>
        <div class="form-check mb-4">
          <input id="mascActiva" v-model="editForm.activo" class="form-check-input" type="checkbox" />
          <label class="form-check-label" for="mascActiva">Activa en el sistema</label>
        </div>
        <div class="d-flex justify-content-end pt-3 border-top">
          <button type="submit" class="btn btn-primary px-4 rounded-pill" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
            Guardar cambios
          </button>
        </div>
      </form>
    </BModal>

    <div class="row mt-4">
      <div class="col-12">
        <BaseCard title="Directorio de Mascotas" icon="bi-journal-richtext" :noPadding="true">
          <template #header-actions>
            <div class="d-flex align-items-center gap-2">
              <button class="btn btn-sm btn-primary rounded-pill fw-semibold px-3" @click="isModalOpen = true">
                <i class="bi bi-plus-lg me-1"></i> Nueva Mascota
              </button>
              <div class="input-group input-group-sm" style="width: 250px;">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input
                  v-model="busqueda"
                  type="search"
                  class="form-control bg-light border-start-0 ps-0"
                  placeholder="Buscar mascota o dueño…"
                  autocomplete="off"
                />
              </div>
            </div>
          </template>

          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="bg-light">
                <tr>
                  <th class="ps-4 border-bottom-0 text-muted fw-semibold w-50">Mascota / Dueño</th>
                  <th class="border-bottom-0 text-muted fw-semibold">Clasificación</th>
                  <th class="border-bottom-0 text-muted fw-semibold">Estado</th>
                  <th class="border-bottom-0 text-muted fw-semibold text-end pe-4">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="mascotas.length === 0">
                  <td colspan="4" class="text-center py-4 text-muted">No hay registros.</td>
                </tr>
                <tr v-for="m in mascotas" :key="m.id_mascota">
                  <td class="ps-4">
                    <div class="d-flex align-items-center">
                      <div
                        class="bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-3"
                        :class="m.sexo === 'M' ? 'bg-primary text-primary' : 'bg-danger text-danger'"
                        style="width: 45px; height: 45px; font-size: 1.2rem;"
                      >
                        <i :class="m.sexo === 'M' ? 'bi-gender-male' : 'bi-gender-female'"></i>
                      </div>
                      <div>
                        <h6 class="mb-0 fw-bold text-dark">{{ m.nombre }}</h6>
                        <small class="text-muted">
                          <i class="bi bi-person me-1"></i>
                          {{ m.cliente ? `${m.cliente.nombre} ${m.cliente.apellido}` : getClienteName(m.id_cliente) }}
                        </small>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="badge bg-light text-dark border me-1">{{
                      m.especie?.nombre_especie || getEspecieName(m.id_especie)
                    }}</span>
                    <span v-if="m.raza" class="badge bg-light text-secondary border">{{ m.raza.nombre_raza }}</span>
                  </td>
                  <td>
                    <span
                      class="badge rounded-pill"
                      :class="m.activo !== false ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-secondary'"
                    >
                      {{ m.activo !== false ? 'Activa' : 'Inactiva' }}
                    </span>
                  </td>
                  <td class="text-end pe-4">
                    <RouterLink :to="{ name: 'expediente' }" class="btn btn-sm btn-outline-info rounded-pill px-3 me-2">
                      Expediente
                    </RouterLink>
                    <button type="button" class="btn btn-sm btn-outline-primary me-1" @click="openEdit(m)">
                      <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" @click="onDelete(m)">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <PaginationBar v-if="mascotasMeta" :meta="mascotasMeta" :disabled="loadingMascotas" @update:page="page = $event" />
        </BaseCard>
      </div>
    </div>
  </div>
</template>
