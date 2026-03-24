import { apiDelete, apiGet, apiOrigin, apiPatch, apiPost, apiPostFormData } from './apiClient';
import type { Paged } from '../types/api';
import type {
  Cita,
  Cliente,
  ConsultaArchivo,
  Desparasitacion,
  Especie,
  Grooming,
  Hospitalizacion,
  Mascota,
  Raza,
  Receta,
  ReservaGrooming,
  RolApi,
  Vacuna,
  Veterinario,
  MascotaWithRelations,
  DetalleReceta
} from '../types';

export async function fetchRoles(): Promise<RolApi[]> {
  const r = await apiGet<{ data: RolApi[] }>('/roles');
  return r.data;
}

export interface DashboardResponse {
  internados: (Hospitalizacion & { mascota?: Mascota })[];
  grooming_hoy: (Grooming & { mascota?: Mascota })[];
  alertas_vacunas: (Vacuna & { mascota?: Mascota })[];
  alertas_desparasitaciones: (Desparasitacion & { mascota?: Mascota })[];
  consultas_recientes: Record<string, unknown>[];
}

export async function fetchDashboard(opts?: { fecha?: string }): Promise<DashboardResponse> {
  const q =
    opts?.fecha != null && opts.fecha !== ''
      ? `?fecha=${encodeURIComponent(opts.fecha)}`
      : '';
  return apiGet<DashboardResponse>(`/dashboard${q}`);
}

export type ListActivoFilter = { soloActivos?: boolean };

function listQs(params: Record<string, string | number | undefined | null | boolean>): string {
  const u = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) {
    if (v === undefined || v === null || v === '') continue;
    if (v === true) {
      u.set(k, '1');
      continue;
    }
    if (v === false) continue;
    u.set(k, String(v));
  }
  const s = u.toString();
  return s ? `?${s}` : '';
}

/** Opciones para comboboxes y pantallas que necesitan un subconjunto reciente. */
export async function fetchClientes(
  opts?: ListActivoFilter & { limit?: number; q?: string }
): Promise<Cliente[]> {
  const r = await apiGet<{ data: Cliente[] }>(
    `/clientes/lookup${listQs({
      solo_activos: opts?.soloActivos ? true : undefined,
      limit: opts?.limit ?? 200,
      q: opts?.q?.trim() || undefined
    })}`
  );
  return r.data;
}

export async function fetchClientesPaged(
  opts: { page?: number; per_page?: number; q?: string; soloActivos?: boolean }
): Promise<Paged<Cliente>> {
  return apiGet<Paged<Cliente>>(
    `/clientes${listQs({
      page: opts.page ?? 1,
      per_page: opts.per_page ?? 15,
      q: opts.q?.trim() || undefined,
      solo_activos: opts.soloActivos ? true : undefined
    })}`
  );
}

export async function createCliente(
  body: Pick<Cliente, 'nombre' | 'apellido'> & Partial<Pick<Cliente, 'telefono' | 'correo' | 'direccion'>>
): Promise<{ cliente: Cliente }> {
  return apiPost<{ cliente: Cliente }>('/clientes', body);
}

export async function updateCliente(
  id: number,
  body: Partial<
    Pick<Cliente, 'nombre' | 'apellido' | 'telefono' | 'correo' | 'direccion' | 'activo'>
  >
): Promise<{ cliente: Cliente }> {
  return apiPatch<{ cliente: Cliente }>(`/clientes/${id}`, body);
}

export async function deleteCliente(id: number): Promise<{ message: string }> {
  return apiDelete<{ message: string }>(`/clientes/${id}`);
}

export async function fetchMascotas(
  opts?: ListActivoFilter & { id_cliente?: number; limit?: number; q?: string }
): Promise<MascotaWithRelations[]> {
  const r = await apiGet<{ data: MascotaWithRelations[] }>(
    `/mascotas/lookup${listQs({
      solo_activos: opts?.soloActivos ? true : undefined,
      id_cliente: opts?.id_cliente,
      limit: opts?.limit ?? 200,
      q: opts?.q?.trim() || undefined
    })}`
  );
  return r.data;
}

