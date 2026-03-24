<script setup lang="ts">
import { useRouter } from 'vue-router';
import { useTheme } from '../composables/useTheme';
import PetClinicHeroIllustration from '../components/illustrations/PetClinicHeroIllustration.vue';

const router = useRouter();
const { isDarkMode, toggleTheme } = useTheme();
</script>

<template>
  <div class="landing-page position-relative bg-white" style="font-family: 'Inter', system-ui, sans-serif;">
    
    <!-- Navbar Glassmorphism -->
    <nav class="navbar navbar-expand-lg fixed-top px-4 py-3 zoe-glass-nav">
      <div class="container-fluid" style="max-width: 1200px;">
        <a class="navbar-brand fw-bolder fs-4 d-flex align-items-center text-dark" href="#">
          <div class="brand-icon bg-gradient-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm">
            <i class="bi bi-heart-pulse-fill"></i>
          </div>
          Zoe Pet Care
        </a>
        <div class="ms-auto d-flex align-items-center gap-4">
          <a href="#caracteristicas" class="text-decoration-none text-secondary fw-medium nav-link-custom d-none d-md-block">Ventajas</a>
          <button class="btn btn-light rounded-circle border shadow-sm p-2 d-flex align-items-center" @click="toggleTheme" title="Alternar Tema">
            <i class="bi" :class="isDarkMode ? 'bi-moon-stars-fill text-warning' : 'bi-sun-fill text-warning'"></i>
          </button>
          <button class="btn btn-dark fw-semibold rounded-pill px-4 py-2 zoe-btn-hover" @click="router.push({ name: 'login' })">
            Ingresar al ERP <i class="bi bi-arrow-right-short ms-1 fs-5"></i>
          </button>
        </div>
      </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section position-relative overflow-hidden d-flex align-items-center" style="min-height: 100vh; padding-top: 80px;">
      
      <!-- Abstract Background Elements -->
      <div class="position-absolute top-0 end-0 bg-primary opacity-10 rounded-circle" style="width: 800px; height: 800px; transform: translate(30%, -20%); filter: blur(100px); z-index: 0;"></div>
      <div class="position-absolute bottom-0 start-0 bg-success opacity-10 rounded-circle" style="width: 600px; height: 600px; transform: translate(-30%, 30%); filter: blur(80px); z-index: 0;"></div>

      <div class="container position-relative z-1" style="max-width: 1200px;">
        <div class="row align-items-center g-5">
          <div class="col-lg-6 text-center text-lg-start">
            <div class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-3 py-2 mb-4 fw-semibold shadow-sm">
              <i class="bi bi-stars me-1 text-warning"></i> El ERP de Última Generación
            </div>
            
            <h1 class="display-3 fw-black text-dark mb-4 lh-tight" style="letter-spacing: -1px;">
              Salud, Estética y Control en <span class="text-gradient">un solo lugar.</span>
            </h1>
            
            <p class="lead text-secondary mb-5 fs-4 fw-light" style="max-width: 500px;">
              "Tecnología al servicio de su bienestar."
              <br><span class="fs-5">Optimiza las operaciones de tu clínica veterinaria con una arquitectura de primer nivel.</span>
            </p>
            
            <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center justify-content-lg-start">
              <button class="btn btn-primary btn-lg rounded-pill px-5 py-3 fw-bold shadow-lg zoe-btn-primary" @click="router.push({ name: 'login' })">
                Iniciar Sesión <i class="bi bi-box-arrow-in-right ms-2"></i>
              </button>
              <a href="#caracteristicas" class="btn btn-outline-secondary btn-lg rounded-pill px-5 py-3 fw-semibold">
                Saber más
              </a>
            </div>
            
            <div class="mt-5 d-flex align-items-center justify-content-center justify-content-lg-start gap-4 text-muted small fw-medium text-uppercase tracking-wider">
              <span><i class="bi bi-check2-circle text-success fs-5 align-middle me-1"></i> Cloud Native</span>
              <span><i class="bi bi-check2-circle text-success fs-5 align-middle me-1"></i> Seguro</span>
              <span><i class="bi bi-check2-circle text-success fs-5 align-middle me-1"></i> Intuitivo</span>
            </div>
          </div>
          
          <div class="col-lg-6 d-none d-lg-block">
            <div class="position-relative hero-visual-wrap">
              <!-- Ilustración: Phosphor Icons (MIT) -->
              <div class="hero-illustration-layer" aria-hidden="true">
                <PetClinicHeroIllustration />
              </div>
              <!-- UI Mockup Graphic -->
              <div class="position-relative">
              <div class="mockup-card bg-white p-4 rounded-4 shadow-lg border position-relative z-1 overflow-hidden" style="transform: perspective(1000px) rotateY(-10deg) rotateX(5deg); transition: transform 0.5s ease;">
                <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-3">
                  <div class="d-flex gap-2">
                    <div class="bg-danger rounded-circle" style="width: 12px; height: 12px;"></div>
                    <div class="bg-warning rounded-circle" style="width: 12px; height: 12px;"></div>
                    <div class="bg-success rounded-circle" style="width: 12px; height: 12px;"></div>
                  </div>
                  <small class="text-muted fw-bold">/zoe-pet-care/dashboard</small>
                </div>
                <!-- Mock Dashboard Visual -->
                <div class="row g-3">
                  <div class="col-6">
                    <div class="bg-light p-3 rounded-3 d-flex align-items-center gap-3 border">
                      <i class="bi bi-clipboard2-pulse fs-3 text-primary"></i>
                      <div>
                        <small class="text-muted d-block">Consultas Hoy</small>
                        <strong class="fs-5">24 Pacientes</strong>
                      </div>
                    </div>
                  </div>
                  <div class="col-6">
                    <div class="bg-light p-3 rounded-3 d-flex align-items-center gap-3 border">
                      <i class="bi bi-scissors fs-3 text-info"></i>
                      <div>
                        <small class="text-muted d-block">Grooming</small>
                        <strong class="fs-5">12 Agendados</strong>
                      </div>
                    </div>
                  </div>
                  <div class="col-12 mt-3">
                     <div class="bg-light rounded-3 h-100 p-3 border">
                       <div class="bg-secondary bg-opacity-25 rounded mb-2 w-50" style="height: 15px;"></div>
                       <div class="bg-secondary bg-opacity-10 rounded mb-2 w-100" style="height: 10px;"></div>
                       <div class="bg-secondary bg-opacity-10 rounded w-75" style="height: 10px;"></div>
                     </div>
                  </div>
                </div>
              </div>
              
              <!-- Decoration Cards -->
              <div class="position-absolute bg-white p-3 rounded-4 shadow text-center border z-2 presentation-card" style="bottom: -30px; left: -40px;">
                <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                  <i class="bi bi-check-lg fs-3"></i>
                </div>
                <h6 class="fw-bold m-0">Sistema Activo</h6>
                <small class="text-muted">99.9% Uptime</small>
              </div>
            </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Features Section -->
    <section id="caracteristicas" class="py-5 bg-light border-top">
      <div class="container py-5" style="max-width: 1200px;">
        <div class="text-center mb-5 pb-3">
          <h6 class="text-primary fw-bold text-uppercase tracking-wider">Nuestra Filosofía</h6>
          <h2 class="display-6 fw-bold">Diseñado para la excelencia operativa</h2>
        </div>
        
        <div class="row g-5">
          <!-- Slogan 1 -->
          <div class="col-md-6">
            <div class="card h-100 border-0 bg-transparent feature-card">
              <div class="card-body p-4">
                <div class="feature-icon-box bg-white text-primary rounded-4 shadow-sm d-inline-flex align-items-center justify-content-center mb-4 border">
                  <i class="bi bi-journal-medical"></i>
                </div>
                <h3 class="fw-bold mb-3 h4">El expediente inteligente de tu mascota.</h3>
                <p class="text-secondary lh-lg">
                  Líneas de tiempo visuales que organizan cronológicamente las consultas médicas, signos vitales y hospitalizaciones. Todo el historial clínico siempre disponible, claro y al instante.
                </p>
              </div>
            </div>
          </div>
          
          <!-- Slogan 2 -->
          <div class="col-md-6">
            <div class="card h-100 border-0 bg-transparent feature-card">
              <div class="card-body p-4">
                <div class="feature-icon-box bg-white text-info rounded-4 shadow-sm d-inline-flex align-items-center justify-content-center mb-4 border">
                  <i class="bi bi-activity"></i>
                </div>
                <h3 class="fw-bold mb-3 h4">Vida conectada para tu mejor amigo.</h3>
                <p class="text-secondary lh-lg">
                  Creamos un ecosistema que vincula directamente a los dueños, especialistas médicos e historial de grooming. Entendemos que las mascotas son familia y su gestión merece nivel premium.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="bg-white py-4 border-top">
      <div class="container text-center">
        <p class="text-muted small fw-medium m-0">
          Arquitectura UI Premium &copy; {{ new Date().getFullYear() }} Zoe Pet Care. Elevando los estándares de software veterinario.
        </p>
      </div>
    </footer>

  </div>
