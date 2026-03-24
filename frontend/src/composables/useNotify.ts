import Swal from 'sweetalert2';

const BASE_TOAST = {
  toast: true,
  position: 'top-end' as const,
  showConfirmButton: false,
  timer: 2600,
  timerProgressBar: true
};

export function useNotify() {
  const success = (title: string) => Swal.fire({ ...BASE_TOAST, icon: 'success', title });
  const warning = (title: string) => Swal.fire({ ...BASE_TOAST, icon: 'warning', title });
  const error = (title: string) => Swal.fire({ ...BASE_TOAST, icon: 'error', title });
  const info = (title: string) => Swal.fire({ ...BASE_TOAST, icon: 'info', title });

  return { success, warning, error, info };
}
