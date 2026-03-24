import type { LoginResponse, AuthUser } from '../types/api';
import { apiGet, apiPost, ensureCsrfCookie } from './apiClient';

export async function loginRequest(correo: string, password: string): Promise<LoginResponse> {
  await ensureCsrfCookie();
  return apiPost<LoginResponse>('/auth/login', {
    email: correo,
    password,
    device_name: 'frontend-web',
  });
}

export async function meRequest(): Promise<{ user: AuthUser }> {
  return apiGet<{ user: AuthUser }>('/auth/me');
}

export async function logoutRequest(): Promise<{ message: string }> {
  return apiPost<{ message: string }>('/auth/logout', {});
}
