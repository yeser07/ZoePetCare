import Swal from 'sweetalert2';

export type ConfirmDeleteOptions = {
  /** Título del modal */
  title?: string;
  /** Mensaje en texto plano (alternativa a html) */
  text?: string;
  /** Mensaje HTML (tiene prioridad sobre text si ambos existen) */
  html?: string;
  /** Texto del botón de confirmación (p. ej. "Sí, cancelar") */
  confirmButtonText?: string;
  /** Color del botón de confirmación (hex) */
  confirmButtonColor?: string;
};

/**
 * Diálogo de confirmación para eliminar (SweetAlert2).
 * @returns true si el usuario confirma
 */
export async function confirmDelete(options: ConfirmDeleteOptions): Promise<boolean> {
  const {
    title = '¿Eliminar?',
    text,
    html,
    confirmButtonText = 'Sí, eliminar',
    confirmButtonColor = '#dc3545'
  } = options;

  const result = await Swal.fire({
    title,
    ...(html ? { html } : { text: text ?? 'Esta acción no se puede deshacer fácilmente.' }),
    icon: 'warning',
    showCancelButton: true,
    focusCancel: true,
    confirmButtonText,
    cancelButtonText: 'Cancelar',
    confirmButtonColor,
    cancelButtonColor: '#6c757d',
    reverseButtons: true,
    buttonsStyling: true
  });

  return result.isConfirmed;
}
