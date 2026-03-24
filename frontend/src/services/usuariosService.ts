import { apiDelete, apiGet, apiPatch, apiPost } from './apiClient';

export interface UsuarioApi {
  id_usuario: number;
  nombre: string;
  apellido: string;
  correo: string;
  id_rol: number;
  activo: boolean;
}

export async function getUsuarios(): Promise<UsuarioApi[]> {
  const response = await apiGet<{ data: UsuarioApi[] }>('/usuarios');
  return response.data;
}

export async function createUsuario(
  payload: {
    nombre: string;
    apellido: string;
    correo: string;
    password: string;
    id_rol: number;
  }
): Promise<UsuarioApi> {
  const response = await apiPost<{ user: UsuarioApi }>('/usuarios', payload);
  return response.user;
}

export async function updateUsuario(
  id: number,
  payload: Partial<{
    nombre: string;
    apellido: string;
    correo: string;
    password: string;
    id_rol: number;
    activo: boolean;
  }>
): Promise<UsuarioApi> {
  const response = await apiPatch<{ user: UsuarioApi }>(`/usuarios/${id}`, payload);
  return response.user;
}

export async function deleteUsuario(id: number): Promise<{ message: string }> {
  return apiDelete<{ message: string }>(`/usuarios/${id}`);
}
