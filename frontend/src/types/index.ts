export interface Especie {
  id_especie: number;
  nombre_especie: string;
}

export interface Raza {
  id_raza: number;
  id_especie: number;
  nombre_raza: string;
}

export interface Cliente {
  id_cliente: number;
  nombre: string;
  apellido: string;
  telefono: string | null;
  correo: string | null;
  direccion: string | null;
  activo?: boolean;
}

export interface Mascota {
  id_mascota: number;
  id_cliente: number;
  id_especie: number;
  id_raza: number;
  nombre: string;
  fecha_nacimiento: string;
  sexo: 'M' | 'F';
  activo?: boolean;
}

/** Respuesta típica de GET /mascotas (relaciones anidadas). */
export type MascotaWithRelations = Mascota & {
  cliente?: Cliente;
  especie?: Especie;
  raza?: Raza;
};

export interface RolApi {
  id_rol: number;
  nombre_rol: string;
  descripcion?: string | null;
}

export interface Veterinario {
  id_veterinario: number;
  nombre: string;
  apellido: string;
  numero_licencia: string | null;
  activo?: boolean;
}

export interface Expediente {
  id_expediente: number;
  id_mascota: number;
  alergias: string;
  notas_cronicas: string;
}

export interface Consulta {
  id_consulta: number;
  id_mascota: number;
  id_veterinario: number;
  fecha_consulta: string;
  peso_kg: number;
  temperatura_c: number;
  motivo: string;
  diagnostico: string;
  tratamiento_aplicado: string;
}

export interface Receta {
  id_receta: number;
  id_consulta: number;
  indicaciones_generales: string;
}

export interface DetalleReceta {
  id_detalle_receta: number;
  id_receta: number;
  medicamento: string;
  dosis: string;
  frecuencia: string;
  duracion: string;
}

export interface Grooming {
  id_grooming: number;
  id_jornada: number;
  id_mascota: number;
  numero_turno: number;
  tipo_servicio: string;
  notas_estetica: string;
  fecha_servicio: string;
  estado: 'En Proceso' | 'Completada' | 'Cancelada';
}

export interface JornadaGrooming {
  id_jornada: number;
  fecha_operativa: string;
  estado: 'Abierta' | 'Cerrada';
  fecha_apertura: string;
  fecha_cierre: string | null;
  id_usuario_apertura: number;
  id_usuario_cierre: number | null;
}

export interface Hospitalizacion {
  id_hospitalizacion: number;
  id_mascota: number;
  id_veterinario: number;
  fecha_ingreso: string;
  fecha_alta: string | null;
  motivo_ingreso: string;
  estado: 'Internado' | 'Alta' | 'Observacion';
  cuidados_especiales: string;
}

export interface DetalleExpediente {
  id_registro: number;
  id_expediente: number;
  tipo_evento: 'Consulta' | 'Grooming' | 'Hospitalizacion';
  referencia_id: number;
  resumen_evento: string;
  fecha_evento: string;
}

export interface Vacuna {
  id_vacuna: number;
  id_mascota: number;
  id_consulta: number | null;
  nombre_vacuna: string;
  fecha_aplicacion: string;
  proxima_dosis: string | null;
}

export interface Desparasitacion {
  id_desparasitacion: number;
  id_mascota: number;
  id_consulta: number | null;
  tipo: 'Interna' | 'Externa' | 'Ambas';
  producto: string;
  fecha_aplicacion: string;
  proxima_aplicacion: string | null;
}

export interface Cita {
  id_cita: number;
  id_mascota: number;
  id_veterinario: number | null;
  fecha_hora: string;
  motivo: string;
  estado: 'Programada' | 'Completada' | 'Cancelada';
  id_consulta: number | null;
}

export interface ReservaGrooming {
  id_reserva: number;
  id_mascota: number;
  id_grooming: number | null;
  fecha_hora: string;
  motivo: string;
  estado: 'Programada' | 'Completada' | 'Cancelada';
  created_at: string;
}

export interface ConsultaArchivo {
  id_archivo: number;
  id_consulta: number;
  ruta_archivo: string;
  created_at: string;
}
