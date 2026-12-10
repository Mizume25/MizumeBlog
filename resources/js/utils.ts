import Swal from 'sweetalert2';





// Creamos una versión personalizada de SweetAlert2 con tus colores
const MySwal = Swal.mixin({
    customClass: {
        confirmButton: 'px-4 py-2 bg-red-600 text-white rounded-md mx-2 hover:bg-red-700 transition-colors',
        cancelButton: 'px-4 py-2 bg-[#4a3728] text-white rounded-md mx-2 hover:bg-[#5a4738] transition-colors',
        popup: 'rounded-xl border border-[#4a3728]/50 shadow-2xl'
    },
    buttonsStyling: false, // Desactivamos el estilo por defecto para usar Tailwind
    background: '#1a1a1a',
    color: '#fff',
});

/**
 * Función reutilizable para confirmar eliminaciones
 */
export const confirmDelete = (title : string, text : string, onConfirm: () => void, onAfter?: () => void ) => {
    MySwal.fire({
        title: title || '¿Estás seguro?',
        text: text || 'Esta acción no se puede deshacer.',
        icon: 'warning',
        iconColor: '#ef4444',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            onConfirm();
            onAfter?.();
        }
    });
};






export interface Rutas {
    id:number,
    titulo:string
}



/** Entrada de /backups/posts.json (solo los campos que se leen) */
type PostBackup = { id: number; titulo: string; publicado: boolean };

//Nombres aleatorios
/**
 * Confirmación genérica (misma ventana que confirmDelete) con los textos de sus botones,
 * para acciones que no son borrar (p. ej. aceptar o rechazar una reclamación)
 */
export const confirmAction = (title: string, text: string, labels: { confirm: string, cancel: string }, onConfirm: () => void) => {
    MySwal.fire({
        title,
        text,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: labels.confirm,
        cancelButtonText: labels.cancel,
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) onConfirm();
    });
};

export const getName = async (max: number, omitId: number): Promise<Rutas[]> => {
  try {
    const response = await fetch('/backups/posts.json');
    if (!response.ok) throw new Error('Error al cargar JSON');
    
    const datos = await response.json();

    const titulosAleatorios: Rutas[] = datos
      .filter((p: PostBackup) => p.id !== omitId && p.publicado == true)
      .sort(() => Math.random() - 0.5)
      .slice(0, max)
      .map((p: PostBackup) => ({
          id: p.id,
          titulo:p.titulo
      }));

    return titulosAleatorios; 
  } catch (error) {
    console.error(error);
    return []; 
  }
};



export const getRoutePortada  = (categoria:string | undefined, cover:string |undefined): string => {
    return `/IMG/Portada/${cover}`
}

export const getRouteCard  = (categoria:string | undefined, card:string |undefined): string => {
    return `/IMG/Cards/${categoria}/${card}`
}


