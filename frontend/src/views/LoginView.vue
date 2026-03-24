<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { getDefaultRouteByRole } from '../constants/roles';
import { ApiError } from '../services/apiClient';

const router = useRouter();
const authStore = useAuthStore();

const form = ref({
  correo: '',
  password: ''
});
const errorMsg = ref('');
const isSubmitting = ref(false);

const handleLogin = async () => {
  errorMsg.value = '';
  isSubmitting.value = true;

  try {
    const user = await authStore.loginWithCredentials(form.value.correo, form.value.password);
    await router.push({ name: getDefaultRouteByRole(user?.id_rol) });
  } catch (error) {
    if (error instanceof ApiError) {
      errorMsg.value = error.message || 'No se pudo iniciar sesión.';
    } else {
      errorMsg.value = 'Error inesperado al iniciar sesión.';
    }
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div class="d-flex align-items-center justify-content-center min-vh-100 bg-light px-3 position-relative overflow-hidden">
    <!-- SVG Decorators (Background) -->
    <div class="position-absolute top-0 start-0 w-100 h-50 bg-primary opacity-10" style="clip-path: polygon(0 0, 100% 0, 100% 10%, 0 80%);"></div>

    <div class="card shadow-lg border-0 rounded-4 z-1" style="width: 100%; max-width: 420px;">
      <div class="card-body p-5">
        
        <div class="text-center mb-4">
          <div class="d-inline-flex bg-primary bg-opacity-10 text-primary rounded-circle p-3 mb-3">
             <i class="bi bi-suit-heart-fill fs-3"></i>
          </div>
          <h2 class="fw-bold mb-1">Bienvenido</h2>
          <p class="text-muted small">Ingresa a Zoe Pet Care ERP</p>
        </div>

        <div v-if="errorMsg" class="alert alert-danger py-2 small border-0" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ errorMsg }}
        </div>
        <div class="alert alert-info py-2 small border-0" role="alert">
          Backend: usa <strong>admin@zoe.local / admin123</strong> o <strong>grooming@zoe.local / groom123</strong>
        </div>

        <form novalidate @submit.prevent="handleLogin">
          <div class="mb-3">
            <label class="form-label text-muted small fw-semibold">Correo Electrónico</label>
            <div class="input-group">
              <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
              <input v-model="form.correo" type="email" class="form-control bg-light border-start-0 ps-0" placeholder="admin@zoe.local" required>
            </div>
          </div>

          <div class="mb-4">
            <div class="d-flex justify-content-between">
              <label class="form-label text-muted small fw-semibold">Contraseña</label>
            </div>
            <div class="input-group">
              <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
              <input v-model="form.password" type="password" class="form-control bg-light border-start-0 ps-0" placeholder="••••••••" required>
            </div>
          </div>

          <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm" :disabled="isSubmitting">
            <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
            <span v-else>Iniciar Sesión</span>
          </button>
        </form>

        <div class="text-center mt-4">
          <a href="#" @click.prevent="router.push({ name: 'landing' })" class="text-decoration-none small text-secondary">
            <i class="bi bi-arrow-left me-1"></i> Volver a la página principal
          </a>
        </div>

      </div>
    </div>
  </div>
</template>
