import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { canAccessRoute, getDefaultRouteByRole } from '../constants/roles';
import LandingView from '../views/LandingView.vue';
import LoginView from '../views/LoginView.vue';
import DashboardView from '../views/DashboardView.vue';
import MascotasView from '../views/MascotasView.vue';
import ExpedienteView from '../views/ExpedienteView.vue';
import GroomingView from '../views/GroomingView.vue';
import RecetasView from '../views/RecetasView.vue';
import ClientesView from '../views/ClientesView.vue';
import EspeciesView from '../views/EspeciesView.vue';
import RazasView from '../views/RazasView.vue';
import VeterinariosView from '../views/VeterinariosView.vue';
import ConsultasView from '../views/ConsultasView.vue';
import UsuariosView from '../views/UsuariosView.vue';
import HospitalizacionesView from '../views/HospitalizacionesView.vue';
import VacunasView from '../views/VacunasView.vue';
import DesparasitacionesView from '../views/DesparasitacionesView.vue';
import CitasView from '../views/CitasView.vue';

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'landing', component: LandingView, meta: { requiresAuth: false } },
    { path: '/login', name: 'login', component: LoginView, meta: { requiresAuth: false } },
    { path: '/dashboard', name: 'dashboard', component: DashboardView, meta: { requiresAuth: true } },
    { path: '/usuarios', name: 'usuarios', component: UsuariosView, meta: { requiresAuth: true } },
    { path: '/clientes', name: 'clientes', component: ClientesView, meta: { requiresAuth: true } },
    { path: '/veterinarios', name: 'veterinarios', component: VeterinariosView, meta: { requiresAuth: true } },
    { path: '/mascotas', name: 'mascotas', component: MascotasView, meta: { requiresAuth: true } },
    { path: '/especies', name: 'especies', component: EspeciesView, meta: { requiresAuth: true } },
    { path: '/razas', name: 'razas', component: RazasView, meta: { requiresAuth: true } },
    /** Enlaces antiguos (favoritos / historial) antes de separar especies y razas. */
    { path: '/clasificaciones', redirect: { name: 'especies' } },
    { path: '/consultas', name: 'consultas', component: ConsultasView, meta: { requiresAuth: true } },
    { path: '/hospitalizaciones', name: 'hospitalizaciones', component: HospitalizacionesView, meta: { requiresAuth: true } },
    { path: '/expediente', name: 'expediente', component: ExpedienteView, meta: { requiresAuth: true } },
    { path: '/grooming', name: 'grooming', component: GroomingView, meta: { requiresAuth: true } },
    { path: '/recetas', name: 'recetas', component: RecetasView, meta: { requiresAuth: true } },
    { path: '/vacunas', name: 'vacunas', component: VacunasView, meta: { requiresAuth: true } },
    { path: '/desparasitaciones', name: 'desparasitaciones', component: DesparasitacionesView, meta: { requiresAuth: true } },
    { path: '/citas', name: 'citas', component: CitasView, meta: { requiresAuth: true } }
  ]
});

// Route Guards
router.beforeEach((to) => {
  const authStore = useAuthStore();
  const userRole = authStore.user?.id_rol as number | undefined;
  const routeName = (to.name?.toString() || '');
  const defaultRoute = getDefaultRouteByRole(userRole);
  
  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login' };
  }

  if ((to.name === 'login' || to.name === 'landing') && authStore.isAuthenticated) {
    if (routeName !== defaultRoute) return { name: defaultRoute };
    return true;
  }

  if (to.meta.requiresAuth && !canAccessRoute(userRole, routeName)) {
    if (routeName !== defaultRoute) return { name: defaultRoute };
    return true;
  }

  return true;
});

export default router;