export async function fetchMascotasPaged(
  opts: { page?: number; per_page?: number; q?: string; soloActivos?: boolean }
): Promise<Paged<MascotaWithRelations>> {
  return apiGet<Paged<MascotaWithRelations>>(
    `/mascotas${listQs({
      page: opts.page ?? 1,
      per_page: opts.per_page ?? 15,
      q: opts.q?.trim() || undefined,
      solo_activos: opts.soloActivos ? true : undefined
    })}`
  );
}

export async function createMascota(
  body: Pick<Mascota, 'id_cliente' | 'id_especie' | 'id_raza' | 'nombre' | 'sexo'> & { fecha_nacimiento?: string | null }
): Promise<{ mascota: MascotaWithRelations }> {
  return apiPost<{ mascota: MascotaWithRelations }>('/mascotas', body);
}

export async function updateMascota(
  id: number,
  body: Partial<
    Pick<Mascota, 'id_cliente' | 'id_especie' | 'id_raza' | 'nombre' | 'sexo' | 'activo'> & {
      fecha_nacimiento?: string | null;
    }
  >
): Promise<{ mascota: MascotaWithRelations }> {
  return apiPatch<{ mascota: MascotaWithRelations }>(`/mascotas/${id}`, body);
}

export async function deleteMascota(id: number): Promise<{ message: string }> {
  return apiDelete<{ message: string }>(`/mascotas/${id}`);
}

/** Lookup para combos: especies con búsqueda, máx. 100. */
export async function fetchEspeciesLookup(
  opts?: { limit?: number; q?: string }
): Promise<Especie[]> {
  const r = await apiGet<{ data: Especie[] }>(
    `/especies/lookup${listQs({
      limit: opts?.limit ?? 100,
      q: opts?.q?.trim() || undefined
    })}`
  );
  return r.data;
}

export async function fetchEspeciesPaged(
  opts: { page?: number; per_page?: number; q?: string; withTrashed?: boolean }
): Promise<Paged<Especie>> {
  return apiGet<Paged<Especie>>(
    `/especies${listQs({
      page: opts.page ?? 1,
      per_page: opts.per_page ?? 20,
      q: opts.q?.trim() || undefined,
      with_trashed: opts.withTrashed ? true : undefined
    })}`
  );
}

export async function createEspecie(nombre_especie: string): Promise<{ especie: Especie }> {
  return apiPost<{ especie: Especie }>('/especies', { nombre_especie });
}

export async function updateEspecie(
  id: number,
  body: { nombre_especie: string }
): Promise<{ especie: Especie }> {
  return apiPatch<{ especie: Especie }>(`/especies/${id}`, body);
}

export async function deleteEspecie(id: number): Promise<{ message: string }> {
  return apiDelete<{ message: string }>(`/especies/${id}`);
}

export async function restoreEspecie(id: number): Promise<{ especie: Especie }> {
  return apiPost<{ especie: Especie }>(`/especies/${id}/restore`, {});
}

/** Lookup para combos: razas por especie opcional, máx. 100. */
export async function fetchRazasLookup(
  opts?: { id_especie?: number; limit?: number; q?: string }
): Promise<Raza[]> {
  const r = await apiGet<Paged<Raza>>(
    `/razas${listQs({
      id_especie: opts?.id_especie,
      page: 1,
      per_page: Math.min(opts?.limit ?? 100, 100),
      q: opts?.q?.trim() || undefined
    })}`
  );
  return r.data;
}

export async function fetchRazasPaged(
  opts: { id_especie?: number | null; page?: number; per_page?: number; q?: string; withTrashed?: boolean }
): Promise<Paged<Raza>> {
  return apiGet<Paged<Raza>>(
    `/razas${listQs({
      id_especie: opts.id_especie ?? undefined,
      page: opts.page ?? 1,
      per_page: opts.per_page ?? 20,
      q: opts.q?.trim() || undefined,
      with_trashed: opts.withTrashed ? true : undefined
    })}`
  );
}

export async function createRaza(body: Pick<Raza, 'id_especie' | 'nombre_raza'>): Promise<{ raza: Raza }> {
  return apiPost<{ raza: Raza }>('/razas', body);
}

export async function updateRaza(
  id: number,
  body: Pick<Raza, 'id_especie' | 'nombre_raza'>
): Promise<{ raza: Raza }> {
  return apiPatch<{ raza: Raza }>(`/razas/${id}`, body);
}

