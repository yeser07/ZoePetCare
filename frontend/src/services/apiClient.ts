import type { ApiErrorPayload } from '../types/api';

/** Base API: en dev usar `/api/v1` (proxy Vite) para cookies; en prod URL absoluta si hace falta. */
const rawBase = (import.meta.env.VITE_API_BASE_URL ?? '/api/v1').trim();
const API_BASE_URL = rawBase.replace(/\/$/, '') || '/api/v1';

function isAbsoluteApiBase(): boolean {
  return API_BASE_URL.startsWith('http://') || API_BASE_URL.startsWith('https://');
}

/** Origen del backend (sin /api/v1). Con proxy relativo = origen del navegador. */
function backendOrigin(): string {
  if (isAbsoluteApiBase()) {
    return API_BASE_URL.replace(/\/api\/v1\/?$/, '');
  }
  if (typeof window !== 'undefined') {
    return window.location.origin;
  }
  return '';
}

const SANCTUM_CSRF_URL = isAbsoluteApiBase()
  ? `${backendOrigin()}/sanctum/csrf-cookie`
  : '/sanctum/csrf-cookie';

export class ApiError extends Error {
  status: number;
  errors?: Record<string, string[]>;

  constructor(status: number, message: string, errors?: Record<string, string[]>) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }
}

/** Obtiene el token CSRF de la cookie (Laravel lo guarda en XSRF-TOKEN, posiblemente codificado). */
function getCsrfToken(): string {
  const name = 'XSRF-TOKEN=';
  const cookies = document.cookie.split(';');
  for (const c of cookies) {
    const trimmed = c.trim();
    if (trimmed.startsWith(name)) {
      try {
        return decodeURIComponent(trimmed.substring(name.length));
      } catch {
        return trimmed.substring(name.length);
      }
    }
  }
  return '';
}

function buildHeaders(method: string, csrfToken?: string): HeadersInit {
  const headers: HeadersInit = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  };

  const token = csrfToken || getCsrfToken();
  if (token && !['GET', 'HEAD'].includes(method)) {
    headers['X-XSRF-TOKEN'] = token;
  }

  return headers;
}

const fetchOptions: RequestInit = {
  credentials: 'include',
};

function formatErrorMessage(payload: ApiErrorPayload | null): string {
  if (!payload) return 'Error inesperado del servidor.';
  if (payload.errors && Object.keys(payload.errors).length > 0) {
    const lines = Object.entries(payload.errors).flatMap(([field, msgs]) =>
      msgs.map((m) => `${field}: ${m}`)
    );
    return lines.join(' ') || payload.message || 'Solicitud inválida.';
  }
  return payload.message || 'Error inesperado del servidor.';
}

async function parseError(response: Response): Promise<never> {
  let payload: ApiErrorPayload | null = null;

  try {
    payload = (await response.json()) as ApiErrorPayload;
  } catch {
    payload = null;
  }

  throw new ApiError(
    response.status,
    formatErrorMessage(payload),
    payload?.errors
  );
}

/** Intenta refrescar los tokens. Devuelve true si OK, false si falló (refresh_token expirado). */
async function tryRefreshTokens(): Promise<boolean> {
  const refreshRes = await fetch(`${API_BASE_URL}/auth/refresh`, {
    method: 'POST',
    headers: buildHeaders('POST'),
    body: JSON.stringify({}),
    ...fetchOptions,
  });
  return refreshRes.ok;
}

/**
 * Ejecuta fetch; si recibe 401, intenta refresh y reintenta una vez.
 * Si es la petición de refresh la que falla, no reintenta.
 */
async function fetchWithRefresh(
  url: string,
  init: RequestInit,
  isRefreshRequest = false
): Promise<Response> {
  const response = await fetch(url, init);

  if (response.status === 401 && !isRefreshRequest) {
    const refreshed = await tryRefreshTokens();
    if (refreshed) {
      return fetch(url, init);
    }
  }

  return response;
}

/** Pide la cookie CSRF antes del primer POST/PATCH/DELETE. Llamar antes de login. */
export async function ensureCsrfCookie(): Promise<void> {
  await fetch(SANCTUM_CSRF_URL, {
    method: 'GET',
    credentials: 'include',
  });
}

export async function apiGet<T>(path: string): Promise<T> {
  const response = await fetchWithRefresh(`${API_BASE_URL}${path}`, {
    method: 'GET',
    headers: { Accept: 'application/json' },
    ...fetchOptions,
  });

  if (!response.ok) {
    return parseError(response);
  }

  return response.json() as Promise<T>;
}

export async function apiPost<T>(path: string, body: unknown): Promise<T> {
  const response = await fetchWithRefresh(
    `${API_BASE_URL}${path}`,
    {
      method: 'POST',
      headers: buildHeaders('POST'),
      body: JSON.stringify(body),
      ...fetchOptions,
    },
    path === '/auth/refresh'
  );

  if (!response.ok) {
    return parseError(response);
  }

  return response.json() as Promise<T>;
}

/** POST multipart/form-data (sin Content-Type JSON; el navegador define el boundary). */
export async function apiPostFormData<T>(path: string, formData: FormData): Promise<T> {
  const headers: HeadersInit = {};
  const token = getCsrfToken();
  if (token) {
    headers['X-XSRF-TOKEN'] = token;
  }

  const response = await fetchWithRefresh(`${API_BASE_URL}${path}`, {
    method: 'POST',
    headers,
    body: formData,
    ...fetchOptions,
  });

  if (!response.ok) {
    return parseError(response);
  }

  return response.json() as Promise<T>;
}

/** Origen del backend sin `/api/v1` (p. ej. enlaces a `/storage/...`). */
export function apiOrigin(): string {
  return backendOrigin();
}

export async function apiPatch<T>(path: string, body: unknown): Promise<T> {
  const response = await fetchWithRefresh(`${API_BASE_URL}${path}`, {
    method: 'PATCH',
    headers: buildHeaders('PATCH'),
    body: JSON.stringify(body),
    ...fetchOptions,
  });

  if (!response.ok) {
    return parseError(response);
  }

  return response.json() as Promise<T>;
}

export async function apiDelete<T>(path: string): Promise<T> {
  const response = await fetchWithRefresh(`${API_BASE_URL}${path}`, {
    method: 'DELETE',
    headers: buildHeaders('DELETE'),
    ...fetchOptions,
  });

  if (!response.ok) {
    return parseError(response);
  }

  const text = await response.text();
  if (!text) {
    return {} as T;
  }

  return JSON.parse(text) as T;
}
