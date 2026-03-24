import { apiGet, apiPatch, apiPost } from './apiClient';
import type { Cita } from '../types';

export async function getCitas(): Promise<Cita[]> {
  const response = await apiGet<{ data: Cita[] }>('/citas');
  return response.data;
}

export async function createCita(
  payload: {
    id_mascota: number;
    id_veterinario: number | null;
    fecha_hora: string;
    motivo: string;
  }
): Promise<Cita> {
  const response = await apiPost<{ cita: Cita }>('/citas', payload);
  return response.cita;
}

export async function cancelarCita(idCita: number): Promise<Cita> {
  const response = await apiPatch<{ cita: Cita }>(`/citas/${idCita}/cancelar`, {});
  return response.cita;
}
