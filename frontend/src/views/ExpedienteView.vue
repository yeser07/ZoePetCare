<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import ResourceCombobox from '../components/ui/ResourceCombobox.vue';
import { labelCliente, labelMascota, searchCliente, searchMascota } from '../composables/entityLabels';
import TimelineItem from '../components/ui/TimelineItem.vue';
import VitalSign from '../components/ui/VitalSign.vue';
import type { Cliente, MascotaWithRelations } from '../types';
import { useAuthStore } from '../stores/auth';
import {
  fetchClientes,
  fetchMascotas,
  fetchExpedientePorMascota,
  fetchConsultas,
  patchExpedientePerfil,
  type ConsultaListItem,
  type ExpedienteRecetaPorConsulta,
  type ExpedienteTimelineItem
} from '../services/petCareResources';
import { ApiError } from '../services/apiClient';
import { useNotify } from '../composables/useNotify';

const authStore = useAuthStore();
const notify = useNotify();
const clientes = ref<Cliente[]>([]);
const mascotas = ref<MascotaWithRelations[]>([]);
const consultasById = ref<Map<number, ConsultaListItem>>(new Map());

const selectedClienteId = ref<number | null>(null);
const selectedMascotaId = ref<number | null>(null);
const expedienteRecord = ref<{
  id_expediente: number;
  id_mascota: number;
  alergias: string | null;
  notas_cronicas: string | null;
} | null>(null);
const timeline = ref<ExpedienteTimelineItem[]>([]);
const recetasPorConsulta = ref<Record<string, ExpedienteRecetaPorConsulta>>({});
const mascotaDetalle = ref<MascotaWithRelations | null>(null);

const recetaModalOpen = ref(false);
const recetaVista = ref<ExpedienteRecetaPorConsulta | null>(null);

const perfilModalOpen = ref(false);
const editAlergias = ref('');
const editNotasCronicas = ref('');
const guardandoPerfil = ref(false);

watch(selectedClienteId, () => {
  selectedMascotaId.value = null;
});

const mascotasDelCliente = computed(() => {
  if (!selectedClienteId.value) return [];
  return mascotas.value.filter((m) => m.id_cliente === selectedClienteId.value);
});

const mascota = computed(() => {
  if (!selectedMascotaId.value) return null;
  return mascotas.value.find((m) => m.id_mascota === selectedMascotaId.value) || mascotaDetalle.value;
});

watch(selectedMascotaId, async (id) => {
  expedienteRecord.value = null;
  timeline.value = [];
  recetasPorConsulta.value = {};
  mascotaDetalle.value = null;
  if (!id || !authStore.isAuthenticated) return;
  try {
    const data = await fetchExpedientePorMascota(id);
    mascotaDetalle.value = data.mascota;
    expedienteRecord.value = data.expediente;
    timeline.value = [...data.timeline]
      .map((row, i) => ({
        ...row,
        timeline_key: row.timeline_key || `legacy-${row.id_registro ?? i}`
      }))
      .sort((a, b) => new Date(b.fecha_evento).getTime() - new Date(a.fecha_evento).getTime());
    const rawRecetas = data.recetas_por_consulta;
    recetasPorConsulta.value =
      rawRecetas && typeof rawRecetas === 'object' && !Array.isArray(rawRecetas) ? rawRecetas : {};
  } catch (e) {
    if (e instanceof ApiError && e.status !== 404) console.error(e);
  }
});

onMounted(() => {
  void (async () => {
    if (!authStore.isAuthenticated) return;
    try {
      const [c, m] = await Promise.all([fetchClientes(), fetchMascotas()]);
      clientes.value = c;
      mascotas.value = m;
    } catch (e) {
      if (e instanceof ApiError) console.error(e);
    }
    try {
      const list = await fetchConsultas();
      consultasById.value = new Map(list.map((x) => [x.id_consulta, x]));
    } catch {
      consultasById.value = new Map();
    }
  })();
});

const getConsultaDetails = (refId: number) => {
  return consultasById.value.get(refId);
};

const getRecetaPorConsulta = (refId: number | null) => {
  if (refId == null) return undefined;
  return recetasPorConsulta.value[String(refId)];
};

const abrirReceta = (r: ExpedienteRecetaPorConsulta) => {
  recetaVista.value = r;
  recetaModalOpen.value = true;
};

const alCerrarRecetaModal = () => {
  recetaVista.value = null;
};

const formatDate = (ds: string) => {
  if (!ds) return 'N/A';
  return new Date(ds).toLocaleDateString('es-ES', { year: 'numeric', month: 'long', day: 'numeric' });
};

