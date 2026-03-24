<script setup lang="ts">
import { ref, onMounted } from 'vue';
import BaseCard from '../components/ui/BaseCard.vue';
import ResourceCombobox from '../components/ui/ResourceCombobox.vue';
import { labelConsultaReceta, searchConsultaReceta } from '../composables/entityLabels';
import type { DetalleReceta } from '../types';
import { useNotify } from '../composables/useNotify';
import { useAuthStore } from '../stores/auth';
import { fetchConsultas, createReceta, type ConsultaListItem } from '../services/petCareResources';
import { ApiError } from '../services/apiClient';

const consultasDisponibles = ref<ConsultaListItem[]>([]);
const selectedConsulta = ref<number | null>(null);
const indicaciones = ref('');
const medicamentos = ref<Partial<DetalleReceta>[]>([{ medicamento: '', dosis: '', frecuencia: '', duracion: '' }]);
const isSubmitting = ref(false);
const notify = useNotify();
const authStore = useAuthStore();

onMounted(() => {
  void (async () => {
    if (!authStore.isAuthenticated) return;
    try {
      consultasDisponibles.value = await fetchConsultas();
    } catch (e) {
      if (e instanceof ApiError) notify.error(e.message);
    }
  })();
});

const addMedicamento = () => {
  medicamentos.value.push({ medicamento: '', dosis: '', frecuencia: '', duracion: '' });
};

const removeMedicamento = (index: number) => {
  medicamentos.value.splice(index, 1);
};

const submitReceta = async () => {
  if (!selectedConsulta.value) return notify.warning('Selecciona una consulta.');
  if (medicamentos.value.some((m) => !m.medicamento || !m.medicamento.trim())) {
    return notify.warning('Completa el nombre de todos los medicamentos.');
  }
  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');
  isSubmitting.value = true;
  try {
    await createReceta({
      id_consulta: selectedConsulta.value,
      indicaciones_generales: indicaciones.value || null,
      detalles: medicamentos.value.map((m) => ({
        medicamento: m.medicamento!.trim(),
        dosis: m.dosis || null,
        frecuencia: m.frecuencia || null,
        duracion: m.duracion || null
      }))
    });
    notify.success('Receta generada y guardada en el expediente.');
    selectedConsulta.value = null;
    indicaciones.value = '';
    medicamentos.value = [{ medicamento: '', dosis: '', frecuencia: '', duracion: '' }];
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo guardar la receta.');
  } finally {
    isSubmitting.value = false;
  }
};
</script>

<template>
  <div class="row justify-content-center">
    <div class="col-lg-9">
      <BaseCard title="Generar Receta Médica" icon="bi-capsule">
        <form novalidate @submit.prevent="submitReceta">
          <div class="row mb-4">
            <div class="col-md-6">
              <label class="form-label text-muted mb-1">Seleccionar Consulta Reciente *</label>
              <ResourceCombobox
                v-model="selectedConsulta"
                :items="consultasDisponibles"
                :get-value="(c) => c.id_consulta"
                :get-label="labelConsultaReceta"
                :get-search-text="searchConsultaReceta"
                empty-text="Selecciona una consulta…"
                list-max-height="280px"
              />
            </div>
          </div>

          <div class="card bg-light border-0 mb-4 zoe-shadow-sm">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0 fw-bold border-bottom pb-2 flex-grow-1">Medicamentos</h6>
                <button type="button" @click="addMedicamento" class="btn btn-sm btn-outline-primary ms-3 rounded-pill bg-white">
                  <i class="bi bi-plus-lg me-1"></i> Añadir Medicamento
                </button>
              </div>

              <div
                v-for="(med, index) in medicamentos"
                :key="index"
                class="row g-2 mb-3 align-items-end position-relative border-bottom pb-3"
              >
                <div class="col-md-3">
                  <label class="form-label small text-muted mb-1">Medicamento</label>
                  <input
                    v-model="med.medicamento"
                    type="text"
                    class="form-control form-control-sm"
                    placeholder="Ej. Amoxicilina 250mg"
                    required
                  />
                </div>
                <div class="col-md-3">
                  <label class="form-label small text-muted mb-1">Dosis</label>
                  <input v-model="med.dosis" type="text" class="form-control form-control-sm" placeholder="Ej. 1 Tableta" />
                </div>
                <div class="col-md-3">
                  <label class="form-label small text-muted mb-1">Frecuencia</label>
                  <input v-model="med.frecuencia" type="text" class="form-control form-control-sm" placeholder="Ej. Cada 8 horas" />
                </div>
                <div class="col-md-2">
                  <label class="form-label small text-muted mb-1">Duración</label>
                  <input v-model="med.duracion" type="text" class="form-control form-control-sm" placeholder="Ej. 7 días" />
                </div>
                <div class="col-md-1 text-end">
                  <button type="button" @click="removeMedicamento(index)" class="btn btn-sm btn-outline-danger" :disabled="medicamentos.length === 1">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label text-muted mb-1">Indicaciones Generales</label>
            <textarea v-model="indicaciones" class="form-control bg-light" rows="3" placeholder="Ej. Administrar con comida, mantener en reposo..."></textarea>
          </div>

          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary px-5 rounded-pill" :disabled="isSubmitting">
              <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
              <i v-else class="bi bi-printer me-2"></i> Generar y Guardar Receta
            </button>
          </div>
        </form>
      </BaseCard>
    </div>
  </div>
</template>
