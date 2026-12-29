import { HttpErrorResponse } from '@angular/common/http';

export function apiErrorMessage(error: unknown, fallback: string): string {
  if (error instanceof HttpErrorResponse) {
    const errors = error.error?.errors;
    if (errors && typeof errors === 'object') {
      const field = Object.values(errors as Record<string, string[]>)[0]?.[0];
      if (field) return field;
    }

    if (error.status === 401 || error.status === 419) return 'Vuelve a iniciar sesión y repite la operación.';
    if (error.status === 403) return 'Esta operación requiere acceso de administración.';
    if (error.status === 429) return 'Se han realizado demasiados intentos. Prueba dentro de un minuto.';
  }

  return fallback;
}
