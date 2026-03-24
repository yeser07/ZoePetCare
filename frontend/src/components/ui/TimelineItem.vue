<script setup lang="ts">
defineProps<{
  date: string;
  /** Valor desde API (p. ej. Consulta, Hospitalizacion, Grooming). */
  type: string;
  title: string;
}>();

const getIcon = (t: string) => {
  if (t === 'Consulta') return 'bi-stethoscope text-primary';
  if (t === 'Grooming') return 'bi-scissors text-success';
  if (t === 'Vacunacion') return 'bi-syringe text-info';
  if (t === 'Desparasitacion') return 'bi-shield-plus text-warning';
  return 'bi-heart-pulse text-danger';
};

const getBgColor = (t: string) => {
  if (t === 'Consulta') return 'bg-primary bg-opacity-10';
  if (t === 'Grooming') return 'bg-success bg-opacity-10';
  if (t === 'Vacunacion') return 'bg-info bg-opacity-10';
  if (t === 'Desparasitacion') return 'bg-warning bg-opacity-25';
  return 'bg-danger bg-opacity-10';
};
</script>

<template>
  <div class="position-relative mb-4 ps-5">
    <!-- Timeline Dot -->
    <div class="position-absolute start-0 translate-middle-x rounded-circle d-flex align-items-center justify-content-center zoe-shadow" 
         :class="getBgColor(type)" 
         style="width: 40px; height: 40px; margin-left: 20px; z-index: 2; background-color: white">
      <i :class="['bi fs-5', getIcon(type)]"></i>
    </div>
    
    <!-- Timeline Line Connector -->
    <div class="position-absolute border-start border-2 border-light z-n1" 
         style="top: 40px; bottom: -20px; left: 20px;"></div>

    <div class="card border-0 shadow-sm rounded-4 mb-0">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="mb-0 fw-bold">{{ title }}</h6>
          <small class="text-muted"><i class="bi bi-calendar-event me-1"></i> {{ date }}</small>
        </div>
        <slot></slot>
      </div>
    </div>
  </div>
</template>
