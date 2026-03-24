<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import ResourceCombobox from '../components/ui/ResourceCombobox.vue';
import {
  labelCliente,
  labelCitaPendiente,
  labelMascota,
  labelVeterinario,
  searchCliente,
  searchCitaPendiente,
  searchMascota,
  searchVeterinario
} from '../composables/entityLabels';
import type { Cita, Cliente, Mascota, Veterinario } from '../types';
import { useToast } from '../composables/useToast';
import { useNotify } from '../composables/useNotify';
import { useAuthStore } from '../stores/auth';
import type { PaginatedMeta } from '../types/api';
import {
  fetchClientes,
  fetchMascotas,
  fetchVeterinarios,
  fetchConsultasPaged,
  createConsulta,
  consultaArchivoAbsUrl,
  type ConsultaListItem
} from '../services/petCareResources';
import { getCitas } from '../services/citasService';
import { ApiError } from '../services/apiClient';

const authStore = useAuthStore();
const clientes = ref<Cliente[]>([]);
const mascotas = ref<Mascota[]>([]);
const veterinarios = ref<Veterinario[]>([]);
const citasList = ref<Cita[]>([]);
const consultasList = ref<ConsultaListItem[]>([]);
const consultasMeta = ref<PaginatedMeta | null>(null);
const consultasPage = ref(1);
const busquedaConsultas = ref('');
const busquedaConsultasDebounced = ref('');
const loadingConsultas = ref(false);
let consultasDebounce: ReturnType<typeof setTimeout> | null = null;

watch(busquedaConsultas, (v) => {
  if (consultasDebounce) clearTimeout(consultasDebounce);
  consultasDebounce = setTimeout(() => {
    busquedaConsultasDebounced.value = v.trim();
    consultasPage.value = 1;
    void loadConsultasHistorial();
  }, 400);
});

watch(consultasPage, () => {
  void loadConsultasHistorial();
});

const selectedClienteId = ref<number | null>(null);

const formData = ref({
  id_mascota: null as number | null,
  id_veterinario: null as number | null,
  peso_kg: null as number | null,
  temperatura_c: null as number | null,
  motivo: '',
  diagnostico: '',
  tratamiento_aplicado: '',
  id_cita: null as number | null
});
const isApplyingCita = ref(false);

watch(selectedClienteId, () => {
  formData.value.id_mascota = null;
  formData.value.id_cita = null;
});

watch(
  () => formData.value.id_mascota,
  () => {
    if (isApplyingCita.value) return;
    formData.value.id_cita = null;
  }
);

const mascotasDelCliente = computed(() => {
  if (!selectedClienteId.value) return [];
  return mascotas.value.filter((m) => m.id_cliente === selectedClienteId.value);
});

const citasPendientes = computed(() => {
  if (!formData.value.id_mascota) return [];
  return citasList.value.filter((c) => c.id_mascota === formData.value.id_mascota && c.estado === 'Programada');
});

watch(
  () => formData.value.id_cita,
  (idCita) => {
    if (!idCita) return;
    const cita = citasList.value.find((c) => c.id_cita === idCita && c.estado === 'Programada');
    if (!cita) return;
    isApplyingCita.value = true;
    formData.value.id_mascota = cita.id_mascota;
    selectedClienteId.value = mascotas.value.find((m) => m.id_mascota === cita.id_mascota)?.id_cliente ?? null;
    if (cita.id_veterinario) {
      formData.value.id_veterinario = cita.id_veterinario;
    }
    formData.value.motivo = cita.motivo || '';
    isApplyingCita.value = false;
  }
);

