<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import { useNotify } from '../composables/useNotify';
import { confirmDelete } from '../composables/useConfirmDelete';
import { useAuthStore } from '../stores/auth';
import { createUsuario, getUsuarios, updateUsuario, deleteUsuario, type UsuarioApi } from '../services/usuariosService';
import { fetchRoles } from '../services/petCareResources';
import type { RolApi } from '../types';
import { ApiError } from '../services/apiClient';

const formData = ref({
  nombre: '',
  apellido: '',
  correo: '',
  password: '',
  id_rol: 1
});

const editForm = ref({
  id: null as number | null,
  nombre: '',
  apellido: '',
  correo: '',
  password: '',
  id_rol: 1,
  activo: true
});

const isSubmitting = ref(false);
const isModalOpen = ref(false);
const isEditOpen = ref(false);
const notify = useNotify();
const authStore = useAuthStore();
const usuariosData = ref<UsuarioApi[]>([]);
const roles = ref<RolApi[]>([]);

const loadUsuarios = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    const [u, r] = await Promise.all([getUsuarios(), fetchRoles()]);
    usuariosData.value = u;
    roles.value = r;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
    usuariosData.value = [];
  }
};

onMounted(() => {
  void loadUsuarios();
});

const submitForm = async () => {
  if (!formData.value.nombre.trim()) return notify.warning('Ingresa el nombre del usuario.');
  if (!formData.value.apellido.trim()) return notify.warning('Ingresa el apellido del usuario.');
  if (!formData.value.correo.trim()) return notify.warning('Ingresa el correo electrónico.');
  if (!formData.value.password.trim()) return notify.warning('Ingresa la contraseña.');
  isSubmitting.value = true;

  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');
  try {
    const created = await createUsuario(formData.value);
    usuariosData.value = [...usuariosData.value, created];
    isModalOpen.value = false;
    formData.value = { nombre: '', apellido: '', correo: '', password: '', id_rol: 1 };
    notify.success('Usuario del sistema guardado.');
  } catch (error) {
    const msg = error instanceof ApiError ? error.message : 'No se pudo guardar el usuario.';
    notify.error(msg);
  } finally {
    isSubmitting.value = false;
  }
};

const openEdit = (u: UsuarioApi) => {
  editForm.value = {
    id: u.id_usuario,
    nombre: u.nombre,
    apellido: u.apellido,
    correo: u.correo,
    password: '',
    id_rol: u.id_rol,
    activo: u.activo !== false
  };
  isEditOpen.value = true;
};

const submitEdit = async () => {
  if (!editForm.value.id || !authStore.isAuthenticated) return;
  if (!editForm.value.nombre.trim() || !editForm.value.apellido.trim() || !editForm.value.correo.trim()) {
    return notify.warning('Nombre, apellido y correo son obligatorios.');
  }
  isSubmitting.value = true;
  try {
    const payload: Parameters<typeof updateUsuario>[1] = {
      nombre: editForm.value.nombre,
      apellido: editForm.value.apellido,
      correo: editForm.value.correo,
      id_rol: editForm.value.id_rol,
      activo: editForm.value.activo
    };
    if (editForm.value.password.trim()) {
      payload.password = editForm.value.password;
    }
    const updated = await updateUsuario(editForm.value.id, payload);
    usuariosData.value = usuariosData.value.map((x) => (x.id_usuario === updated.id_usuario ? updated : x));
    isEditOpen.value = false;
    notify.success('Usuario actualizado.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo actualizar.');
  } finally {
    isSubmitting.value = false;
  }
};

const onDelete = async (u: UsuarioApi) => {
  if (!authStore.isAuthenticated) return;
  if (u.id_usuario === authStore.user?.id_usuario) {
    return notify.warning('No puedes eliminar tu propio usuario.');
  }
  const ok = await confirmDelete({
    title: '¿Eliminar usuario?',
    text: `Se eliminará a ${u.nombre} ${u.apellido}. Confirma para proceder o cancela para no eliminar.`
  });
  if (!ok) return;
  try {
    await deleteUsuario(u.id_usuario);
    usuariosData.value = usuariosData.value.filter((x) => x.id_usuario !== u.id_usuario);
    notify.success('Usuario eliminado.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo eliminar.');
  }
};

