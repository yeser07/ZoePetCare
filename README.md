# Zoe Pet Care

Monorepo con API **Laravel** (`backend/`) y SPA **Vue 3 + Vite** (`frontend/`).

## Requisitos

- **PHP** ≥ 8.3, **Composer**
- **Node.js** (LTS recomendado) y **npm**
- **MySQL** (u otro driver configurado en `.env`)

## Backend (Laravel)

Ruta: `backend/`

1. Instalar dependencias PHP:

   ```bash
   cd backend
   composer install
   ```

2. Entorno:

   ```bash
   copy .env.example .env
   ```

   *(macOS/Linux: `cp .env.example .env`.)*

   Edita `.env`: base de datos (`DB_*`), `APP_URL` (p. ej. `http://127.0.0.1:8000`) y, si aplica, `CORS_ALLOWED_ORIGINS` / `SANCTUM_STATEFUL_DOMAINS` con el origen de Vite (`http://localhost:5173`).

3. Clave de aplicación y base de datos:

   ```bash
   php artisan key:generate
   php artisan migrate
   ```

   Si usas archivos públicos (imágenes, etc.):

   ```bash
   php artisan storage:link
   ```

4. Arrancar el servidor de desarrollo (por defecto `http://127.0.0.1:8000`):

   ```bash
   php artisan serve
   ```

## Frontend (Vue + Vite)

Ruta: `frontend/`

1. Instalar dependencias:

   ```bash
   cd frontend
   npm install
   ```

2. Variables de entorno (recomendado en desarrollo):

   ```bash
   copy .env.example .env
   ```

   *(macOS/Linux: `cp .env.example .env`.)*

   En `.env`, mantén algo como:

   ```env
   VITE_API_BASE_URL=/api/v1
   ```

   Así las peticiones pasan por el **proxy de Vite** hacia el backend y las cookies de autenticación (HttpOnly) funcionan en local. Evita apuntar a `http://127.0.0.1:8000/...` desde el navegador si el SPA lo abres en `http://localhost:5173` (origen distinto → cookies `SameSite=Lax` no se envían como esperas).

3. Arrancar en desarrollo:

   ```bash
   npm run dev
   ```

   Abre la URL que indique Vite (normalmente `http://localhost:5173`). El proxy reenvía `/api` y `/sanctum` al backend en el puerto 8000 (ver `frontend/vite.config.ts`).

### Otros comandos (frontend)

- **Compilar para producción:** `npm run build`
- **Vista previa del build:** `npm run preview`

## Flujo típico en desarrollo

1. Terminal 1: en `backend/` → `php artisan serve`
2. Terminal 2: en `frontend/` → `npm run dev`
3. Navegador: solo la URL de Vite (p. ej. `http://localhost:5173`)

## Producción

- Genera el frontend con `npm run build` y sirve `frontend/dist` desde tu servidor o CDN.
- Si el SPA y la API están en **dominios distintos**, configura `VITE_API_BASE_URL` con la URL absoluta del API, **CORS** con credenciales y cookies **`SameSite=None; Secure`** (HTTPS).
