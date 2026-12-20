/**
 * @fileoverview Servicio de mascota representantiva de la app 
 */

import { TURTLE, TurtleStatus } from "@/types/custom";
import { TURTLE_ICONS } from "@/constants/custom";

/** Imagen que se usa si la pedida no está en la lista. Si está pero se ha borrado el archivo, la envía el servidor (ruta «turtle») */
const SAFE = TURTLE_ICONS.find((p) => p.status === 'smile')!;

const find = (status: TurtleStatus) => TURTLE_ICONS.find((p) => p.status === status) ?? SAFE;

/** Subirla al cambiar o quitar una imagen: si no, el navegador sigue enseñando la que tenía guardada */
const VERSION = 2;

const url = (path: string) => `${path}?v=${VERSION}`;

/**
 * @constant Turtle Objeto mascota listo para poder usarse
 */
export const TurtleService: TURTLE = {
    name: 'Turtle',
    bullet: "🐢",
    logo: url(SAFE.path),
    onPath: (status) => url(find(status).path),
    onImage(status, style) {
        const { path, alt } = find(status);
        return `<img src='${url(path)}' alt='${alt}' class='${style}' />`;
    },
    onName: (status) => find(status).name,
    onObject(status) {
        const { name, alt } = find(status);
        return { name, alt };
    },
}
