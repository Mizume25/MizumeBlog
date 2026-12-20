/**
 * Tiempos y curva de las animaciones hechas con `motion`. Los mismos que --motion-* en app.css:
 * si cambia uno, cambiar el otro. Nada por encima de 0,3 s: es una web de lectura.
 */
export const EASE_OUT = [0.22, 1, 0.36, 1] as const;

/** Entrada de un contenido nuevo */
export const ENTER = { duration: 0.22, ease: EASE_OUT };

/** Algo que se mueve o se despliega dentro de la página */
export const MOVE = { duration: 0.3, ease: EASE_OUT };
