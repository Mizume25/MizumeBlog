/**
 * @fileoverview Textos de la copia de seguridad de la base de datos (pestaña admin del backoffice)
 */

export const BACKUP_CONSTANTS = {
    es: {
        title: "Copia de seguridad",
        text: "Un zip con la base de datos (.sql) y los archivos de storage/app: imágenes subidas, textos .md de los posts y su historial. Se hace sola cada noche y se guarda en storage/app/private/mizumeblog-backups; las antiguas se van borrando. También con php artisan backup:run.",
        create: "Crear copia de seguridad",
        creating: "Creando copia…",
        none: "Todavía no hay ninguna copia.",
        last: "Últimas copias",
    },
    en: {
        title: "Backup",
        text: "A zip with the database (.sql) and the files in storage/app: uploaded images, the posts' .md texts and their history. It runs every night and is stored in storage/app/private/mizumeblog-backups; old ones are removed over time. Also with php artisan backup:run.",
        create: "Create backup",
        creating: "Creating backup…",
        none: "There are no backups yet.",
        last: "Latest backups",
    },
}

export type BACKUP_TYPE = typeof BACKUP_CONSTANTS.es
