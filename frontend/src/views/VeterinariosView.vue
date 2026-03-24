<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import type { Veterinario } from '../types';
import { useNotify } from '../composables/useNotify';
import { confirmDelete } from '../composables/useConfirmDelete';
import { useAuthStore } from '../stores/auth';
import { fetchVeterinarios, createVeterinario, updateVeterinario, deleteVeterinario } from '../services/petCareResources';
import { ApiError } from '../services/apiClient';

const formData = ref({
  nombre: '',
  apellido: '',
  numero_licencia: ''
});

const editForm = ref({
  id: null as number | null,
  nombre: '',
  apellido: '',
  numero_licencia: '',
  activo: true
});

const isSubmitting = ref(false);
const isModalOpen = ref(false);
const isEditOpen = ref(false);
const notify = useNotify();
const authStore = useAuthStore();
const veterinarios = ref<Veterinario[]>([]);

const load = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    veterinarios.value = await fetchVeterinarios();
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

onMounted(() => {
  void load();
});

const submitForm = async () => {
  if (!formData.value.nombre.trim()) return notify.warning('Ingresa el nombre del veterinario.');
  if (!formData.value.apellido.trim()) return notify.warning('Ingresa el apellido del veterinario.');
  if (!formData.value.numero_licencia.trim()) return notify.warning('Ingresa el número de licencia.');
  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');
  isSubmitting.value = true;
  try {
    const { veterinario } = await createVeterinario({ ...formData.value });
    veterinarios.value = [...veterinarios.value, veterinario].sort((a, b) => a.apellido.localeCompare(b.apellido));
    isModalOpen.value = false;
    formData.value = { nombre: '', apellido: '', numero_licencia: '' };
    notify.success('Veterinario registrado con éxito.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo registrar.');
  } finally {
    isSubmitting.value = false;
  }
};

const openEdit = (v: Veterinario) => {
  editForm.value = {
    id: v.id_veterinario,
    nombre: v.nombre,
    apellido: v.apellido,
    numero_licencia: v.numero_licencia ?? '',
    activo: v.activo !== false
  };
  isEditOpen.value = true;
};

const submitEdit = async () => {
  if (!editForm.value.id || !authStore.isAuthenticated) return;
  if (!editForm.value.nombre.trim() || !editForm.value.apellido.trim()) {
    return notify.warning('Nombre y apellido obligatorios.');
  }
  isSubmitting.value = true;
  try {
    const { veterinario } = await updateVeterinario(editForm.value.id, {
      nombre: editForm.value.nombre,
      apellido: editForm.value.apellido,
      numero_licencia: editForm.value.numero_licencia || null,
      activo: editForm.value.activo
    });
    veterinarios.value = veterinarios.value
      .map((x) => (x.id_veterinario === veterinario.id_veterinario ? veterinario : x))
      .sort((a, b) => a.apellido.localeCompare(b.apellido));
    isEditOpen.value = false;
    notify.success('Veterinario actualizado.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo actualizar.');
  } finally {
    isSubmitting.value = false;
  }
};

const onDelete = async (v: Veterinario) => {
  if (!authStore.isAuthenticated) return;
  const ok = await confirmDelete({
    title: '¿Eliminar veterinario?',
    text: `Se eliminará a Dr. ${v.nombre} ${v.apellido}. Confirma para proceder o cancela para no eliminar.`
  });
  if (!ok) return;
  try {
    await deleteVeterinario(v.id_veterinario);
    veterinarios.value = veterinarios.value.filter((x) => x.id_veterinario !== v.id_veterinario);
    notify.success('Veterinario eliminado.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo eliminar.');
  }
};
</script>

<template>
  <div class="row g-4">
    <BModal v-model="isModalOpen" title="Registrar Veterinario" no-footer centered>
      <form novalidate @submit.prevent="submitForm">
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Nombre *</label>
            <input v-model="formData.nombre" type="text" class="form-control bg-light" placeholder="Ej. Roberto" required />
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Apellido *</label>
            <input v-model="formData.apellido" type="text" class="form-control bg-light" placeholder="Ej. Sánchez" required />
          </div>
        </div>
        <div class="mb-4">
          <label class="form-label text-muted mb-1">Número de Licencia (Colegiado) *</label>
          <input v-model="formData.numero_licencia" type="text" class="form-control bg-light" placeholder="Ej. VET-123456" required />
        </div>
        <div class="d-flex justify-content-end pt-3 border-top">
          <button type="submit" class="btn btn-primary rounded-pill px-4" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
            Guardar Empleado
          </button>
        </div>
      </form>
    </BModal>

    <BModal v-model="isEditOpen" title="Editar Veterinario" no-footer centered>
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
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Número de licencia</label>
          <input v-model="editForm.numero_licencia" type="text" class="form-control bg-light" />
        </div>
        <div class="form-check mb-4">
          <input id="vetActivo" v-model="editForm.activo" class="form-check-input" type="checkbox" />
          <label class="form-check-label" for="vetActivo">Activo en el sistema</label>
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
      <BaseCard title="Directorio Médico" icon="bi-heart-pulse-fill" :noPadding="true">
        <template #header-actions>
          <button class="btn btn-sm btn-primary rounded-pill px-3" @click="isModalOpen = true">
            <i class="bi bi-plus-lg me-1"></i> Nuevo Veterinario
          </button>
        </template>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
              <tr>
                <th class="ps-4 text-muted border-bottom-0 w-50">Veterinario</th>
                <th class="text-muted border-bottom-0">ID Colegiado</th>
                <th class="text-muted border-bottom-0">Estado</th>
                <th class="text-muted border-bottom-0 text-end pe-4">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="veterinarios.length === 0">
                <td colspan="4" class="text-center py-4 text-muted">No hay veterinarios registrados.</td>
              </tr>
              <tr v-for="v in veterinarios" :key="v.id_veterinario">
                <td class="ps-4">
                  <div class="d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px; font-weight: bold;">
                      {{ v.nombre.charAt(0) }}
                    </div>
                    <div>
                      <h6 class="mb-0 fw-bold">Dr. {{ v.nombre }} {{ v.apellido }}</h6>
                      <small class="text-muted">ID: {{ v.id_veterinario }}</small>
                    </div>
                  </div>
                </td>
                <td><span class="badge bg-light text-dark border">{{ v.numero_licencia || '—' }}</span></td>
                <td>
                  <span
                    class="badge rounded-pill"
                    :class="v.activo !== false ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-secondary'"
                  >
                    {{ v.activo !== false ? 'Activo' : 'Inactivo' }}
                  </span>
                </td>
                <td class="text-end pe-4">
                  <button type="button" class="btn btn-sm btn-outline-primary me-1" @click="openEdit(v)">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-danger" @click="onDelete(v)">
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
