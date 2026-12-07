#!/usr/bin/env node
/**
 * MCP del glosario de MizumeBlog.
 *
 * Resuelve un término a su definición en .claude/glossary/:
 *   - por nombre del diccionario:  "Permiso Basico"
 *   - por referencia directa:       "glossary/permissions/permissions.basic"
 *   - por el campo `name` de la entrada, aunque no esté en el diccionario.
 *
 * Referencia = glossary/<archivo sin .yml>/<clave.anidada.dentro.del.yml>
 *
 * Los YAML se leen en cada llamada: editar el glosario no requiere reiniciar el servidor.
 * `node server.mjs --check` valida el diccionario y sale (no arranca el MCP).
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { McpServer } from '@modelcontextprotocol/sdk/server/mcp.js';
import { StdioServerTransport } from '@modelcontextprotocol/sdk/server/stdio.js';
import YAML from 'yaml';
import { z } from 'zod';

const CLAUDE_DIR = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
const GLOSSARY_DIR = path.join(CLAUDE_DIR, 'glossary');
const DICTIONARY_FILE = path.join(CLAUDE_DIR, 'dictionary.yml');

/** Minúsculas, sin tildes y con espacios colapsados: "Permiso  Básico" === "permiso basico". */
const normalize = (s) =>
    String(s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/\s+/g, ' ').trim();

const readYaml = (file) => {
    const raw = fs.readFileSync(file, 'utf8');
    return raw.trim() === '' ? null : YAML.parse(raw);
};

/** Todos los .yml/.yaml del glosario, también en subcarpetas. Clave: "permissions" o "sub/archivo". */
function loadGlossary() {
    const files = {};
    const walk = (dir) => {
        if (!fs.existsSync(dir)) return;
        for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
            const full = path.join(dir, entry.name);
            if (entry.isDirectory()) walk(full);
            else if (/\.ya?ml$/i.test(entry.name)) {
                const key = path.relative(GLOSSARY_DIR, full).split(path.sep).join('/').replace(/\.ya?ml$/i, '');
                files[key] = readYaml(full) ?? {};
            }
        }
    };
    walk(GLOSSARY_DIR);
    return files;
}

/** Una entrada es un objeto con `definition` o `name`. Devuelve [{ ref, file, keyPath, entry }]. */
function collectEntries(glossary) {
    const out = [];
    const visit = (file, node, keys) => {
        if (!node || typeof node !== 'object' || Array.isArray(node)) return;
        if (keys.length && ('definition' in node || 'name' in node)) {
            const keyPath = keys.join('.');
            out.push({ ref: `glossary/${file}/${keyPath}`, file, keyPath, entry: node });
        }
        for (const [k, v] of Object.entries(node)) visit(file, v, [...keys, k]);
    };
    for (const [file, data] of Object.entries(glossary)) visit(file, data, []);
    return out;
}

/** dictionary.yml: { "Nombre": "glossary/archivo/clave", ... } (también acepta una lista de refs como sinónimos). */
function loadDictionary() {
    if (!fs.existsSync(DICTIONARY_FILE)) return {};
    const data = readYaml(DICTIONARY_FILE) ?? {};
    const dict = {};
    for (const [name, ref] of Object.entries(data)) {
        if (typeof ref === 'string') dict[name] = ref.trim().replace(/^\/+/, '');
    }
    return dict;
}

function buildIndex() {
    const glossary = loadGlossary();
    const entries = collectEntries(glossary);
    const byRef = new Map(entries.map((e) => [normalize(e.ref), e]));
    const dictionary = loadDictionary();

    const byName = new Map();
    const broken = [];
    for (const [name, ref] of Object.entries(dictionary)) {
        const entry = byRef.get(normalize(ref.startsWith('glossary/') ? ref : `glossary/${ref}`));
        if (entry) byName.set(normalize(name), { name, entry, source: 'dictionary' });
        else broken.push({ name, ref });
    }
    // Respaldo: el `name` de cada entrada, para que lo nuevo del glosario funcione sin tocar el diccionario.
    for (const entry of entries) {
        if (entry.entry.name && !byName.has(normalize(entry.entry.name))) {
            byName.set(normalize(entry.entry.name), { name: entry.entry.name, entry, source: 'glossary' });
        }
    }
    return { entries, byRef, byName, dictionary, broken };
}