const tituloTimeline = (tipo: string) => {
  switch (tipo) {
    case 'Vacunacion':
      return 'Vacunación';
    case 'Desparasitacion':
      return 'Desparasitación';
    case 'Hospitalizacion':
      return 'Hospitalización';
    default:
      return tipo;
  }
};

const abrirEditorPerfil = () => {
  editAlergias.value = expedienteRecord.value?.alergias ?? '';
  editNotasCronicas.value = expedienteRecord.value?.notas_cronicas ?? '';
  perfilModalOpen.value = true;
};

const guardarPerfilExpediente = async () => {
  const id = selectedMascotaId.value;
  if (!id || !authStore.isAuthenticated) return;
  guardandoPerfil.value = true;
  try {
    const { expediente } = await patchExpedientePerfil(id, {
      alergias: editAlergias.value.trim() === '' ? null : editAlergias.value.trim(),
      notas_cronicas: editNotasCronicas.value.trim() === '' ? null : editNotasCronicas.value.trim()
    });
    expedienteRecord.value = expediente;
    perfilModalOpen.value = false;
    notify.success('Perfil del expediente actualizado.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo guardar el expediente.');
  } finally {
    guardandoPerfil.value = false;
  }
};
</script>

<template>
  <div class="row g-4">
    <div class="col-12">
      <BaseCard class="zoe-shadow-sm border-0 mb-2">
        <div class="row g-3 align-items-end">
          <div class="col-md-5">
            <label class="form-label text-muted fw-semibold mb-1"><i class="bi bi-person me-1"></i> Buscar Cliente</label>
            <ResourceCombobox
              v-model="selectedClienteId"
              :items="clientes"
              :get-value="(c) => c.id_cliente"
              :get-label="labelCliente"
              :get-search-text="searchCliente"
              empty-text="Selecciona un cliente…"
              input-class="form-select bg-light border-0"
            />
          </div>
          <div class="col-md-5">
            <label class="form-label text-muted fw-semibold mb-1"><i class="bi bi-gitlab me-1"></i> Seleccionar Mascota</label>
            <ResourceCombobox
              v-model="selectedMascotaId"
              :items="mascotasDelCliente"
              :get-value="(m) => m.id_mascota"
              :get-label="labelMascota"
              :get-search-text="searchMascota"
              empty-text="Selecciona una mascota…"
              input-class="form-select bg-light border-0"
              :disabled="!selectedClienteId"
            />
          </div>
        </div>
      </BaseCard>
    </div>

    <div v-if="!mascota" class="col-12 mt-4 text-center">
      <div
        class="p-5 text-muted bg-white border rounded zoe-shadow-sm d-flex flex-column align-items-center justify-content-center"
        style="min-height: 40vh;"
      >
        <i class="bi bi-folder2-open display-4 text-secondary mb-3 opacity-50"></i>
        <h5 class="fw-normal">No hay expediente seleccionado</h5>
        <p class="small text-secondary mb-0">Utiliza el buscador superior para seleccionar un cliente y posteriormente a su mascota.</p>
      </div>
    </div>

    <template v-else>
      <div class="col-lg-4">
        <BaseCard title="Perfil Médico" icon="bi-info-circle" class="mb-4">
          <template #header-actions>
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" @click="abrirEditorPerfil">
              <i class="bi bi-pencil me-1"></i>Editar
            </button>
          </template>
          <div class="text-center mb-4">
            <div
              class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3"
              style="width: 80px; height: 80px; font-size: 2.5rem; font-weight: bold;"
            >
              {{ mascota.nombre.charAt(0) }}
            </div>
            <h4 class="fw-bold mb-0">{{ mascota.nombre }}</h4>
            <p class="text-muted">Expediente {{ expedienteRecord ? '#' + expedienteRecord.id_expediente : 'No generado' }}</p>
          </div>

          <ul class="list-group list-group-flush">
            <li class="list-group-item px-0 d-flex justify-content-between">
              <span class="text-muted">Sexo</span>
              <span class="fw-semibold">{{ mascota.sexo === 'M' ? 'Macho' : 'Hembra' }}</span>
            </li>
            <li class="list-group-item px-0 d-flex justify-content-between">
              <span class="text-muted">Fecha Nacimiento</span>
              <span class="fw-semibold">{{ formatDate(mascota.fecha_nacimiento) }}</span>
            </li>
            <li class="list-group-item px-0 d-flex justify-content-between">
              <span class="text-muted">Alergias</span>
              <span class="fw-semibold text-danger">{{ expedienteRecord?.alergias || 'Ninguna' }}</span>
            </li>
            <li class="list-group-item px-0">
              <span class="text-muted d-block mb-1">Notas Crónicas</span>
              <p class="mb-0 small bg-light p-2 rounded">{{ expedienteRecord?.notas_cronicas || 'Ninguna nota' }}</p>
            </li>
          </ul>
        </BaseCard>
      </div>

      <div class="col-lg-8">
        <h5 class="fw-bold text-dark mb-4">Historial Clínico (Timeline)</h5>

        <div class="py-2">
          <TimelineItem
            v-for="event in timeline"
            :key="event.timeline_key"
            :type="event.tipo_evento"
            :title="tituloTimeline(event.tipo_evento)"
            :date="formatDate(event.fecha_evento)"
          >
            <div class="mb-2">
              <div v-if="event.tipo_evento === 'Consulta'" class="mb-3 mt-1">
                <template v-if="getConsultaDetails(event.referencia_id!)">
                  <VitalSign type="weight" :value="Number(getConsultaDetails(event.referencia_id!)!.peso_kg) || 0" />
                  <VitalSign type="temp" :value="Number(getConsultaDetails(event.referencia_id!)!.temperatura_c) || 0" />
                </template>
              </div>
              <p class="mb-0 text-secondary">{{ event.resumen_evento }}</p>
            </div>

            <div
              v-if="event.tipo_evento === 'Consulta' && event.referencia_id != null && getRecetaPorConsulta(event.referencia_id)"
              class="mt-3"
            >
              <button
                type="button"
                class="btn btn-sm btn-light border text-primary"
                @click="abrirReceta(getRecetaPorConsulta(event.referencia_id)!)"
              >
                <i class="bi bi-file-earmark-medical me-1"></i> Ver receta
              </button>
            </div>
          </TimelineItem>

          <div v-if="timeline.length === 0" class="text-center p-5 text-muted bg-white rounded border">
            No hay registros en el expediente para esta mascota.
          </div>
        </div>
      </div>
    </template>

    <BModal
      v-model="perfilModalOpen"
      title="Editar perfil del expediente"
      centered
      no-footer
      body-class="pt-0"
    >
      <p class="text-muted small mb-3">
        Alergias y notas crónicas visibles en el expediente de la mascota. Si aún no existía expediente, se crea al guardar.
      </p>
      <div class="mb-3">
        <label class="form-label text-muted small mb-1">Alergias</label>
        <textarea v-model="editAlergias" class="form-control bg-light" rows="3" placeholder="Ej. Penicilina, pollo…"></textarea>
      </div>
      <div class="mb-4">
        <label class="form-label text-muted small mb-1">Notas crónicas</label>
        <textarea v-model="editNotasCronicas" class="form-control bg-light" rows="4" placeholder="Condiciones de largo plazo, seguimiento…"></textarea>
      </div>
      <div class="d-flex justify-content-end gap-2">
        <button type="button" class="btn btn-light border rounded-pill px-3" @click="perfilModalOpen = false">Cancelar</button>
        <button type="button" class="btn btn-primary rounded-pill px-4" :disabled="guardandoPerfil" @click="guardarPerfilExpediente">
          <span v-if="guardandoPerfil" class="spinner-border spinner-border-sm me-2"></span>
          Guardar
        </button>
      </div>
    </BModal>

    <BModal
      v-model="recetaModalOpen"
      title="Receta médica"
      size="lg"
      centered
      no-footer
      body-class="pt-0"
      @hidden="alCerrarRecetaModal"
    >
      <template v-if="recetaVista">
        <p v-if="recetaVista.indicaciones_generales" class="text-secondary small mb-3">
          <span class="fw-semibold text-dark d-block mb-1">Indicaciones generales</span>
          {{ recetaVista.indicaciones_generales }}
        </p>
        <p v-else class="text-muted small mb-3">Sin indicaciones generales registradas.</p>
        <h6 class="fw-bold border-bottom pb-2 mb-3">Medicamentos</h6>
        <div v-if="!recetaVista.detalles?.length" class="text-muted small">No hay líneas de medicamento en esta receta.</div>
        <div v-else class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Medicamento</th>
                <th>Dosis</th>
                <th>Frecuencia</th>
                <th>Duración</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="d in recetaVista.detalles" :key="d.id_detalle_receta">
                <td class="fw-semibold">{{ d.medicamento }}</td>
                <td>{{ d.dosis || '—' }}</td>
                <td>{{ d.frecuencia || '—' }}</td>
                <td>{{ d.duracion || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="text-end mt-4">
          <button type="button" class="btn btn-primary rounded-pill px-4" @click="recetaModalOpen = false">Cerrar</button>
        </div>
      </template>
    </BModal>
  </div>
</template>