/** Listado completo ordenado por API (más recientes primero); enriquecido para la vista. */
const consultasHistorial = computed(() => {
  return consultasList.value.map((c) => {
    const m = c.mascota || mascotas.value.find((masc) => masc.id_mascota === c.id_mascota);
    const v = c.veterinario || veterinarios.value.find((vet) => vet.id_veterinario === c.id_veterinario);
    return {
      ...c,
      mascota: m || {
        id_mascota: c.id_mascota,
        nombre: 'Mascota',
        id_cliente: 0,
        id_especie: 0,
        id_raza: 0,
        fecha_nacimiento: '',
        sexo: 'M' as const
      },
      veterinario: v || {
        id_veterinario: c.id_veterinario,
        nombre: '',
        apellido: 'Veterinario',
        numero_licencia: ''
      },
      archivos: c.archivos || [],
      cita: (c.cita as Cita | null | undefined) ?? null
    };
  });
});

const loadCatalogos = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    const [c, m, v, ci] = await Promise.all([
      fetchClientes({ soloActivos: true }),
      fetchMascotas({ soloActivos: true }),
      fetchVeterinarios({ soloActivos: true }),
      getCitas()
    ]);
    clientes.value = c;
    mascotas.value = m.map((x) => ({
      id_mascota: x.id_mascota,
      id_cliente: x.id_cliente,
      id_especie: x.id_especie,
      id_raza: x.id_raza,
      nombre: x.nombre,
      fecha_nacimiento: x.fecha_nacimiento,
      sexo: x.sexo
    }));
    veterinarios.value = v;
    citasList.value = ci;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

const loadConsultasHistorial = async () => {
  if (!authStore.isAuthenticated) return;
  loadingConsultas.value = true;
  try {
    const pr = await fetchConsultasPaged({
      page: consultasPage.value,
      per_page: 12,
      q: busquedaConsultasDebounced.value || undefined
    });
    consultasList.value = pr.data;
    consultasMeta.value = pr.meta;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  } finally {
    loadingConsultas.value = false;
  }
};

const loadAll = async () => {
  await loadCatalogos();
  await loadConsultasHistorial();
};

onMounted(() => {
  void loadAll();
});

const isSubmitting = ref(false);
const requiere_hospitalizacion = ref(false);
const cuidados_especiales = ref('');
const isModalOpen = ref(false);
const { addToast } = useToast();
const notify = useNotify();

const requiere_vacuna = ref(false);
const vacunaData = ref({ nombre_vacuna: '', proxima_dosis: '' });

const requiere_desparasitacion = ref(false);
const desparasitacionData = ref({ tipo: 'Interna' as 'Interna' | 'Externa' | 'Ambas', producto: '', proxima_aplicacion: '' });

const uploadedFiles = ref<File[]>([]);
const isDragging = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

const pushFiles = (list: FileList | null) => {
  if (!list?.length) return;
  for (let i = 0; i < list.length; i++) {
    uploadedFiles.value.push(list[i]);
  }
};

const handleFileDrop = (event: DragEvent) => {
  isDragging.value = false;
  pushFiles(event.dataTransfer?.files ?? null);
};

const handleFileSelect = (event: Event) => {
  const input = event.target as HTMLInputElement;
  pushFiles(input.files);
  input.value = '';
};

const removeFile = (index: number) => {
  uploadedFiles.value.splice(index, 1);
};

const triggerFileInput = () => {
  fileInput.value?.click();
};