function resolve(index, term) {
    const t = normalize(term).replace(/^glosary\//, 'glossary/');
    const asRef = t.startsWith('glossary/') ? t : `glossary/${t}`;
    if (index.byRef.has(asRef)) return index.byRef.get(asRef);
    return index.byName.get(t)?.entry ?? null;
}

/** Nombres con los que se conoce una entrada (diccionario + `name`). */
function aliasesOf(index, entry) {
    const names = Object.entries(index.dictionary)
        .filter(([, ref]) => normalize(ref.startsWith('glossary/') ? ref : `glossary/${ref}`) === normalize(entry.ref))
        .map(([name]) => name);
    if (entry.entry.name && !names.some((n) => normalize(n) === normalize(entry.entry.name))) names.push(entry.entry.name);
    return names;
}

const LABELS = { name: 'Nombre', definition: 'Definición', permitted: 'Permitido', prohibited: 'Prohibido', permissions: 'Permisos', condition: 'Condición' };

function formatEntry(index, entry) {
    const lines = [`# ${entry.entry.name ?? entry.keyPath}`, `ref: ${entry.ref}`];
    const aliases = aliasesOf(index, entry);
    if (aliases.length) lines.push(`alias: ${aliases.join(' | ')}`);
    lines.push('');
    for (const [k, v] of Object.entries(entry.entry)) {
        if (k === 'name') continue;
        const value = typeof v === 'object' ? '\n' + YAML.stringify(v).trimEnd() : String(v).trim();
        lines.push(`**${LABELS[k] ?? k}:** ${value}`);
    }
    return lines.join('\n');
}

function search(index, query) {
    const q = normalize(query);
    const words = q.split(' ').filter(Boolean);
    return index.entries
        .map((e) => {
            const names = normalize([...aliasesOf(index, e), e.ref].join(' '));
            const text = normalize(Object.values(e.entry).map((v) => (typeof v === 'string' ? v : JSON.stringify(v))).join(' '));
            let score = 0;
            if (names.includes(q)) score += 10;
            for (const w of words) {
                if (names.includes(w)) score += 3;
                else if (text.includes(w)) score += 1;
            }
            return { e, score };
        })
        .filter((r) => r.score > 0)
        .sort((a, b) => b.score - a.score);
}

const text = (t) => ({ content: [{ type: 'text', text: t }] });

/* ---------- modo --check ---------- */
if (process.argv.includes('--check')) {
    const index = buildIndex();
    console.log(`Entradas en el glosario: ${index.entries.length}`);
    console.log(`Nombres en dictionary.yml: ${Object.keys(index.dictionary).length}`);
    for (const e of index.entries) {
        if (!aliasesOf(index, e).some((n) => n in index.dictionary)) console.log(`  sin entrada en el diccionario: ${e.ref}`);
    }
    for (const b of index.broken) console.log(`  ROTA: "${b.name}" -> ${b.ref}`);
    process.exit(index.broken.length ? 1 : 0);
}

/* ---------- servidor MCP ---------- */
const server = new McpServer({ name: 'mizume-glossary', version: '1.0.0' });

server.registerTool(
    'glossary_lookup',
    {
        title: 'Definición del glosario',
        description:
            'Devuelve la definición de un término del glosario de MizumeBlog (permisos, roles, tipos de entidad...). ' +
            'Acepta el nombre del diccionario ("Permiso Basico", sin importar tildes ni mayúsculas) o la referencia ' +
            '"glossary/<archivo>/<clave>" (p. ej. "glossary/permissions/permissions.basic"). ' +
            'Úsalo cuando la conversación o el código mencionen uno de estos conceptos del dominio.',
        inputSchema: { term: z.string().describe('Nombre o referencia del término') },
    },
    async ({ term }) => {
        const index = buildIndex();
        const entry = resolve(index, term);
        if (entry) return text(formatEntry(index, entry));
        const suggestions = search(index, term).slice(0, 5);
        return {
            isError: true,
            content: [
                {
                    type: 'text',
                    text:
                        `No existe "${term}" en el glosario.` +
                        (suggestions.length
                            ? `\nQuizá: ${suggestions.map(({ e }) => `${e.entry.name ?? e.keyPath} (${e.ref})`).join(', ')}`
                            : '\nUsa glossary_list para ver los términos disponibles.'),
                },
            ],
        };
    },
);

server.registerTool(
    'glossary_list',
    {
        title: 'Listar el glosario',
        description: 'Lista los términos del glosario con su referencia. Opcionalmente filtra por archivo (permissions, roles, entities...).',
        inputSchema: { category: z.string().optional().describe('Archivo del glosario, sin .yml') },
    },
    async ({ category }) => {
        const index = buildIndex();
        const entries = category ? index.entries.filter((e) => normalize(e.file) === normalize(category)) : index.entries;
        if (!entries.length) return text(`No hay términos${category ? ` en "${category}"` : ''}. Archivos: ${[...new Set(index.entries.map((e) => e.file))].join(', ')}`);
        const lines = entries.map((e) => `- ${aliasesOf(index, e).join(' | ') || e.keyPath} → ${e.ref}`);
        if (index.broken.length) lines.push('', 'Referencias rotas en dictionary.yml:', ...index.broken.map((b) => `- "${b.name}" → ${b.ref}`));
        return text(lines.join('\n'));
    },
);

server.registerTool(
    'glossary_search',
    {
        title: 'Buscar en el glosario',
        description: 'Busca términos del glosario por palabras en su nombre o en su definición (sin importar tildes). Devuelve las entradas completas.',
        inputSchema: {
            query: z.string().describe('Palabras a buscar, p. ej. "comentar pdf"'),
            limit: z.number().int().min(1).max(20).optional().describe('Máximo de resultados (5 por defecto)'),
        },
    },
    async ({ query, limit }) => {
        const index = buildIndex();
        const results = search(index, query).slice(0, limit ?? 5);
        if (!results.length) return text(`Sin resultados para "${query}".`);
        return text(results.map(({ e }) => formatEntry(index, e)).join('\n\n---\n\n'));
    },
);

await server.connect(new StdioServerTransport());
