export const ROLE_IDS = {
  ADMINISTRADOR: 1,
  VETERINARIO: 2,
  GROOMING: 3
} as const;

export const ACCESS_BY_ROLE: Record<number, string[]> = {
  [ROLE_IDS.ADMINISTRADOR]: [
    'dashboard',
    'usuarios',
    'clientes',
    'veterinarios',
    'mascotas',
    'especies',
    'razas',
    'consultas',
    'hospitalizaciones',
    'expediente',
    'grooming',
    'recetas',
    'vacunas',
    'desparasitaciones',
    'citas'
  ],
  [ROLE_IDS.VETERINARIO]: [
    'dashboard',
    'consultas',
    'vacunas',
    'desparasitaciones',
    'hospitalizaciones',
    'expediente',
    'recetas'
  ],
  [ROLE_IDS.GROOMING]: ['dashboard', 'grooming']
};

export const getDefaultRouteByRole = (idRol?: number): string => {
  if (!idRol) return 'login';
  const allowed = ACCESS_BY_ROLE[idRol] || [];
  return allowed[0] || 'login';
};

export const canAccessRoute = (idRol: number | undefined, routeName: string): boolean => {
  if (!idRol) return false;
  return (ACCESS_BY_ROLE[idRol] || []).includes(routeName);
};