const submitForm = async () => {
  if (!selectedClienteId.value) return notify.warning('Selecciona un cliente.');
  if (!formData.value.id_mascota) return notify.warning('Selecciona una mascota.');
  if (!formData.value.id_veterinario) return notify.warning('Selecciona un veterinario.');
  if (!formData.value.motivo.trim()) return notify.warning('Ingresa el motivo de la consulta.');
  if (!formData.value.diagnostico.trim()) return notify.warning('Ingresa el diagnóstico.');
  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');
  if (requiere_vacuna.value && !vacunaData.value.nombre_vacuna.trim()) {
    return notify.warning('Indica el nombre de la vacuna o desactiva la opción.');
  }
  if (requiere_desparasitacion.value && !desparasitacionData.value.producto.trim()) {
    return notify.warning('Indica el producto de desparasitación o desactiva la opción.');
  }

  isSubmitting.value = true;
  try {
    await createConsulta(
      {
        id_mascota: formData.value.id_mascota!,
        id_veterinario: formData.value.id_veterinario!,
        peso_kg: formData.value.peso_kg,
        temperatura_c: formData.value.temperatura_c,
        motivo: formData.value.motivo,
        diagnostico: formData.value.diagnostico,
        tratamiento_aplicado: formData.value.tratamiento_aplicado || null,
        id_cita: formData.value.id_cita,
        requiere_vacuna: requiere_vacuna.value,
        vacuna: requiere_vacuna.value
          ? {
              nombre_vacuna: vacunaData.value.nombre_vacuna,
              proxima_dosis: vacunaData.value.proxima_dosis || null
            }
          : undefined,
        requiere_desparasitacion: requiere_desparasitacion.value,
        desparasitacion: requiere_desparasitacion.value
          ? {
              tipo: desparasitacionData.value.tipo,
              producto: desparasitacionData.value.producto,
              proxima_aplicacion: desparasitacionData.value.proxima_aplicacion || null
            }
          : undefined,
        requiere_hospitalizacion: requiere_hospitalizacion.value,
        hospitalizacion: requiere_hospitalizacion.value
          ? { cuidados_especiales: cuidados_especiales.value || null }
          : undefined
      },
      uploadedFiles.value
    );
    await loadCatalogos();
    consultasPage.value = 1;
    await loadConsultasHistorial();
    isModalOpen.value = false;
    selectedClienteId.value = null;
    requiere_hospitalizacion.value = false;
    cuidados_especiales.value = '';
    requiere_vacuna.value = false;
    vacunaData.value = { nombre_vacuna: '', proxima_dosis: '' };
    requiere_desparasitacion.value = false;
    desparasitacionData.value = { tipo: 'Interna', producto: '', proxima_aplicacion: '' };
    uploadedFiles.value = [];
    formData.value = {
      id_mascota: null,
      id_veterinario: null,
      peso_kg: null,
      temperatura_c: null,
      motivo: '',
      diagnostico: '',
      tratamiento_aplicado: '',
      id_cita: null
    };
    addToast('Consulta registrada exitosamente en el expediente.', 'success');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo registrar la consulta.');
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div>
    <!-- Modal de Consulta -->
    <BModal v-model="isModalOpen" title="Registrar Consulta Médica" size="lg" no-footer centered>
      <form novalidate @submit.prevent="submitForm">
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label text-muted mb-1">Cliente (Dueño) *</label>
              <ResourceCombobox
                v-model="selectedClienteId"
                :items="clientes"
                :get-value="(c) => c.id_cliente"
                :get-label="labelCliente"
                :get-search-text="searchCliente"
                empty-text="Buscar cliente…"
              />
            </div>
            <div class="col-md-6">
              <label class="form-label text-muted mb-1">Paciente (Mascota) *</label>
              <ResourceCombobox
                v-model="formData.id_mascota"
                :items="mascotasDelCliente"
                :get-value="(m) => m.id_mascota"
                :get-label="labelMascota"
                :get-search-text="searchMascota"
                empty-text="Seleccionar mascota…"
                :disabled="!selectedClienteId"
              />
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label text-muted mb-1">Veterinario Atendiendo *</label>
            <ResourceCombobox
              v-model="formData.id_veterinario"
              :items="veterinarios"
              :get-value="(v) => v.id_veterinario"
              :get-label="labelVeterinario"
              :get-search-text="searchVeterinario"
              empty-text="Seleccionar médico…"
            />
          </div>
          
          <div class="mb-3" v-if="formData.id_mascota">
            <label class="form-label text-primary fw-bold mb-1">
              <i class="bi bi-calendar-check me-1"></i> Cita Previa (Opcional)
            </label>
            <ResourceCombobox
              v-model="formData.id_cita"
              :items="citasPendientes"
              :get-value="(c) => c.id_cita"
              :get-label="labelCitaPendiente"
              :get-search-text="searchCitaPendiente"
              empty-text="Sin cita previa"
              input-class="form-control border-primary border-opacity-25 bg-primary bg-opacity-10"
              include-null-option
              null-option-label="— Sin cita previa —"
            />
            <small v-if="citasPendientes.length === 0" class="text-muted d-block mt-1">
              Esta mascota no tiene citas programadas pendientes. Puedes continuar con consulta directa.
            </small>
            <small v-else class="text-muted d-block mt-1">
              Al seleccionar una cita, se autocompletan mascota, veterinario (si estaba asignado) y motivo. Al guardar la
              consulta, esa cita pasa automáticamente a estado <strong>Completada</strong> y queda vinculada a esta consulta.
            </small>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label text-muted mb-1">Peso (kg)</label>
              <input v-model.number="formData.peso_kg" type="number" step="0.1" class="form-control" placeholder="Opcional — Ej. 15.5" />
            </div>
            <div class="col-md-6">
              <label class="form-label text-muted mb-1">Temperatura (°C)</label>
              <input v-model.number="formData.temperatura_c" type="number" step="0.1" class="form-control" placeholder="Opcional — Ej. 38.5" />
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label text-muted mb-1">Motivo de Consulta *</label>
            <input v-model="formData.motivo" type="text" class="form-control bg-light" placeholder="Ej. Vómitos y letargo" required />
          </div>

          <div class="mb-3">
            <label class="form-label text-muted mb-1">Diagnóstico *</label>
            <textarea v-model="formData.diagnostico" class="form-control bg-light" rows="2" placeholder="Ej. Posible infección gastrointestinal..." required></textarea>
          </div>

          <div class="mb-4">
            <label class="form-label text-muted mb-1">Tratamiento Aplicado en Clínica</label>
            <textarea v-model="formData.tratamiento_aplicado" class="form-control bg-light" rows="2" placeholder="Ej. Inyección antibiótica y suero..."></textarea>
          </div>

          <!-- Tratamientos Preventivos (Inline Form) -->
          <div class="card border-0 bg-primary bg-opacity-10 rounded-3 mb-4">
            <div class="card-body p-3">
              <h6 class="text-primary fw-bold mb-3"><i class="bi bi-shield-check me-1"></i> Tratamientos Preventivos (Opcional)</h6>
              
              <!-- Vacunas -->
              <div class="mb-3">
                <div class="form-check form-switch mb-2">
                  <input class="form-check-input" type="checkbox" role="switch" id="checkVacuna" v-model="requiere_vacuna">
                  <label class="form-check-label fw-semibold text-dark" for="checkVacuna">Aplicar Vacuna</label>
                </div>
                <div v-if="requiere_vacuna" class="row g-2 ms-4 mb-2">
                  <div class="col-md-3">
                    <label class="form-label text-muted" style="font-size: 0.75rem; margin-bottom: 2px;">Producto / Vacuna</label>
                    <input type="text" v-model="vacunaData.nombre_vacuna" class="form-control form-control-sm rounded-pill px-3" placeholder="Ej. Rabia, Quíntuple" required>
                  </div>
                  <div class="col-md-5">
                    <label class="form-label text-muted" style="font-size: 0.75rem; margin-bottom: 2px;">Próxima dosis (opcional)</label>
                    <input type="date" v-model="vacunaData.proxima_dosis" class="form-control form-control-sm rounded-pill px-3" />
                  </div>
                </div>
              </div>

              <!-- Desparasitaciones -->
              <div>
                <div class="form-check form-switch mb-2">
                  <input class="form-check-input" type="checkbox" role="switch" id="checkDesparasitacion" v-model="requiere_desparasitacion">
                  <label class="form-check-label fw-semibold text-dark" for="checkDesparasitacion">Aplicar Desparasitación</label>
                </div>
                <div v-if="requiere_desparasitacion" class="row g-2 ms-4">
                  <div class="col-md-4">
                    <label class="form-label text-muted" style="font-size: 0.75rem; margin-bottom: 2px;">Tipo</label>
                    <select v-model="desparasitacionData.tipo" class="form-select form-select-sm rounded-pill px-3" required>
                      <option value="Interna">Interna</option>
                      <option value="Externa">Externa</option>
                      <option value="Ambas">Ambas</option>
                    </select>
                  </div>
                  <div class="col-md-7">
                    <label class="form-label text-muted" style="font-size: 0.75rem; margin-bottom: 2px;">Producto (Desparasitante)</label>
                    <input type="text" v-model="desparasitacionData.producto" class="form-control form-control-sm rounded-pill px-3" placeholder="Ej. NexGard, Drontal" required>
                  </div>
                  <div class="col-md-5">
                    <label class="form-label text-muted" style="font-size: 0.75rem; margin-bottom: 2px;">Próxima aplicación (opcional)</label>
                    <input type="date" v-model="desparasitacionData.proxima_aplicacion" class="form-control form-control-sm rounded-pill px-3" />
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Carga de Archivos con Drag and Drop -->
          <div class="card border-0 rounded-3 mb-4" 
               :class="isDragging ? 'bg-primary bg-opacity-10 border-primary' : 'bg-light border-dashed'"
               style="border: 2px dashed #e2e8f0; transition: all 0.2s;"
               @dragover.prevent="isDragging = true"
               @dragenter.prevent="isDragging = true"
               @dragleave.prevent="isDragging = false"
               @drop.prevent="handleFileDrop"
          >
            <div class="card-body p-4 text-center">
              <h6 class="text-dark fw-bold mb-2">
                <i class="bi bi-cloud-arrow-up-fill me-1 fs-5 text-primary"></i> 
                Cargar Archivos Médicos
              </h6>
              <p class="small text-muted mb-3">PDF o imágenes (máx. ~20 MB c/u). Se suben al servidor al guardar la consulta.</p>
              
              <div class="d-flex justify-content-center gap-2 mb-4">
                <input
                  type="file"
                  ref="fileInput"
                  accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,application/pdf,image/*"
                  @change="handleFileSelect"
                  multiple
                  class="d-none"
                />
                <button type="button" @click="triggerFileInput" class="btn btn-sm btn-primary px-3 rounded-pill">
                  <i class="bi bi-search me-1"></i> Seleccionar archivos
                </button>
              </div>

              <div v-if="uploadedFiles.length > 0" class="text-start mx-auto" style="max-width: 400px;">
                <div v-for="(file, idx) in uploadedFiles" :key="idx + file.name + file.size" class="d-flex justify-content-between align-items-center mb-2 p-2 bg-white border rounded shadow-xs">
                  <div class="d-flex align-items-center overflow-hidden">
                    <i class="bi bi-file-earmark-check text-success me-2"></i>
                    <span class="small fw-semibold text-truncate">{{ file.name }}</span>
                    <span class="small text-muted ms-2">({{ (file.size / 1024).toFixed(1) }} KB)</span>
                  </div>
                  <button type="button" @click="removeFile(idx)" class="btn btn-link text-danger p-0 ms-2">
                    <i class="bi bi-x"></i>
                  </button>
                </div>
              </div>
              <div v-else-if="!isDragging" class="opacity-50 small mt-2">
                Formatos permitidos: PDF, JPG, PNG
              </div>
              <div v-if="isDragging" class="fw-bold text-primary py-2 animate-pulse">
                ¡Suelta los archivos aquí!
              </div>
            </div>
          </div>

          <div class="mb-3">
            <div class="form-check form-switch p-3 bg-light border border-secondary border-opacity-25 rounded-3 d-flex align-items-center">
              <input class="form-check-input ms-0 me-3 shadow-sm fs-5" type="checkbox" role="switch" id="checkHospitalizacion" v-model="requiere_hospitalizacion">
              <label class="form-check-label fw-bold pt-1" for="checkHospitalizacion">
                <i class="bi bi-heart-pulse-fill me-1 text-danger"></i> Registrar Ingreso a Hospitalización
              </label>
            </div>
          </div>
          
          <div v-if="requiere_hospitalizacion" class="mb-4 p-3 border border-secondary border-opacity-25 rounded-3 bg-light">
             <label class="form-label fw-semibold mb-1">Cuidados Especiales en Piso</label>
             <textarea v-model="cuidados_especiales" class="form-control" rows="2" placeholder="Indicaciones para los enfermeros veterinarios..."></textarea>
          </div>

          <div class="d-flex justify-content-end mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-primary px-4 rounded-pill fw-semibold" :disabled="isSubmitting">
              <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
              <i v-else class="bi bi-floppy-fill me-2"></i> Guardar en Expediente
            </button>
          </div>
        </form>
    </BModal>

    <!-- Registro Reciente Full Width -->
    <div class="row justify-content-center mt-4">
      <div class="col-xl-9 col-lg-10">
        <BaseCard title="Historial de consultas" icon="bi-clock-history" :noPadding="true">
          <template #header-actions>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <input
                v-model="busquedaConsultas"
                type="search"
                class="form-control form-control-sm rounded-pill"
                style="min-width: 180px; max-width: 280px"
                placeholder="Buscar motivo, diagnóstico…"
                aria-label="Buscar consultas"
              />
              <button class="btn btn-sm btn-primary rounded-pill fw-semibold px-3" @click="isModalOpen = true">
                <i class="bi bi-plus-lg me-1"></i> Nueva Consulta
              </button>
            </div>
          </template>
          <PaginationBar
            v-if="consultasMeta"
            :meta="consultasMeta"
            :disabled="loadingConsultas"
            @update:page="consultasPage = $event"
          />
          <div class="list-group list-group-flush">
          <div v-if="consultasHistorial.length === 0" class="p-4 text-center text-muted">No hay consultas registradas aún.</div>
          
          <div v-for="c in consultasHistorial" :key="c.id_consulta" class="list-group-item p-4 border-0 border-bottom">
            <div class="d-flex w-100 justify-content-between align-items-center mb-2">
              <h6 class="mb-0 fw-bold border-start border-4 border-primary ps-2">{{ c.mascota.nombre }}</h6>
              <span class="badge bg-light text-dark rounded-pill">{{ new Date(c.fecha_consulta).toLocaleString() }}</span>
            </div>
            <p class="mb-1 text-dark small fw-semibold">{{ c.motivo }}</p>
            <p class="mb-2 text-muted small" style="white-space: pre-wrap;">{{ c.diagnostico }}</p>
            <div class="d-flex flex-wrap gap-2">
              <span v-if="c.temperatura_c != null && c.temperatura_c !== ''" class="badge bg-danger bg-opacity-10 text-danger rounded-pill fw-normal"><i class="bi bi-thermometer-half"></i> {{ c.temperatura_c }} °C</span>
              <span v-if="c.peso_kg != null && c.peso_kg !== ''" class="badge bg-primary bg-opacity-10 text-primary rounded-pill fw-normal"><i class="bi bi-speedometer2"></i> {{ c.peso_kg }} kg</span>
              <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill fw-normal"><i class="bi bi-person me-1"></i> Dr. {{ c.veterinario.apellido }}</span>
              <span v-if="c.cita" class="badge bg-success bg-opacity-10 text-success rounded-pill fw-normal"><i class="bi bi-calendar-check me-1"></i> Con cita previa</span>
            </div>

            <div v-if="c.archivos && c.archivos.length > 0" class="mt-3 d-flex flex-wrap gap-2">
              <a
                v-for="file in c.archivos"
                :key="file.id_archivo"
                :href="consultaArchivoAbsUrl(file.ruta_archivo)"
                target="_blank"
                rel="noopener noreferrer"
                class="badge bg-light text-dark border fw-normal py-2 px-3 rounded-pill text-decoration-none d-inline-flex align-items-center"
              >
                <i class="bi bi-file-earmark-arrow-down text-primary me-2"></i>
                {{ file.ruta_archivo.split('/').pop() || 'Adjunto' }}
              </a>
            </div>
          </div>
          </div>
        </BaseCard>
      </div>
    </div>
  </div>
</template>