const getRoleName = (id_rol: number) => {
  return roles.value.find((r) => r.id_rol === id_rol)?.nombre_rol || 'N/A';
};
</script>

<template>
  <div class="row g-4">
    <BModal v-model="isModalOpen" title="Crear Nuevo Usuario" no-footer centered>
      <form novalidate @submit.prevent="submitForm">
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Nombre *</label>
          <input v-model="formData.nombre" type="text" class="form-control bg-light" required />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Apellido *</label>
          <input v-model="formData.apellido" type="text" class="form-control bg-light" required />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Correo Electrónico *</label>
          <input v-model="formData.correo" type="email" class="form-control bg-light" required />
        </div>
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Contraseña *</label>
            <input v-model="formData.password" type="password" class="form-control bg-light" required />
          </div>
          <div class="col-md-6">
            <label class="form-label text-muted mb-1">Rol de Acceso</label>
            <select v-model.number="formData.id_rol" class="form-select bg-light">
              <option v-for="rol in roles" :key="rol.id_rol" :value="rol.id_rol">{{ rol.nombre_rol }}</option>
            </select>
          </div>
        </div>
        <div class="d-flex justify-content-end pt-3 border-top">
          <button type="submit" class="btn btn-primary rounded-pill px-4" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
            Crear Usuario
          </button>
        </div>
      </form>
    </BModal>

    <BModal v-model="isEditOpen" title="Editar Usuario" no-footer centered>
      <form v-if="editForm.id" novalidate @submit.prevent="submitEdit">
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Nombre *</label>
          <input v-model="editForm.nombre" type="text" class="form-control bg-light" required />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Apellido *</label>
          <input v-model="editForm.apellido" type="text" class="form-control bg-light" required />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Correo *</label>
          <input v-model="editForm.correo" type="email" class="form-control bg-light" required />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Nueva contraseña (opcional)</label>
          <input v-model="editForm.password" type="password" class="form-control bg-light" placeholder="Dejar vacío para no cambiar" autocomplete="new-password" />
        </div>
        <div class="mb-3">
          <label class="form-label text-muted mb-1">Rol</label>
          <select v-model.number="editForm.id_rol" class="form-select bg-light">
            <option v-for="rol in roles" :key="rol.id_rol" :value="rol.id_rol">{{ rol.nombre_rol }}</option>
          </select>
        </div>
        <div class="form-check mb-4">
          <input id="usrActivo" v-model="editForm.activo" class="form-check-input" type="checkbox" />
          <label class="form-check-label" for="usrActivo">Activo (puede iniciar sesión)</label>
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
      <BaseCard title="Usuarios del Sistema" icon="bi-key" :noPadding="true">
        <template #header-actions>
          <button class="btn btn-sm btn-primary rounded-pill px-3" @click="isModalOpen = true">
            <i class="bi bi-plus-lg me-1"></i> Nuevo Usuario
          </button>
        </template>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
              <tr>
                <th class="ps-4 text-muted border-bottom-0">Nombre / Correo</th>
                <th class="text-muted border-bottom-0">Rol</th>
                <th class="text-muted border-bottom-0">Estado</th>
                <th class="text-muted border-bottom-0 text-end pe-4">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="u in usuariosData" :key="u.id_usuario">
                <td class="ps-4">
                  <h6 class="mb-0 fw-bold">{{ u.nombre }} {{ u.apellido }}</h6>
                  <small class="text-muted">{{ u.correo }}</small>
                </td>
                <td>
                  <span class="badge border border-primary text-primary fw-normal bg-light">
                    {{ getRoleName(u.id_rol) }}
                  </span>
                </td>
                <td>
                  <span
                    class="badge rounded-pill"
                    :class="u.activo !== false ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-secondary'"
                  >
                    {{ u.activo !== false ? 'Activo' : 'Inactivo' }}
                  </span>
                </td>
                <td class="text-end pe-4">
                  <button type="button" class="btn btn-sm btn-outline-primary me-1" @click="openEdit(u)">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-danger border-0"
                    :disabled="u.id_usuario === authStore.user?.id_usuario"
                    @click="onDelete(u)"
                  >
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
