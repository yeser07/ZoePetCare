<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import PaginationBar from '../components/ui/PaginationBar.vue';
import type { Cliente } from '../types';
import type { PaginatedMeta } from '../types/api';
import { useNotify } from '../composables/useNotify';
import { confirmDelete } from '../composables/useConfirmDelete';
import { useAuthStore } from '../stores/auth';
import { fetchClientesPaged, createCliente, updateCliente, deleteCliente } from '../services/petCareResources';
import { ApiError } from '../services/apiClient';

const formData = ref({
  nombre: '',
  apellido: '',
  telefono: '',
  correo: '',
  direccion: ''
});

const editForm = ref({
  id: null as number | null,
  nombre: '',
  apellido: '',
  telefono: '',
  correo: '',
  direccion: '',
  activo: true
});

const isSubmitting = ref(false);
const isModalOpen = ref(false);
const isEditOpen = ref(false);
const notify = useNotify();
const authStore = useAuthStore();
const clientes = ref<Cliente[]>([]);
const page = ref(1);
const busqueda = ref('');
const busquedaDebounced = ref('');
const listMeta = ref<PaginatedMeta | null>(null);
const loadingList = ref(false);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;

watch(busqueda, (v) => {
  if (debounceTimer) clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => {
    busquedaDebounced.value = v.trim();
    page.value = 1;
    void loadClientes();
  }, 400);
});

const loadClientes = async () => {
  if (!authStore.isAuthenticated) return;
  loadingList.value = true;
  try {
    const r = await fetchClientesPaged({
      page: page.value,
      per_page: 12,
      q: busquedaDebounced.value || undefined
    });
    clientes.value = r.data;
    listMeta.value = r.meta;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  } finally {
    loadingList.value = false;
  }
};

watch(page, () => {
  void loadClientes();
});

onMounted(() => {
  void loadClientes();
});

const submitForm = async () => {
  if (!formData.value.nombre.trim()) return notify.warning('Ingresa el nombre del cliente.');
  if (!formData.value.apellido.trim()) return notify.warning('Ingresa el apellido del cliente.');
  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');
  isSubmitting.value = true;
  try {
    const { cliente } = await createCliente({ ...formData.value });
    clientes.value = [cliente, ...clientes.value];
    isModalOpen.value = false;
    formData.value = { nombre: '', apellido: '', telefono: '', correo: '', direccion: '' };
    notify.success('Cliente registrado con éxito.');
  } catch (e) {
    const msg = e instanceof ApiError ? e.message : 'No se pudo guardar el cliente.';
    notify.error(msg);
  } finally {
    isSubmitting.value = false;
  }
};

const openEdit = (c: Cliente) => {
  editForm.value = {
    id: c.id_cliente,
    nombre: c.nombre,
    apellido: c.apellido,
    telefono: c.telefono ?? '',
    correo: c.correo ?? '',
    direccion: c.direccion ?? '',
    activo: c.activo !== false
  };
  isEditOpen.value = true;
};

const submitEdit = async () => {
  if (!editForm.value.id || !authStore.isAuthenticated) return;
  if (!editForm.value.nombre.trim() || !editForm.value.apellido.trim()) {
    return notify.warning('Nombre y apellido son obligatorios.');
  }
  isSubmitting.value = true;
  try {
    const { cliente } = await updateCliente(editForm.value.id, {
      nombre: editForm.value.nombre,
      apellido: editForm.value.apellido,
      telefono: editForm.value.telefono || null,
      correo: editForm.value.correo || null,
      direccion: editForm.value.direccion || null,
      activo: editForm.value.activo
    });
    clientes.value = clientes.value.map((x) => (x.id_cliente === cliente.id_cliente ? cliente : x));
    isEditOpen.value = false;
    notify.success('Cliente actualizado.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo actualizar.');
  } finally {
    isSubmitting.value = false;
  }
};

const onDelete = async (c: Cliente) => {
  if (!authStore.isAuthenticated) return;
  const ok = await confirmDelete({
    title: '¿Eliminar cliente?',
    text: `Se eliminará a ${c.nombre} ${c.apellido}. Confirma para proceder o cancela para no eliminar.`
  });
  if (!ok) return;
  try {
    await deleteCliente(c.id_cliente);
    notify.success('Cliente eliminado.');
    await loadClientes();
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo eliminar.');
  }
};
</script>

