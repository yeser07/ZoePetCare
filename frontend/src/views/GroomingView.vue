<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import { BModal } from 'bootstrap-vue-next';
import BaseCard from '../components/ui/BaseCard.vue';
import PaginationBar from '../components/ui/PaginationBar.vue';
import ResourceCombobox from '../components/ui/ResourceCombobox.vue';
import { labelCliente, labelMascota, searchCliente, searchMascota } from '../composables/entityLabels';
import type { Cliente, Mascota } from '../types';
import type { PaginatedMeta } from '../types/api';
import { useNotify } from '../composables/useNotify';
import { confirmDelete } from '../composables/useConfirmDelete';
import { useAuthStore } from '../stores/auth';
import { ROLE_IDS } from '../constants/roles';
import { ApiError } from '../services/apiClient';
import {
  abrirJornadaRequest,
  cerrarJornadaRequest,
  crearGroomingRequest,
  getGroomingByDate,
  getJornadasGrooming,
  marcarGroomingCompletadoRequest,
  groomingNotas,
  type GroomingApiItem,
  type JornadaApiItem
} from '../services/groomingService';
import {
  fetchClientes,
  fetchMascotas,
  fetchReservasGrooming,
  createReservaGrooming,
  cancelarReservaGrooming,
  type ReservaGroomingRow
} from '../services/petCareResources';