export async function deleteRaza(id: number): Promise<{ message: string }> {
  return apiDelete<{ message: string }>(`/razas/${id}`);
}

export async function restoreRaza(id: number): Promise<{ raza: Raza }> {
  return apiPost<{ raza: Raza }>(`/razas/${id}/restore`, {});
}

export async function fetchVeterinarios(opts?: ListActivoFilter): Promise<Veterinario[]> {
  const q = opts?.soloActivos ? '?solo_activos=1' : '';
  const r = await apiGet<{ data: Veterinario[] }>(`/veterinarios${q}`);
  return r.data;
}

export async function createVeterinario(
  body: Pick<Veterinario, 'nombre' | 'apellido'> & Partial<Pick<Veterinario, 'numero_licencia'>>
): Promise<{ veterinario: Veterinario }> {
  return apiPost<{ veterinario: Veterinario }>('/veterinarios', body);
}

export async function updateVeterinario(
  id: number,
  body: Partial<Pick<Veterinario, 'nombre' | 'apellido' | 'numero_licencia' | 'activo'>>
): Promise<{ veterinario: Veterinario }> {
  return apiPatch<{ veterinario: Veterinario }>(`/veterinarios/${id}`, body);
}

export async function deleteVeterinario(id: number): Promise<{ message: string }> {
  return apiDelete<{ message: string }>(`/veterinarios/${id}`);
}

export interface ConsultaListItem {
  id_consulta: number;
  id_mascota: number;
  id_veterinario: number;
  fecha_consulta: string;
  peso_kg: number | string | null;
  temperatura_c: number | string | null;
  motivo: string;
  diagnostico: string;
  tratamiento_aplicado: string | null;
  mascota?: { id_mascota: number; nombre: string; id_cliente?: number; [k: string]: unknown };
  veterinario?: { id_veterinario: number; nombre: string; apellido: string };
  archivos?: ConsultaArchivo[];
  cita?: Cita | Record<string, unknown> | null;
}

export async function fetchConsultas(
  opts?: { limit?: number; q?: string }
): Promise<ConsultaListItem[]> {
  const r = await apiGet<{ data: ConsultaListItem[] }>(
    `/consultas/lookup${listQs({
      limit: opts?.limit ?? 350,
      q: opts?.q?.trim() || undefined
    })}`
  );
  return r.data;
}

export async function fetchConsultasPaged(
  opts: { page?: number; per_page?: number; q?: string }
): Promise<Paged<ConsultaListItem>> {
  return apiGet<Paged<ConsultaListItem>>(
    `/consultas${listQs({
      page: opts.page ?? 1,
      per_page: opts.per_page ?? 15,
      q: opts.q?.trim() || undefined
    })}`
  );
}

export interface CreateConsultaPayload {
  id_mascota: number;
  id_veterinario: number;
  peso_kg?: number | null;
  temperatura_c?: number | null;
  motivo: string;
  diagnostico: string;
  tratamiento_aplicado?: string | null;
  id_cita?: number | null;
  requiere_vacuna?: boolean;
  vacuna?: { nombre_vacuna: string; proxima_dosis?: string | null };
  requiere_desparasitacion?: boolean;
  desparasitacion?: {
    tipo: 'Interna' | 'Externa' | 'Ambas';
    producto: string;
    proxima_aplicacion?: string | null;
  };
  requiere_hospitalizacion?: boolean;
  hospitalizacion?: { cuidados_especiales?: string | null };
}

function appendConsultaField(fd: FormData, key: string, value: string | number | null | undefined): void {
  if (value === null || value === undefined || value === '') return;
  fd.append(key, String(value));
}

/**
 * Crea consulta vía multipart: el backend guarda archivos en `storage` y todo en una transacción.
 */
