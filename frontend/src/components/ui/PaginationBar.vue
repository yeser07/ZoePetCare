<script setup lang="ts">
import type { PaginatedMeta } from '../../types/api';

defineProps<{
  meta: PaginatedMeta;
  disabled?: boolean;
}>();

const emit = defineEmits<{ (e: 'update:page', page: number): void }>();

const go = (meta: PaginatedMeta, p: number, disabled?: boolean) => {
  if (disabled || p < 1 || p > meta.last_page) return;
  emit('update:page', p);
};
</script>

<template>
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 pb-3">
    <small class="text-muted">
      <template v-if="meta.total === 0">Sin resultados</template>
      <template v-else>{{ meta.from ?? 0 }}–{{ meta.to ?? 0 }} de {{ meta.total }}</template>
    </small>
    <nav v-if="meta.last_page > 1" aria-label="Paginación">
      <ul class="pagination pagination-sm mb-0">
        <li class="page-item" :class="{ disabled: meta.current_page <= 1 || disabled }">
          <button type="button" class="page-link" @click="go(meta, meta.current_page - 1, disabled)">Anterior</button>
        </li>
        <li class="page-item disabled">
          <span class="page-link">{{ meta.current_page }} / {{ meta.last_page }}</span>
        </li>
        <li class="page-item" :class="{ disabled: meta.current_page >= meta.last_page || disabled }">
          <button type="button" class="page-link" @click="go(meta, meta.current_page + 1, disabled)">Siguiente</button>
        </li>
      </ul>
    </nav>
  </div>
</template>
