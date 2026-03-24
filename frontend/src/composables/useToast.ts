import { ref } from 'vue';

export interface ToastConfig {
  id: number;
  message: string;
  type?: 'success' | 'danger' | 'warning' | 'info';
  duration?: number;
}

const toasts = ref<ToastConfig[]>([]);
let nextId = 0;

export function useToast() {
  const addToast = (message: string, type: ToastConfig['type'] = 'success', duration = 3000) => {
    const id = nextId++;
    toasts.value.push({ id, message, type, duration });
    
    setTimeout(() => {
      removeToast(id);
    }, duration);
  };

  const removeToast = (id: number) => {
    const index = toasts.value.findIndex((t: ToastConfig) => t.id === id);
    if (index !== -1) {
      toasts.value.splice(index, 1);
    }
  };

  return { toasts, addToast, removeToast };
}