<template>
  <div class="row g-4">
    <BModal v-model="isModalOpen" title="Registrar Cliente" no-footer centered>
      <form novalidate @submit.prevent="submitForm">
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Nombre *</label>
            <input v-model="formData.nombre" type="text" class="form-control bg-light" required />
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Apellido *</label>
            <input v-model="formData.apellido" type="text" class="form-control bg-light" required />
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Teléfono</label>
            <input v-model="formData.telefono" type="text" class="form-control bg-light" placeholder="Ej. 555-1234" />
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Correo Electrónico</label>
            <input v-model="formData.correo" type="email" class="form-control bg-light" placeholder="correo@ejemplo.com" />
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label text-muted mb-1">Dirección</label>
          <textarea v-model="formData.direccion" class="form-control bg-light" rows="2"></textarea>
        </div>
        <div class="d-flex justify-content-end pt-3 border-top">
          <button type="submit" class="btn btn-primary rounded-pill px-4" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
            Guardar Cliente
          </button>
        </div>
      </form>
    </BModal>

    <BModal v-model="isEditOpen" title="Editar Cliente" no-footer centered>
      <form v-if="editForm.id" novalidate @submit.prevent="submitEdit">
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Nombre *</label>
            <input v-model="editForm.nombre" type="text" class="form-control bg-light" required />
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Apellido *</label>
            <input v-model="editForm.apellido" type="text" class="form-control bg-light" required />
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Teléfono</label>
            <input v-model="editForm.telefono" type="text" class="form-control bg-light" />
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Correo</label>
            <input v-model="editForm.correo" type="email" class="form-control bg-light" />
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Dirección</label>
          <textarea v-model="editForm.direccion" class="form-control bg-light" rows="2"></textarea>
        </div>
        <div class="form-check mb-4">
          <input id="cliActivo" v-model="editForm.activo" class="form-check-input" type="checkbox" />
          <label class="form-check-label" for="cliActivo">Activo en el sistema</label>
        </div>
        <div class="d-flex justify-content-end pt-3 border-top">
          <button type="submit" class="btn btn-primary rounded-pill px-4" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
            Guardar cambios
          </button>
        </div>
      </form>
    </BModal>

    <div class="col-12">
      <BaseCard title="Directorio de Clientes" icon="bi-people" :noPadding="true">
        <template #header-actions>
          <button class="btn btn-sm btn-primary rounded-pill px-3" @click="isModalOpen = true">
            <i class="bi bi-plus-lg me-1"></i> Nuevo Cliente
          </button>
        </template>
        <div class="px-3 pt-3 pb-2">
          <div class="input-group input-group-sm" style="max-width: 320px">
            <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
            <input
              v-model="busqueda"
              type="search"
              class="form-control bg-light border-start-0"
              placeholder="Buscar por nombre, teléfono, correo…"
              autocomplete="off"
            />
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
              <tr>
                <th class="ps-4 text-muted border-bottom-0">Nombre</th>
                <th class="text-muted border-bottom-0">Contacto</th>
                <th class="text-muted border-bottom-0">Dirección</th>
                <th class="text-muted border-bottom-0">Estado</th>
                <th class="text-muted border-bottom-0 text-end pe-4">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="clientes.length === 0">
                <td colspan="5" class="text-center py-4 text-muted">No hay clientes.</td>
              </tr>
              <tr v-for="c in clientes" :key="c.id_cliente">
                <td class="ps-4">
                  <div class="d-flex align-items-center">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px; font-weight: bold;">
                      {{ c.nombre.charAt(0) }}
                    </div>
                    <div>
                      <h6 class="mb-0 fw-bold">{{ c.nombre }} {{ c.apellido }}</h6>
                      <small class="text-muted">ID: {{ c.id_cliente }}</small>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="small"><i class="bi bi-telephone me-1"></i> {{ c.telefono || 'N/A' }}</div>
                  <div class="small"><i class="bi bi-envelope me-1"></i> {{ c.correo || 'N/A' }}</div>
                </td>
                <td><small class="text-truncate d-inline-block" style="max-width: 150px;">{{ c.direccion || 'N/A' }}</small></td>
                <td>
                  <span
                    class="badge rounded-pill"
                    :class="c.activo !== false ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-secondary'"
                  >
                    {{ c.activo !== false ? 'Activo' : 'Inactivo' }}
                  </span>
                </td>
                <td class="text-end pe-4">
                  <button type="button" class="btn btn-sm btn-outline-primary me-1" title="Editar" @click="openEdit(c)">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-danger" title="Eliminar" @click="onDelete(c)">
                    <i class="bi bi-trash"></i>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <PaginationBar v-if="listMeta" :meta="listMeta" :disabled="loadingList" @update:page="page = $event" />
      </BaseCard>
    </div>
  </div>
</template>