export async function createConsulta(
  body: CreateConsultaPayload,
  archivos: File[] = []
): Promise<{ consulta: ConsultaListItem }> {
  const fd = new FormData();
  fd.append('id_mascota', String(body.id_mascota));
  fd.append('id_veterinario', String(body.id_veterinario));
  appendConsultaField(fd, 'peso_kg', body.peso_kg);
  appendConsultaField(fd, 'temperatura_c', body.temperatura_c);
  fd.append('motivo', body.motivo);
  fd.append('diagnostico', body.diagnostico);
  appendConsultaField(fd, 'tratamiento_aplicado', body.tratamiento_aplicado);
  if (body.id_cita != null) {
    fd.append('id_cita', String(body.id_cita));
  }

  fd.append('requiere_vacuna', body.requiere_vacuna ? '1' : '0');
  if (body.requiere_vacuna && body.vacuna) {
    fd.append('vacuna[nombre_vacuna]', body.vacuna.nombre_vacuna);
    appendConsultaField(fd, 'vacuna[proxima_dosis]', body.vacuna.proxima_dosis ?? undefined);
  }

  fd.append('requiere_desparasitacion', body.requiere_desparasitacion ? '1' : '0');
  if (body.requiere_desparasitacion && body.desparasitacion) {
    fd.append('desparasitacion[tipo]', body.desparasitacion.tipo);
    fd.append('desparasitacion[producto]', body.desparasitacion.producto);
    appendConsultaField(fd, 'desparasitacion[proxima_aplicacion]', body.desparasitacion.proxima_aplicacion ?? undefined);
  }

  fd.append('requiere_hospitalizacion', body.requiere_hospitalizacion ? '1' : '0');
  if (body.requiere_hospitalizacion && body.hospitalizacion?.cuidados_especiales) {
    fd.append('hospitalizacion[cuidados_especiales]', body.hospitalizacion.cuidados_especiales);
  }

  for (const file of archivos) {
    fd.append('archivos[]', file, file.name);
  }

  return apiPostFormData<{ consulta: ConsultaListItem }>('/consultas', fd);
}

