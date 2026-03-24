import { apiGet, apiPatch, apiPost } from './apiClient';
import type { Paged } from '../types/api';
import type { Mascota } from '../types';

export interface GroomingApiItem {
  id_grooming: number;
  id_jornada: number;
  id_mascota: number;
  numero_turno: number;
  tipo_servicio: string | null;
  notas_estetica: string | null;
  observaciones?: string | null;
  fecha_servicio: string;
  estado: 'En Proceso' | 'Completada' | 'Cancelada';
  mascota?: Mascota;
}

export interface JornadaApiItem {
  id_jornada: number;
  fecha_operativa: string;
  estado: 'Abierta' | 'Cerrada';
  fecha_apertura: string;
  fecha_cierre: string | null;
  id_usuario_apertura: number;
  id_usuario_cierre: number | null;
  aperturador?: { id: number; name: string };
  cerrador?: { id: number; name: string } | null;
}

export async function getGroomingByDate(
  fecha: string,
  opts?: { page?: number; per_page?: number; q?: string }
): Promise<Paged<GroomingApiItem>> {
  const p = new URLSearchParams();
  p.set('fecha', fecha);
  if (opts?.page != null) p.set('page', String(opts.page));
  if (opts?.per_page != null) p.set('per_page', String(opts.per_page));
  if (opts?.q?.trim()) p.set('q', opts.q.trim());
  return apiGet<Paged<GroomingApiItem>>(`/grooming?${p}`);
}

export async function getJornadasGrooming(
  opts?: { page?: number; per_page?: number }
): Promise<Paged<JornadaApiItem>> {
  const p = new URLSearchParams();
  if (opts?.page != null) p.set('page', String(opts.page));
  if (opts?.per_page != null) p.set('per_page', String(opts.per_page));
  const qs = p.toString();
  return apiGet<Paged<JornadaApiItem>>(`/grooming/jornadas${qs ? `?${qs}` : ''}`);
}

export async function abrirJornadaRequest(fechaOperativa: string): Promise<JornadaApiItem> {
  const response = await apiPost<{ jornada: JornadaApiItem }>(
    '/grooming/jornada/abrir',
    {
      fecha_operativa: fechaOperativa
    }
  );
  return response.jornada;
}

export async function cerrarJornadaRequest(fechaOperativa: string): Promise<void> {
  await apiPost(
    '/grooming/jornada/cerrar',
    {
      fecha_operativa: fechaOperativa
    }
  );
}

export async function crearGroomingRequest(
  payload: {
    id_mascota: number;
    fecha_servicio: string;
    tipo_servicio: string;
    notas_estetica?: string;
    /** Si viene de una reserva, el backend marca la reserva como Completada en la misma transacción. */
    id_reserva?: number | null;
  }
): Promise<GroomingApiItem> {
  const body = { ...payload };
  if (body.id_reserva == null) {
    delete (body as { id_reserva?: number | null }).id_reserva;
  }
  const response = await apiPost<{ grooming: GroomingApiItem }>('/grooming', body);
  return response.grooming;
}

export async function marcarGroomingCompletadoRequest(idGrooming: number): Promise<GroomingApiItem> {
  const response = await apiPatch<{ grooming: GroomingApiItem }>(`/grooming/${idGrooming}/completada`, {});
  return response.grooming;
}

/** Notas para mostrar en UI (API puede mandar notas_estetica u observaciones). */
export function groomingNotas(g: GroomingApiItem): string {
  return g.notas_estetica || g.observaciones || '';
}
