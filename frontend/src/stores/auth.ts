import { defineStore } from 'pinia';
import { ref } from 'vue';
import type { AuthUser } from '../types/api';
import { loginRequest, logoutRequest, meRequest } from '../services/authService';
import { ApiError } from '../services/apiClient';

const normalizeUser = (raw: AuthUser): AuthUser => {
  const activo = raw.activo ?? raw.estado ?? true;
  return {
    ...raw,
    id_usuario: raw.id_usuario ?? raw.id,
    nombre: raw.nombre ?? raw.name,
    activo,
    estado: activo,
  };
};

export const useAuthStore = defineStore('auth', () => {
  const isAuthenticated = ref(false);
  const user = ref<AuthUser | null>(null);

  const setSession = (userData: AuthUser) => {
    isAuthenticated.value = true;
    user.value = normalizeUser(userData);
  };

  const loginWithCredentials = async (correo: string, password: string) => {
    const response = await loginRequest(correo, password);
    setSession(response.user);
    return user.value;
  };

  const hydrateFromApi = async () => {
    try {
      const { user: me } = await meRequest();
      user.value = normalizeUser(me);
      isAuthenticated.value = true;
    } catch {
      await clearSession();
    }
  };

  const clearSession = async () => {
    isAuthenticated.value = false;
    user.value = null;
  };

  const logout = async () => {
    try {
      await logoutRequest();
    } catch (error) {
      if (!(error instanceof ApiError)) throw error;
    } finally {
      await clearSession();
    }
  };

  return {
    isAuthenticated,
    user,
    setSession,
    loginWithCredentials,
    hydrateFromApi,
    logout,
    clearSession,
  };
});