/** URL absoluta para descargar un adjunto devuelto por la API (`ruta_archivo` tipo `/storage/...`). */
export function consultaArchivoAbsUrl(rutaArchivo: string): string {
  if (!rutaArchivo) return '';
  if (/^https?:\/\//i.test(rutaArchivo)) return rutaArchivo;
  const origin = apiOrigin();
  const path = rutaArchivo.startsWith('/') ? rutaArchivo : `/${rutaArchivo}`;
  return `${origin}${path}`;
}

export async function fetchVacunas(
  opts?: { page?: number; per_page?: number; q?: string }
): Promise<Paged<Vacuna & { mascota?: Mascota }>> {
  return apiGet<Paged<Vacuna & { mascota?: Mascota }>>(
    `/vacunas${listQs({
      page: opts?.page ?? 1,
      per_page: opts?.per_page ?? 15,
      q: opts?.q?.trim() || undefined
    })}`
  );
}

export async function createVacuna(
  body: Pick<Vacuna, 'id_mascota' | 'nombre_vacuna' | 'fecha_aplicacion'> & {
    id_consulta?: number | null;
    proxima_dosis?: string | null;
  }
): Promise<{ vacuna: Vacuna & { mascota?: Mascota } }> {
  return apiPost<{ vacuna: Vacuna & { mascota?: Mascota } }>('/vacunas', body);
}

export async function fetchDesparasitaciones(
  opts?: { page?: number; per_page?: number; q?: string }
): Promise<Paged<Desparasitacion & { mascota?: Mascota }>> {
  return apiGet<Paged<Desparasitacion & { mascota?: Mascota }>>(
    `/desparasitaciones${listQs({
      page: opts?.page ?? 1,
      per_page: opts?.per_page ?? 15,
      q: opts?.q?.trim() || undefined
    })}`
  );
}

export async function createDesparasitacion(
  body: Pick<Desparasitacion, 'id_mascota' | 'tipo' | 'producto' | 'fecha_aplicacion'> & {
    id_consulta?: number | null;
    proxima_aplicacion?: string | null;
  }
): Promise<{ desparasitacion: Desparasitacion & { mascota?: Mascota } }> {
  return apiPost<{ desparasitacion: Desparasitacion & { mascota?: Mascota } }>('/desparasitaciones', body);
}

export async function fetchHospitalizaciones(): Promise<(Hospitalizacion & { mascota?: Mascota; veterinario?: Veterinario })[]> {
  const r = await apiGet<{ data: (Hospitalizacion & { mascota?: Mascota; veterinario?: Veterinario })[] }>(
    '/hospitalizaciones'
  );
  return r.data;
}

export async function darAltaHospitalizacion(
  id: number
): Promise<{ hospitalizacion: Hospitalizacion & { mascota?: Mascota; veterinario?: Veterinario } }> {
  return apiPatch<{ hospitalizacion: Hospitalizacion & { mascota?: Mascota; veterinario?: Veterinario } }>(
    `/hospitalizaciones/${id}/alta`,
    {}
  );
}

export type RecetaListItem = Receta & {
  detalles?: DetalleReceta[];
  consulta?: { id_consulta: number; mascota?: Mascota };
};

export async function fetchRecetas(): Promise<RecetaListItem[]> {
  const r = await apiGet<{ data: RecetaListItem[] }>('/recetas');
  return r.data;
}

export async function createReceta(
  body: {
    id_consulta: number;
    indicaciones_generales?: string | null;
    detalles: { medicamento: string; dosis?: string | null; frecuencia?: string | null; duracion?: string | null }[];
  }
): Promise<{ receta: RecetaListItem }> {
  return apiPost<{ receta: RecetaListItem }>('/recetas', body);
}

/** Receta ligada a una consulta, incluida en GET expediente por mascota. */
export type ExpedienteRecetaPorConsulta = Receta & {
  detalles: DetalleReceta[];
};

/** Evento del historial (detalle expediente, vacunación o desparasitación). */
export interface ExpedienteTimelineItem {
  timeline_key: string;
  id_registro: number | null;
  id_expediente: number | null;
  tipo_evento: string;
  referencia_id: number | null;
  resumen_evento: string | null;
  fecha_evento: string;
}

export interface ExpedienteResponse {
  mascota: MascotaWithRelations;
  expediente: { id_expediente: number; id_mascota: number; alergias: string | null; notas_cronicas: string | null } | null;
  timeline: ExpedienteTimelineItem[];
  /** Claves string de id_consulta → receta con detalles (solo consultas de esta mascota). */
  recetas_por_consulta?: Record<string, ExpedienteRecetaPorConsulta>;
}

export async function fetchExpedientePorMascota(idMascota: number): Promise<ExpedienteResponse> {
  return apiGet<ExpedienteResponse>(`/expedientes/mascota/${idMascota}`);
}

export type ExpedientePerfil = NonNullable<ExpedienteResponse['expediente']>;

export async function patchExpedientePerfil(
  idMascota: number,
  body: { alergias?: string | null; notas_cronicas?: string | null }
): Promise<{ expediente: ExpedientePerfil }> {
  return apiPatch(`/expedientes/mascota/${idMascota}`, body);
}

export type ReservaGroomingRow = ReservaGrooming & { mascota?: Mascota };

export async function fetchReservasGrooming(
  opts?: { page?: number; per_page?: number; q?: string; estado?: string }
): Promise<Paged<ReservaGroomingRow>> {
  return apiGet<Paged<ReservaGroomingRow>>(
    `/reservas-grooming${listQs({
      page: opts?.page ?? 1,
      per_page: opts?.per_page ?? 12,
      q: opts?.q?.trim() || undefined,
      estado: opts?.estado?.trim() || undefined
    })}`
  );
}

export async function createReservaGrooming(
  body: { id_mascota: number; fecha_hora: string; motivo?: string | null }
): Promise<{ reserva: ReservaGroomingRow }> {
  return apiPost<{ reserva: ReservaGroomingRow }>('/reservas-grooming', body);
}

export async function marcarReservaGroomingCompletada(
  idReserva: number,
  idGrooming?: number | null
): Promise<{ reserva: ReservaGroomingRow }> {
  return apiPatch<{ reserva: ReservaGroomingRow }>(
    `/reservas-grooming/${idReserva}/completada`,
    { id_grooming: idGrooming ?? undefined }
  );
}

export async function cancelarReservaGrooming(
  idReserva: number
): Promise<{ reserva: ReservaGroomingRow }> {
  return apiPatch<{ reserva: ReservaGroomingRow }>(`/reservas-grooming/${idReserva}/cancelar`, {});
}