</template>

<style scoped>
/* Typography */
.fw-black { font-weight: 900 !important; }
.tracking-wider { letter-spacing: 0.1em; }
.lh-tight { line-height: 1.1; }

.text-gradient {
  background: linear-gradient(135deg, #0d6efd 0%, #0dcaf0 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.bg-gradient-primary {
  background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
}

.brand-icon {
  width: 42px;
  height: 42px;
  font-size: 1.2rem;
}

/* Glass Navbar */
.zoe-glass-nav {
  background: rgba(255, 255, 255, 0.85);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border-bottom: 1px solid rgba(0,0,0,0.05);
  transition: padding 0.3s ease;
}

/* Custom Links */
.nav-link-custom {
  position: relative;
  padding-bottom: 4px;
  transition: color 0.2s ease;
}
.nav-link-custom::after {
  content: '';
  position: absolute;
  width: 0;
  height: 2px;
  bottom: 0;
  left: 0;
  background-color: #0d6efd;
  transition: width 0.3s ease;
}
.nav-link-custom:hover {
  color: #0d6efd !important;
}
.nav-link-custom:hover::after {
  width: 100%;
}

/* Buttons */
.zoe-btn-hover {
  transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.zoe-btn-hover:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.zoe-btn-primary {
  transition: all 0.3s ease;
}
.zoe-btn-primary:hover {
  transform: translateY(-3px);
  box-shadow: 0 15px 30px rgba(13, 110, 253, 0.3) !important;
}

/* Mockup Presentation Effect */
.mockup-card:hover {
  transform: perspective(1000px) rotateY(0deg) rotateX(0deg) !important;
}

.presentation-card {
  animation: float 6s ease-in-out infinite;
}

/* Feature Cards */
.feature-icon-box {
  width: 70px;
  height: 70px;
  font-size: 1.8rem;
  transition: all 0.3s ease;
}
.feature-card:hover .feature-icon-box {
  background-color: #0d6efd !important;
  color: white !important;
  transform: scale(1.1) rotate(5deg);
}

@keyframes float {
  0% { transform: translateY(0px); }
  50% { transform: translateY(-15px); }
  100% { transform: translateY(0px); }
}

.hero-visual-wrap {
  min-height: 380px;
}

.hero-illustration-layer {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: flex-start;
  pointer-events: none;
  z-index: 0;
  opacity: 1;
  transform: translate(-6%, 4%) scale(1.05);
}

.hero-visual-wrap > .position-relative {
  z-index: 1;
}
</style>
