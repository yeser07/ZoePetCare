import type { Cita, Cliente, Especie, Mascota, Raza, Veterinario } from '../types';
import type { ConsultaListItem } from '../services/petCareResources';

export function labelEspecie(e: Especie): string {
  return e.nombre_especie?.trim() || `ID ${e.id_especie}`;
}

export function searchEspecie(e: Especie): string {
  return [e.nombre_especie, String(e.id_especie)].join(' ');
}

export function labelRaza(r: Raza): string {
  return r.nombre_raza?.trim() || `ID ${r.id_raza}`;
}

export function searchRaza(r: Raza): string {
  return [r.nombre_raza, String(r.id_raza)].join(' ');
}

export function labelCliente(c: Cliente): string {
  return `${c.nombre} ${c.apellido}`.trim();
}

export function searchCliente(c: Cliente): string {
  return [c.nombre, c.apellido, c.telefono ?? '', c.correo ?? ''].join(' ');
}

/** Etiqueta para registro de mascota (incluye teléfono). */
export function labelClienteConTelefono(c: Cliente): string {
  return `${labelCliente(c)} (${c.telefono?.trim() || 'sin tel.'})`;
}

export function labelMascota(m: Mascota): string {
  return m.nombre?.trim() || `ID ${m.id_mascota}`;
}

export function searchMascota(m: Mascota): string {
  return [m.nombre, String(m.id_mascota)].join(' ');
}

export function labelVeterinario(v: Veterinario): string {
  return `Dr. ${v.nombre} ${v.apellido}`.trim();
}

export function searchVeterinario(v: Veterinario): string {
  return [v.nombre, v.apellido, v.numero_licencia ?? ''].join(' ');
}

export function labelCitaPendiente(c: Cita): string {
  return `${new Date(c.fecha_hora).toLocaleString('es-ES')} — ${c.motivo}`;
}

export function searchCitaPendiente(c: Cita): string {
  return [c.motivo, c.fecha_hora].join(' ');
}

export function labelConsultaReceta(c: ConsultaListItem): string {
  const d = new Date(c.fecha_consulta).toLocaleDateString('es-ES');
  const m = c.mascota?.nombre ?? 'Mascota';
  return `${d} — ${m} — ${c.diagnostico}`;
}

export function searchConsultaReceta(c: ConsultaListItem): string {
  return [c.diagnostico, c.motivo, c.mascota?.nombre ?? '', c.fecha_consulta].join(' ');
}
