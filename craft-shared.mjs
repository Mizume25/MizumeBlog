// Comun a craft.mjs y uncraft.mjs: normaliza el nombre y calcula las rutas de sus archivos.
// Para añadir un archivo nuevo a craft, añadelo aqui (uncraft lo borrara solo) y su plantilla en craft.mjs.

import path from 'node:path';
import { fileURLToPath } from 'node:url';

export const root = path.dirname(fileURLToPath(import.meta.url));
export const js = path.join(root, 'resources', 'js');

/**
 * "Tag List" / "tag_list" / "TagList" -> "tag-list". null si no es valido.
 * @param {string} input
 */
export function normalizeName(input) {
    const name = input
        .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
        .replace(/[\s_]+/g, '-')
        .toLowerCase()
        .replace(/[^a-z0-9-]/g, '')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');

    return /^[a-z][a-z0-9-]*$/.test(name) ? name : null;
}

/**
 * Lee el nombre de los argumentos o sale con error.
 * @param {string} script craft | uncraft (para el mensaje de uso)
 */
export function readName(script) {
    const input = process.argv.slice(2).join(' ').trim();

    if (!input) {
        console.error(`Falta el nombre. Uso: npm run ${script} <nombre>   (p. ej. npm run ${script} tag-list)`);
        process.exit(1);
    }

    const name = normalizeName(input);

    if (!name) {
        console.error(`Nombre no valido: "${input}". Usa letras, numeros y guiones, empezando por una letra.`);
        process.exit(1);
    }

    return name;
}

/**
 * Rutas de los archivos de un nombre (components, constants, form y types).
 * `module` es el import con alias (@/...), para buscar quien los usa.
 * @param {string} name
 */
export function craftPaths(name) {
    return {
        components: {
            file: path.join(js, 'core', 'desktop', `${name}-components.tsx`),
            module: `@/core/desktop/${name}-components`,
        },
        constants: {
            file: path.join(js, 'constants', `${name}-constants.ts`),
            module: `@/constants/${name}-constants`,
        },
        form: {
            file: path.join(js, 'core', 'forms', `${name}-form.tsx`),
            module: `@/core/forms/${name}-form`,
        },
        types: {
            file: path.join(js, 'types', 'custom', `${name}-types.ts`),
            module: `@/types/custom/${name}-types`,
        },
    };
}

/** Ruta relativa a la raiz, con / */
export const rel = (file) => path.relative(root, file).replace(/\\/g, '/');
