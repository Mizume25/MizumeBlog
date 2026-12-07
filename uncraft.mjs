// Lo contrario de craft: borra los archivos base de una vista (components, constants, form y types).
// Guardar en la raiz del proyecto (junto a package.json). Uso: npm run uncraft <nombre>
//
//   npm run uncraft tag-list
//     resources/js/core/desktop/tag-list-components.tsx
//     resources/js/constants/tag-list-constants.ts
//     resources/js/core/forms/tag-list-form.tsx
//     resources/js/types/custom/tag-list-types.ts
//
// Las rutas salen de craft-shared.mjs: todo lo que crea craft, uncraft lo puede borrar.
//
// Doble confirmacion antes de borrar:
//   1. Responder "s" a la pregunta.
//   2. Escribir el nombre exacto.
// Avisa si otros archivos de resources/js importan alguno de ellos (se romperian).

import fs from 'node:fs';
import path from 'node:path';
import readline from 'node:readline/promises';
import { craftPaths, js, readName, rel } from './craft-shared.mjs';

const name = readName('uncraft');

const targets = Object.values(craftPaths(name)).filter(({ file }) => fs.existsSync(file));

if (targets.length === 0) {
    console.log(`No hay ningun archivo de "${name}". No se borra nada.`);
    process.exit(0);
}

/** Archivos .ts/.tsx de resources/js */
function walk(dir) {
    return fs.readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
        const full = path.join(dir, entry.name);
        if (entry.isDirectory()) return entry.name === 'node_modules' ? [] : walk(full);
        return /\.(ts|tsx)$/.test(entry.name) ? [full] : [];
    });
}

// Quien importa estos archivos, sin contar los propios archivos que se borran
const own = new Set(targets.map(({ file }) => file));
const users = walk(js)
    .filter((file) => !own.has(file))
    .filter((file) => {
        const code = fs.readFileSync(file, 'utf8');
        return targets.some(({ module }) => code.includes(`"${module}"`) || code.includes(`'${module}'`));
    });

console.log(`Se van a BORRAR ${targets.length} archivo(s) de "${name}":`);
targets.forEach(({ file }) => console.log(`  - ${rel(file)}`));

if (users.length) {
    console.warn(`\nATENCION: ${users.length} archivo(s) los importan y dejaran de compilar:`);
    users.forEach((file) => console.warn(`  ! ${rel(file)}`));
}

const rl = readline.createInterface({ input: process.stdin, output: process.stdout });

// Se leen las respuestas línea a línea (no con rl.question): así no se pierde ninguna
// aunque lleguen juntas (entrada canalizada o pegada)
const lines = rl[Symbol.asyncIterator]();

const cancel = (reason = '') => {
    rl.close();
    console.log(`${reason}Cancelado. No se ha borrado nada.`);
    process.exit(1);
};

/** Muestra la pregunta y espera una línea. Ctrl+C o fin de entrada: cancela */
const ask = async (prompt) => {
    process.stdout.write(prompt);
    const { value, done } = await lines.next();
    if (done) cancel('\n');
    return value.trim();
};

rl.on('SIGINT', () => cancel('\n'));

// Confirmacion 1
const first = (await ask('\n¿Seguro que quieres borrarlos? (s/N) ')).toLowerCase();
if (!['s', 'si', 'sí'].includes(first)) cancel();

// Confirmacion 2
const second = await ask(`Para confirmar, escribe el nombre "${name}": `);
if (second !== name) cancel(`"${second}" no coincide con "${name}". `);

rl.close();

for (const { file } of targets) {
    fs.rmSync(file);
    console.log(`  borrado: ${rel(file)}`);
}

console.log(`\n${targets.length} archivo(s) borrados de "${name}".`);
