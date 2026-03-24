<script setup lang="ts" generic="T">
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = withDefaults(
  defineProps<{
    items: readonly T[];
    getValue: (item: T) => number;
    getLabel: (item: T) => string;
    getSearchText?: (item: T) => string;
    placeholder?: string;
    emptyText?: string;
    disabled?: boolean;
    inputClass?: string;
    /** Primera opción que deja el modelo en `null`. */
    includeNullOption?: boolean;
    nullOptionLabel?: string;
    id?: string;
    listMaxHeight?: string;
  }>(),
  {
    placeholder: 'Escribe para buscar…',
    emptyText: 'Seleccionar…',
    includeNullOption: false,
    nullOptionLabel: '—',
    inputClass: 'form-control bg-light',
    listMaxHeight: '240px'
  }
);

const model = defineModel<number | null>({ required: true });

const isOpen = ref(false);
const inputText = ref('');
const highlightIndex = ref(0);
const rootRef = ref<HTMLElement | null>(null);
const blurTimer = ref<ReturnType<typeof setTimeout> | null>(null);

function normalize(s: string): string {
  return s
    .toLowerCase()
    .normalize('NFD')
    .replace(/\p{M}/gu, '');
}

function textForItem(item: T): string {
  return normalize(props.getSearchText?.(item) ?? props.getLabel(item));
}

const filteredItems = computed(() => {
  const q = normalize(inputText.value.trim());
  if (!q) return [...props.items];
  return props.items.filter((item) => textForItem(item).includes(q));
});

const rowCount = computed(() => {
  let n = filteredItems.value.length;
  if (props.includeNullOption) n += 1;
  return n;
});

const maxHighlight = computed(() => Math.max(0, rowCount.value - 1));

function selectedItem(): T | undefined {
  if (model.value == null) return undefined;
  return props.items.find((i) => props.getValue(i) === model.value);
}

function syncInputFromModel() {
  if (model.value == null) {
    inputText.value = props.includeNullOption ? props.nullOptionLabel : '';
    return;
  }
  const item = selectedItem();
  inputText.value = item ? props.getLabel(item) : '';
}

watch(
  () => [model.value, props.items],
  () => {
    if (!isOpen.value) syncInputFromModel();
  },
  { deep: true, immediate: true }
);

watch(
  () => props.disabled,
  (d) => {
    if (d) {
      isOpen.value = false;
      syncInputFromModel();
    }
  }
);

watch(filteredItems, () => {
  if (highlightIndex.value > maxHighlight.value) {
    highlightIndex.value = maxHighlight.value;
  }
});

watch(inputText, () => {
  if (isOpen.value) highlightIndex.value = 0;
});

const closedPlaceholder = computed(() => (isOpen.value ? props.placeholder : props.emptyText));

function clearBlurTimer() {
  if (blurTimer.value != null) {
    clearTimeout(blurTimer.value);
    blurTimer.value = null;
  }
}

function onFocus() {
  clearBlurTimer();
  if (props.disabled) return;
  isOpen.value = true;
  inputText.value = '';
  highlightIndex.value = 0;
}

function onBlur() {
  clearBlurTimer();
  blurTimer.value = setTimeout(() => {
    isOpen.value = false;
    syncInputFromModel();
    blurTimer.value = null;
  }, 180);
}

function selectNull() {
  model.value = null;
  isOpen.value = false;
  inputText.value = props.nullOptionLabel;
}

function selectItem(item: T) {
  model.value = props.getValue(item);
  isOpen.value = false;
  inputText.value = props.getLabel(item);
}

function applyHighlight() {
  if (rowCount.value === 0) return;
  if (props.includeNullOption) {
    if (highlightIndex.value === 0) {
      selectNull();
      return;
    }
    const item = filteredItems.value[highlightIndex.value - 1];
    if (item) selectItem(item);
    return;
  }
  const item = filteredItems.value[highlightIndex.value];
  if (item) selectItem(item);
}

function onKeydown(e: KeyboardEvent) {
  if (props.disabled) return;
  if (!isOpen.value && (e.key === 'ArrowDown' || e.key === 'Enter')) {
    onFocus();
    e.preventDefault();
    return;
  }
  if (!isOpen.value) return;

  if (e.key === 'Escape') {
    e.preventDefault();
    isOpen.value = false;
    syncInputFromModel();
    return;
  }
  if (e.key === 'ArrowDown') {
    e.preventDefault();
    highlightIndex.value = Math.min(highlightIndex.value + 1, maxHighlight.value);
    return;
  }
  if (e.key === 'ArrowUp') {
    e.preventDefault();
    highlightIndex.value = Math.max(highlightIndex.value - 1, 0);
    return;
  }
  if (e.key === 'Enter') {
    e.preventDefault();
    applyHighlight();
  }
}

function isRowActive(itemIndex: number): boolean {
  if (props.includeNullOption) {
    return highlightIndex.value === itemIndex + 1;
  }
  return highlightIndex.value === itemIndex;
}

function onToggleClick() {
  if (props.disabled) return;
  if (isOpen.value) {
    isOpen.value = false;
    syncInputFromModel();
  } else {
    const el = rootRef.value?.querySelector('input');
    el?.focus();
  }
}

onBeforeUnmount(() => clearBlurTimer());
</script>

<template>
  <div ref="rootRef" class="resource-combobox position-relative">
    <div class="input-group">
      <input
        :id="id"
        v-model="inputText"
        type="text"
        :class="inputClass"
        :placeholder="closedPlaceholder"
        :disabled="disabled"
        autocomplete="off"
        role="combobox"
        :aria-expanded="isOpen"
        aria-autocomplete="list"
        @focus="onFocus"
        @blur="onBlur"
        @keydown="onKeydown"
      />
      <button
        type="button"
        class="btn btn-outline-secondary px-2"
        tabindex="-1"
        :disabled="disabled"
        :aria-label="isOpen ? 'Cerrar lista' : 'Abrir lista'"
        @mousedown.prevent="onToggleClick"
      >
        <i class="bi" :class="isOpen ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
      </button>
    </div>
    <ul
      v-show="isOpen && !disabled"
      class="dropdown-menu show position-absolute w-100 shadow-sm mt-1 py-1 resource-combobox__list border"
      role="listbox"
      :style="{ maxHeight: listMaxHeight, overflowY: 'auto', zIndex: 1060 }"
    >
      <li v-if="includeNullOption">
        <button
          type="button"
          class="dropdown-item text-start"
          :class="{ active: highlightIndex === 0 }"
          @mousedown.prevent="selectNull"
        >
          {{ nullOptionLabel }}
        </button>
      </li>
      <li v-for="(item, i) in filteredItems" :key="getValue(item)">
        <button
          type="button"
          class="dropdown-item text-start text-truncate"
          :class="{ active: isRowActive(i) }"
          @mousedown.prevent="selectItem(item)"
        >
          {{ getLabel(item) }}
        </button>
      </li>
      <li v-if="filteredItems.length === 0">
        <span class="dropdown-item-text text-muted small py-2 px-3 d-block">Sin coincidencias</span>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.resource-combobox__list .dropdown-item.active {
  background-color: var(--bs-primary);
  color: var(--bs-white);
}
</style>
