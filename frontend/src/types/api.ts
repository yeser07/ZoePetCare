export interface AuthUser {
  id: number;
  id_usuario: number;
  name: string;
  nombre: string;
  apellido: string | null;
  email: string;
  id_rol: number;
  /** @deprecated usar activo */
  estado?: boolean;
  activo?: boolean;
}

export interface LoginResponse {
  user: AuthUser;
}

export interface ApiErrorPayload {
  message?: string;
  errors?: Record<string, string[]>;
}

/** Meta de listados paginados (`GET` con `page`, `per_page`, `q`). */
export interface PaginatedMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
}

export interface Paged<T> {
  data: T[];
  meta: PaginatedMeta;
}