/** Fecha local YYYY-MM-DD (evita desfase UTC de toISOString). */
function ymdLocal(d = new Date()): string {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

/** Normaliza respuesta API (date, datetime ISO u objeto) a YYYY-MM-DD local. */
function toYmdApi(value: unknown): string {
  if (value == null) return '';
  if (typeof value === 'object' && value !== null && 'date' in value) {
    return toYmdApi((value as { date: unknown }).date);
  }
  const s = String(value).trim();
  if (/^\d{4}-\d{2}-\d{2}/.test(s)) return s.slice(0, 10);
  const d = new Date(s);
  if (!Number.isNaN(d.getTime())) return ymdLocal(d);
  return '';
}

function estadoJornadaEsAbierta(estado: unknown): boolean {
  return String(estado ?? '')
    .trim()
    .toLowerCase()
    .replace(/\s+/g, ' ') === 'abierta';
}

const authStore = useAuthStore();

const esRolGrooming = computed(() => authStore.user?.id_rol === ROLE_IDS.GROOMING);

/** Solo administrador abre/cierra jornada; grooming opera turnos cuando ya está abierta. */
const puedeAbrirCerrarJornada = computed(() => authStore.user?.id_rol !== ROLE_IDS.GROOMING);

/** Mínimo para `datetime-local` al programar cita (rol grooming: solo futuro, validado también en API). */
const fechaHoraMinLocal = computed(() => {
  const d = new Date();
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
  return d.toISOString().slice(0, 16);
});

const clientes = ref<Cliente[]>([]);
const mascotas = ref<Mascota[]>([]);
const reservasList = ref<ReservaGroomingRow[]>([]);
const reservasMeta = ref<PaginatedMeta | null>(null);
const reservasPage = ref(1);
const busquedaReservas = ref('');
const busquedaReservasDebounced = ref('');
let debReservas: ReturnType<typeof setTimeout> | null = null;
const loadingReservas = ref(false);

/** Jornadas recientes cargadas en bloque para resolver «hoy» y estado abierto/cerrado. */
const jornadasContext = ref<JornadaApiItem[]>([]);
const jornadasTableRows = ref<JornadaApiItem[]>([]);
const jornadasTableMeta = ref<PaginatedMeta | null>(null);
const jornadasTablePage = ref(1);
const loadingJornadasTable = ref(false);

const backendTurnos = ref<GroomingApiItem[]>([]);
const turnosMeta = ref<PaginatedMeta | null>(null);
const turnosPage = ref(1);
const busquedaTurnos = ref('');
const busquedaTurnosDebounced = ref('');
let debTurnos: ReturnType<typeof setTimeout> | null = null;
const loadingTurnos = ref(false);

const selectedClienteId = ref<number | null>(null);
const isModalOpen = ref(false);
const isReservaModalOpen = ref(false);

const formData = ref({
  id_mascota: null as number | null,
  tipo_servicio: 'Baño y Corte',
  notas_estetica: '',
  id_reserva: null as number | null
});

watch(selectedClienteId, () => {
  formData.value.id_mascota = null;
  formData.value.id_reserva = null;
});

const reservaFormData = ref({
  id_mascota: null as number | null,
  fecha_hora: '',
  motivo: ''
});

watch(isReservaModalOpen, (isOpen) => {
  if (isOpen) {
    reservaFormData.value = { id_mascota: null, fecha_hora: '', motivo: '' };
    selectedClienteId.value = null;
  }
});

watch(busquedaReservas, (v) => {
  if (debReservas) clearTimeout(debReservas);
  debReservas = setTimeout(() => {
    busquedaReservasDebounced.value = v.trim();
    reservasPage.value = 1;
    void loadReservas();
  }, 400);
});
watch(reservasPage, () => {
  void loadReservas();
});

watch(busquedaTurnos, (v) => {
  if (debTurnos) clearTimeout(debTurnos);
  debTurnos = setTimeout(() => {
    busquedaTurnosDebounced.value = v.trim();
    turnosPage.value = 1;
    void loadTurnosHoy();
  }, 400);
});
watch(turnosPage, () => {
  void loadTurnosHoy();
});
watch(jornadasTablePage, () => {
  void loadJornadasTable();
});

const mascotasDelCliente = computed(() => {
  if (!selectedClienteId.value) return [];
  return mascotas.value.filter((m) => m.id_cliente === selectedClienteId.value);
});

const today = computed(() => ymdLocal());

/** Jornada cuya fecha operativa coincide con hoy (cualquier estado). */
const jornadaActual = computed(() => {
  const t = today.value;
  return jornadasContext.value.find((j) => toYmdApi(j.fecha_operativa) === t) || null;
});

/** Habilita «Nuevo grooming» e «Iniciar grooming» (misma condición). */
const jornadaAbierta = computed(() => {
  const j = jornadaActual.value;
  if (j && estadoJornadaEsAbierta(j.estado)) return true;
  // Respaldo: si la fecha de la jornada no alineó con «hoy» pero ya hay turnos del día, usar id_jornada
  const t = today.value;
  for (const g of backendTurnos.value) {
    if (toYmdApi(g.fecha_servicio) !== t) continue;
    const jr = jornadasContext.value.find((x) => Number(x.id_jornada) === Number(g.id_jornada));
    if (jr && estadoJornadaEsAbierta(jr.estado)) return true;
  }
  return false;
});

/** Ya hay fila de jornada para hoy (abierta o cerrada): no se puede abrir otra por UNIQUE en BD. */
const puedeAbrirJornada = computed(() => !jornadaActual.value);

const reservasPendientes = computed(() => {
  return reservasList.value
    .filter((r) => {
      if (!selectedClienteId.value) return true;
      const m = r.mascota || mascotas.value.find((x) => x.id_mascota === r.id_mascota);
      return m?.id_cliente === selectedClienteId.value;
    })
    .map((r) => {
      const m = r.mascota || mascotas.value.find((x) => x.id_mascota === r.id_mascota);
      return {
        ...r,
        mascota: m || ({ id_mascota: r.id_mascota, nombre: 'Desconocido', id_cliente: 0 } as Mascota)
      };
    });
});

type TurnoRow = GroomingApiItem & { notas_estetica: string; mascota: Mascota };

const turnosHoy = computed((): TurnoRow[] => {
  return backendTurnos.value
    .map((g) => ({
      ...g,
      notas_estetica: groomingNotas(g),
      mascota: g.mascota || mascotas.value.find((m) => m.id_mascota === g.id_mascota) || ({ id_mascota: g.id_mascota, nombre: 'Desconocido', id_cliente: 0 } as Mascota)
    }))
    .sort((a, b) => a.numero_turno - b.numero_turno);
});

const isSubmitting = ref(false);
const cancelandoReservaId = ref<number | null>(null);
const completandoGroomingId = ref<number | null>(null);
const notify = useNotify();

const loadCatalogos = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    const [c, m] = await Promise.all([
      fetchClientes({ soloActivos: true }),
      fetchMascotas({ soloActivos: true })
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
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

const loadReservas = async () => {
  if (!authStore.isAuthenticated) return;
  loadingReservas.value = true;
  try {
    const pr = await fetchReservasGrooming({
      estado: 'Programada',
      page: reservasPage.value,
      per_page: 12,
      q: busquedaReservasDebounced.value || undefined
    });
    reservasList.value = pr.data;
    reservasMeta.value = pr.meta;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  } finally {
    loadingReservas.value = false;
  }
};

const loadJornadasContext = async () => {
  if (!authStore.isAuthenticated) return;
  try {
    const pr = await getJornadasGrooming({ page: 1, per_page: 120 });
    jornadasContext.value = pr.data;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  }
};

const loadJornadasTable = async () => {
  if (!authStore.isAuthenticated) return;
  loadingJornadasTable.value = true;
  try {
    const pr = await getJornadasGrooming({
      page: jornadasTablePage.value,
      per_page: 10
    });
    jornadasTableRows.value = pr.data;
    jornadasTableMeta.value = pr.meta;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  } finally {
    loadingJornadasTable.value = false;
  }
};

const loadTurnosHoy = async () => {
  if (!authStore.isAuthenticated) return;
  loadingTurnos.value = true;
  try {
    const pr = await getGroomingByDate(today.value, {
      page: turnosPage.value,
      per_page: 25,
      q: busquedaTurnosDebounced.value || undefined
    });
    backendTurnos.value = pr.data;
    turnosMeta.value = pr.meta;
  } catch (e) {
    if (e instanceof ApiError) notify.error(e.message);
  } finally {
    loadingTurnos.value = false;
  }
};

const loadAll = async () => {
  if (!authStore.isAuthenticated) return;
  await loadCatalogos();
  await Promise.all([loadReservas(), loadJornadasContext(), loadJornadasTable(), loadTurnosHoy()]);
};

onMounted(() => {
  void loadAll();
});

const abrirJornada = async () => {
  if (jornadaActual.value) {
    return notify.warning('La jornada de hoy ya fue abierta.');
  }
  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');
  try {
    const j = await abrirJornadaRequest(today.value);
    jornadasContext.value = [j, ...jornadasContext.value.filter((x) => x.id_jornada !== j.id_jornada)];
    if (jornadasTablePage.value === 1) void loadJornadasTable();
    notify.success('Jornada de grooming abierta.');
  } catch (error) {
    notify.error(error instanceof ApiError ? error.message : 'No se pudo abrir la jornada.');
  }
};

const cerrarJornada = async () => {
  if (!jornadaActual.value) return notify.warning('No existe una jornada abierta hoy.');
  if (jornadaActual.value.estado === 'Cerrada') return notify.warning('La jornada de hoy ya está cerrada.');
  const pendientes = backendTurnos.value.some((g) => g.estado === 'En Proceso');
  if (pendientes) {
    return notify.warning('No puedes cerrar la jornada con turnos en proceso.');
  }
  if (!authStore.isAuthenticated) return;
  try {
    await cerrarJornadaRequest(today.value);
    await loadJornadasContext();
    await loadJornadasTable();
    notify.success('Jornada de grooming cerrada.');
  } catch (error) {
    notify.error(error instanceof ApiError ? error.message : 'No se pudo cerrar la jornada.');
  }
};

const formatDateTime = (isoDate: string | null) => {
  if (!isoDate) return 'N/A';
  const d = new Date(isoDate);
  return d.toLocaleDateString() + ' ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

const getUsuarioNombre = (idUsuario: number | null) => {
  if (!idUsuario) return 'N/A';
  const j = jornadaActual.value;
  if (j?.id_usuario_apertura === idUsuario && j.aperturador) return j.aperturador.name;
  if (j?.id_usuario_cierre === idUsuario && j.cerrador) return j.cerrador.name;
  return `Usuario #${idUsuario}`;
};

const openNuevoGroomingSinCita = () => {
  if (!jornadaAbierta.value) {
    return notify.warning(
      puedeAbrirCerrarJornada.value
        ? 'Debes abrir la jornada de grooming para registrar turnos sin cita.'
        : 'Un administrador debe abrir la jornada del día para registrar turnos sin cita.'
    );
  }
  formData.value = {
    id_mascota: null,
    tipo_servicio: 'Baño y Corte',
    notas_estetica: '',
    id_reserva: null
  };
  selectedClienteId.value = null;
  isModalOpen.value = true;
};

const jalarReserva = (reserva: ReservaGroomingRow & { mascota: Mascota }) => {
  if (!jornadaAbierta.value) {
    return notify.warning('Debes abrir la jornada antes de iniciar un grooming.');
  }
  selectedClienteId.value = reserva.mascota.id_cliente;
  formData.value.id_mascota = reserva.id_mascota;
  formData.value.tipo_servicio = 'Baño y Corte';
  formData.value.notas_estetica = reserva.motivo || '';
  formData.value.id_reserva = reserva.id_reserva;
  isModalOpen.value = true;
};

const cancelarReserva = async (reserva: ReservaGroomingRow) => {
  const ok = await confirmDelete({
    title: '¿Cancelar esta reserva?',
    text: 'La cita quedará como Cancelada y desaparecerá de las reservas pendientes.',
    confirmButtonText: 'Sí, cancelar',
    confirmButtonColor: '#dc3545'
  });
  if (!ok || !authStore.isAuthenticated) return;
  cancelandoReservaId.value = reserva.id_reserva;
  try {
    await cancelarReservaGrooming(reserva.id_reserva);
    await loadReservas();
    notify.success('Reserva cancelada.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo cancelar la reserva.');
  } finally {
    cancelandoReservaId.value = null;
  }
};

const submitForm = async () => {
  if (!jornadaAbierta.value) {
    return notify.warning(
      puedeAbrirCerrarJornada.value
        ? 'Debes abrir la jornada de grooming para registrar turnos.'
        : 'Un administrador debe abrir la jornada del día para registrar turnos.'
    );
  }
  if (!selectedClienteId.value) return notify.warning('Selecciona un cliente.');
  if (!formData.value.id_mascota) return notify.warning('Selecciona una mascota.');
  if (!authStore.isAuthenticated) return notify.error('Sesión no válida.');
  isSubmitting.value = true;
  try {
    const idReserva = formData.value.id_reserva;
    await crearGroomingRequest({
      id_mascota: formData.value.id_mascota!,
      fecha_servicio: today.value,
      tipo_servicio: formData.value.tipo_servicio,
      notas_estetica: formData.value.notas_estetica || undefined,
      ...(idReserva != null ? { id_reserva: idReserva } : {})
    });
    await loadTurnosHoy();
    if (idReserva != null) await loadReservas();
    isModalOpen.value = false;
    selectedClienteId.value = null;
    formData.value = { id_mascota: null, tipo_servicio: 'Baño y Corte', notas_estetica: '', id_reserva: null };
    notify.success('Turno de grooming registrado exitosamente.');
  } catch (error) {
    notify.error(error instanceof ApiError ? error.message : 'No se pudo registrar el turno.');
  } finally {
    isSubmitting.value = false;
  }
};

const submitReservaForm = async () => {
  if (!selectedClienteId.value) return notify.warning('Selecciona un cliente.');
  if (!reservaFormData.value.id_mascota) return notify.warning('Selecciona una mascota.');
  if (!reservaFormData.value.fecha_hora) return notify.warning('Ingresa fecha y hora para la reserva.');
  if (!authStore.isAuthenticated) return;
  isSubmitting.value = true;
  try {
    await createReservaGrooming({
      id_mascota: reservaFormData.value.id_mascota!,
      fecha_hora: reservaFormData.value.fecha_hora,
      motivo: reservaFormData.value.motivo || null
    });
    reservasPage.value = 1;
    await loadReservas();
    isReservaModalOpen.value = false;
    notify.success('Reserva de grooming programada con éxito.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo crear la reserva.');
  } finally {
    isSubmitting.value = false;
  }
};

const getStatusBadgeClass = (status: string) => {
  switch (status) {
    case 'En Proceso':
      return 'bg-warning text-dark';
    case 'Completada':
      return 'bg-success text-white';
    case 'Cancelada':
      return 'bg-danger text-white';
    default:
      return 'bg-secondary text-white';
  }
};

const marcarTurnoComoCompletado = async (turno: GroomingApiItem) => {
  if (turno.estado !== 'En Proceso') return;
  const ok = await confirmDelete({
    title: '¿Marcar servicio como completado?',
    text: `Se marcará el turno #${turno.numero_turno} (${turno.mascota?.nombre ?? 'mascota'}) como Completada.`,
    confirmButtonText: 'Sí, completar',
    confirmButtonColor: '#198754'
  });
  if (!ok || !authStore.isAuthenticated) return;
  completandoGroomingId.value = turno.id_grooming;
  try {
    const actualizado = await marcarGroomingCompletadoRequest(turno.id_grooming);
    backendTurnos.value = backendTurnos.value.map((g) =>
      g.id_grooming === actualizado.id_grooming ? actualizado : g
    );
    notify.success('Servicio marcado como completado.');
  } catch (e) {
    notify.error(e instanceof ApiError ? e.message : 'No se pudo actualizar el estado.');
  } finally {
    completandoGroomingId.value = null;
  }
};
</script>

<template>
  <div class="row g-4">
    <div class="col-lg-12">
      <BaseCard title="Reservas Pendientes de Grooming" icon="bi-calendar-event" class="mb-4" :noPadding="true">
        <template #header-actions>
          <div class="d-flex flex-wrap gap-2">
            <template v-if="puedeAbrirCerrarJornada">
              <button
                type="button"
                class="btn btn-sm btn-primary rounded-pill px-3"
                :disabled="!puedeAbrirJornada"
                :title="
                  jornadaAbierta
                    ? 'La jornada de hoy ya está abierta.'
                    : jornadaActual
                      ? 'Ya existe una jornada registrada para hoy (cerrada). No se puede abrir otra.'
                      : 'Abrir jornada operativa del día'
                "
                @click="abrirJornada"
              >
                <i class="bi bi-play-circle me-1"></i> Abrir Jornada
              </button>
              <button
                v-if="jornadaAbierta"
                type="button"
                class="btn btn-sm btn-outline-danger rounded-pill px-3"
                @click="cerrarJornada"
              >
                <i class="bi bi-stop-circle me-1"></i> Cerrar Jornada
              </button>
            </template>
            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" @click="isReservaModalOpen = true">
              <i class="bi bi-calendar-plus me-1"></i> Programar Cita Futura
            </button>
            <button
              type="button"
              class="btn btn-sm btn-success rounded-pill px-3"
              :disabled="!jornadaAbierta"
              :title="
                jornadaAbierta
                  ? ''
                  : puedeAbrirCerrarJornada
                    ? 'Abre la jornada del día para registrar turnos sin cita.'
                    : 'Un administrador debe abrir la jornada del día para registrar turnos sin cita.'
              "
              @click="openNuevoGroomingSinCita"
            >
              <i class="bi bi-plus-circle me-1"></i> Nuevo Grooming (Sin Cita)
            </button>
          </div>
        </template>
        <div class="px-3 pt-2 d-flex flex-wrap align-items-center gap-2">
          <input
            v-model="busquedaReservas"
            type="search"
            class="form-control form-control-sm rounded-pill"
            style="max-width: 260px"
            placeholder="Buscar por mascota o motivo…"
            aria-label="Buscar reservas"
          />
        </div>
        <PaginationBar
          v-if="reservasMeta"
          :meta="reservasMeta"
          :disabled="loadingReservas"
          @update:page="reservasPage = $event"
        />
        <div v-if="!jornadaActual" class="px-3 pt-3">
          <div class="alert alert-warning py-2 mb-3">
            <template v-if="puedeAbrirCerrarJornada">No hay jornada abierta hoy. Abre jornada para iniciar turnos.</template>
            <template v-else>No hay jornada abierta hoy. Un administrador debe abrir la jornada para poder registrar turnos.</template>
          </div>
        </div>
        <div v-else-if="!jornadaAbierta" class="px-3 pt-3">
          <div class="alert alert-info py-2 mb-3">La jornada de hoy está cerrada. No se pueden registrar nuevos turnos.</div>
        </div>
        <div class="row g-3 p-3">
          <div v-if="reservasPendientes.length === 0" class="p-4 text-center text-muted small w-100">
            No hay reservas de grooming pendientes para hoy.
          </div>
          <div v-for="r in reservasPendientes" :key="r.id_reserva" class="col-md-6 col-xl-4">
            <div class="reserva-card h-100 p-3 border rounded-3">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                  <h6 class="mb-1 fw-bold text-primary">{{ r.mascota.nombre }}</h6>
                  <small class="text-muted d-block"
                    >{{ new Date(r.fecha_hora).toLocaleDateString() }}
                    {{ new Date(r.fecha_hora).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}</small
                  >
                </div>
                <span class="badge bg-info bg-opacity-10 text-info fw-normal border border-info border-opacity-25">Programada</span>
              </div>
              <p class="small text-muted mb-3 text-truncate">{{ r.motivo || 'Sin notas' }}</p>
              <div class="d-flex flex-wrap gap-2">
                <button
                  type="button"
                  class="btn btn-sm btn-outline-primary rounded-pill px-3"
                  :disabled="!jornadaAbierta || cancelandoReservaId === r.id_reserva"
                  :title="
                    jornadaAbierta
                      ? ''
                      : puedeAbrirCerrarJornada
                        ? 'Abre la jornada del día para iniciar el grooming de esta reserva.'
                        : 'Un administrador debe abrir la jornada para iniciar el grooming de esta reserva.'
                  "
                  @click="jalarReserva(r)"
                >
                  <i class="bi bi-arrow-right-circle me-1"></i> Iniciar Grooming
                </button>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-danger rounded-pill px-3"
                  :disabled="cancelandoReservaId === r.id_reserva"
                  title="Cancelar cita programada"
                  @click="cancelarReserva(r)"
                >
                  <span
                    v-if="cancelandoReservaId === r.id_reserva"
                    class="spinner-border spinner-border-sm me-1"
                    role="status"
                  ></span>
                  <i v-else class="bi bi-x-lg me-1"></i>
                  Cancelar reserva
                </button>
              </div>
            </div>
          </div>
        </div>
      </BaseCard>
    </div>

    <div class="col-lg-12">
      <BaseCard title="Control de Jornada" icon="bi-clock-history" :noPadding="true">
        <div class="p-3">
          <div v-if="jornadaActual" class="row g-3">
            <div class="col-md-3">
              <small class="text-muted d-block">Estado</small>
              <span class="badge rounded-pill" :class="jornadaAbierta ? 'bg-success' : 'bg-secondary'">
                {{ jornadaActual.estado }}
              </span>
            </div>
            <div class="col-md-3">
              <small class="text-muted d-block">Apertura</small>
              <strong>{{ formatDateTime(jornadaActual.fecha_apertura) }}</strong>
            </div>
            <div class="col-md-3">
              <small class="text-muted d-block">Cierre</small>
              <strong>{{ formatDateTime(jornadaActual.fecha_cierre) }}</strong>
            </div>
            <div class="col-md-3">
              <small class="text-muted d-block">Responsables</small>
              <div class="small">Abre: {{ getUsuarioNombre(jornadaActual.id_usuario_apertura) }}</div>
              <div class="small">Cierra: {{ getUsuarioNombre(jornadaActual.id_usuario_cierre) }}</div>
            </div>
          </div>
          <div v-else class="text-muted small">Aún no existe jornada para hoy.</div>

          <div v-if="jornadaAbierta && puedeAbrirCerrarJornada" class="mt-3 d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill" @click="cerrarJornada">
              <i class="bi bi-stop-circle me-1"></i> Cerrar jornada del día
            </button>
          </div>
        </div>

        <PaginationBar
          v-if="jornadasTableMeta"
          :meta="jornadasTableMeta"
          :disabled="loadingJornadasTable"
          @update:page="jornadasTablePage = $event"
        />
        <div class="table-responsive border-top">
          <table class="table table-sm align-middle mb-0">
            <thead class="bg-light">
              <tr>
                <th class="ps-3 text-muted border-bottom-0">Fecha</th>
                <th class="text-muted border-bottom-0">Estado</th>
                <th class="text-muted border-bottom-0">Apertura</th>
                <th class="text-muted border-bottom-0">Cierre</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="jornadasTableRows.length === 0">
                <td colspan="4" class="text-center py-3 text-muted">Sin jornadas registradas.</td>
              </tr>
              <tr v-for="j in jornadasTableRows" :key="j.id_jornada">
                <td class="ps-3">{{ j.fecha_operativa }}</td>
                <td>
                  <span class="badge rounded-pill" :class="j.estado === 'Abierta' ? 'bg-success' : 'bg-secondary'">
                    {{ j.estado }}
                  </span>
                </td>
                <td>{{ formatDateTime(j.fecha_apertura) }}</td>
                <td>{{ formatDateTime(j.fecha_cierre) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
    </div>

    <div class="col-lg-12">
      <BaseCard title="Agenda de Hoy" icon="bi-calendar-check" :noPadding="true">
        <div class="px-3 pt-3 d-flex flex-wrap align-items-center gap-2">
          <input
            v-model="busquedaTurnos"
            type="search"
            class="form-control form-control-sm rounded-pill"
            style="max-width: 260px"
            placeholder="Buscar mascota o servicio…"
            aria-label="Buscar turnos del día"
          />
        </div>
        <PaginationBar
          v-if="turnosMeta"
          :meta="turnosMeta"
          :disabled="loadingTurnos"
          @update:page="turnosPage = $event"
        />
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="bg-light">
              <tr>
                <th class="ps-4 text-muted border-bottom-0">Turno</th>
                <th class="text-muted border-bottom-0">Mascota</th>
                <th class="text-muted border-bottom-0">Servicio</th>
                <th class="text-muted border-bottom-0 text-center">Estado</th>
                <th class="text-muted border-bottom-0 text-end pe-4">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="turnosHoy.length === 0">
                <td colspan="5" class="text-center py-4 text-muted">No hay turnos registrados para hoy.</td>
              </tr>
              <tr v-for="t in turnosHoy.slice().reverse()" :key="t.id_grooming">
                <td class="ps-4"><h5 class="mb-0 fw-bold text-success">#{{ t.numero_turno }}</h5></td>
                <td>
                  <h6 class="mb-0 fw-bold">{{ t.mascota.nombre }}</h6>
                  <small class="text-muted text-truncate d-inline-block" style="max-width: 150px;">{{
                    t.notas_estetica || 'Sin notas'
                  }}</small>
                </td>
                <td>{{ t.tipo_servicio }}</td>
                <td class="text-center">
                  <span class="badge rounded-pill fw-normal" :class="getStatusBadgeClass(t.estado)">{{ t.estado }}</span>
                </td>
                <td class="text-end pe-4">
                  <button
                    v-if="t.estado === 'En Proceso'"
                    type="button"
                    class="btn btn-sm btn-success rounded-pill px-3"
                    :disabled="completandoGroomingId === t.id_grooming"
                    title="Marcar el servicio como finalizado"
                    @click="marcarTurnoComoCompletado(t)"
                  >
                    <span
                      v-if="completandoGroomingId === t.id_grooming"
                      class="spinner-border spinner-border-sm me-1"
                      role="status"
                    ></span>
                    <i v-else class="bi bi-check-lg me-1"></i>
                    Completar
                  </button>
                  <span v-else class="text-muted small">—</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
    </div>
  </div>

  <BModal v-model="isModalOpen" title="Registrar Servicio de Grooming" no-footer size="lg" body-class="p-0">
      <div class="p-4">
        <form novalidate @submit.prevent="submitForm">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label text-muted mb-1">Cliente (Dueño)</label>
              <ResourceCombobox
                v-model="selectedClienteId"
                :items="clientes"
                :get-value="(c) => c.id_cliente"
                :get-label="labelCliente"
                :get-search-text="searchCliente"
                empty-text="Seleccionar cliente…"
              />
            </div>

            <div class="col-md-6 mb-3">
              <label class="form-label text-muted mb-1">Mascota</label>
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

            <div class="col-md-12 mb-3">
              <label class="form-label text-muted mb-1">Tipo de Servicio</label>
              <select v-model="formData.tipo_servicio" class="form-select bg-light">
                <option value="Baño Básico">Baño Básico</option>
                <option value="Baño y Corte">Baño y Corte Completo</option>
                <option value="Corte de Uñas">Solo Corte de Uñas</option>
                <option value="Spa Premium">Spa Premium</option>
              </select>
            </div>

            <div class="col-md-12 mb-4">
              <label class="form-label text-muted mb-1">Notas Estéticas</label>
              <textarea v-model="formData.notas_estetica" class="form-control bg-light" rows="3" placeholder="Ej. No cortar mucho el flequillo..."></textarea>
            </div>
          </div>

          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold" :disabled="isSubmitting">
              <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
              {{ formData.id_reserva ? 'Iniciar Grooming Reservado' : 'Iniciar Servicio' }}
            </button>
          </div>
        </form>
      </div>
    </BModal>

    <BModal v-model="isReservaModalOpen" title="Programar Nueva Cita de Grooming" no-footer size="lg" body-class="p-0">
      <div class="p-4">
        <form novalidate @submit.prevent="submitReservaForm">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label text-muted mb-1">Cliente (Dueño) *</label>
              <ResourceCombobox
                v-model="selectedClienteId"
                :items="clientes"
                :get-value="(c) => c.id_cliente"
                :get-label="labelCliente"
                :get-search-text="searchCliente"
                empty-text="Seleccionar cliente…"
              />
            </div>

            <div class="col-md-6 mb-3">
              <label class="form-label text-muted mb-1">Mascota *</label>
              <ResourceCombobox
                v-model="reservaFormData.id_mascota"
                :items="mascotasDelCliente"
                :get-value="(m) => m.id_mascota"
                :get-label="labelMascota"
                :get-search-text="searchMascota"
                empty-text="Seleccionar mascota…"
                :disabled="!selectedClienteId"
              />
            </div>

            <div class="col-md-12 mb-3">
              <label class="form-label text-muted mb-1">Fecha y Hora Anticipada *</label>
              <input
                v-model="reservaFormData.fecha_hora"
                type="datetime-local"
                class="form-control bg-light"
                required
                :min="esRolGrooming ? fechaHoraMinLocal : undefined"
              />
            </div>

            <div class="col-md-12 mb-4">
              <label class="form-label text-muted mb-1">Motivo / Notas Especiales</label>
              <textarea v-model="reservaFormData.motivo" class="form-control bg-light" rows="3" placeholder="Ej. Cambio de look, limpieza profunda..."></textarea>
            </div>
          </div>

          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold" :disabled="isSubmitting">
              <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span>
              <i class="bi bi-bookmark-plus me-1"></i> Confirmar Cita
            </button>
          </div>
        </form>
      </div>
  </BModal>
</template>

<style scoped>
.reserva-card {
  background: rgba(255, 255, 255, 0.02);
  border-color: rgba(148, 163, 184, 0.25) !important;
}

[data-bs-theme='dark'] .reserva-card {
  background: rgba(30, 41, 59, 0.55);
  border-color: rgba(71, 85, 105, 0.6) !important;
}
</style>
