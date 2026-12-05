// Genera resources/css/dark.css: la versión oscura de cada clase de color que
// usan las vistas. Se ejecuta solo antes de `npm run build` y `npm run dev`
// (scripts "prebuild" y "predev" de package.json); también: node scripts/dark-css.mjs
//
// Idea: en modo oscuro, los tonos claros (fondos 50-400, bordes 50-400) pasan a
// su equivalente oscuro y los textos oscuros (500-950) a su equivalente claro.
// Los rellenos intensos (fondos 500-950: botones, cabecera) se quedan igual.
// Lo que esté dentro de un elemento con la clase `keep-light` no cambia (papel de
// las cartas, por ejemplo).
import { readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const SOURCES = ['resources/views', 'resources/js', 'app'];
const OUT = 'resources/css/dark.css';

const COLORS = ['slate', 'gray', 'zinc', 'neutral', 'stone', 'navy', 'turq', 'rose', 'pink', 'red', 'orange',
    'amber', 'yellow', 'lime', 'green', 'emerald', 'teal', 'cyan', 'sky', 'blue', 'indigo', 'violet', 'purple', 'fuchsia'];
const PROPS = {
    bg: 'background-color', text: 'color', border: 'border-color', ring: '--tw-ring-color',
    divide: 'border-color', from: '--tw-gradient-from', via: '--tw-gradient-via', to: '--tw-gradient-to',
    fill: 'fill', stroke: 'stroke', outline: 'outline-color', placeholder: 'color',
};
const TEXT = { 50: 50, 100: 100, 200: 200, 300: 300, 400: 400, 500: 400, 600: 400, 700: 300, 800: 200, 900: 100, 950: 50 };
const FILL = { 50: 950, 100: 900, 200: 800, 300: 700, 400: 600 };
const LINE = { 50: 900, 100: 800, 200: 800, 300: 700, 400: 600 };
const VARIANTS = {
    hover: (s) => `${s}:hover`, focus: (s) => `${s}:focus`, 'focus-visible': (s) => `${s}:focus-visible`,
    'focus-within': (s) => `${s}:focus-within`, active: (s) => `${s}:active`, disabled: (s) => `${s}:disabled`,
    'group-hover': (s) => `.group:hover ${s}`, placeholder: (s) => `${s}::placeholder`, file: (s) => `${s}::file-selector-button`,
};
const MEDIA = { sm: '40rem', md: '48rem', lg: '64rem', xl: '80rem' };

function files(dir) {
    return readdirSync(dir).flatMap((name) => {
        const path = join(dir, name);
        return statSync(path).isDirectory() ? files(path) : /\.(php|js)$/.test(name) ? [path] : [];
    });
}

const pattern = new RegExp(String.raw`(?<![\w-])((?:[a-z-]+:)*)(${Object.keys(PROPS).join('|')})-(white|${COLORS.join('|')})(?:-(\d{2,3}))?(?:\/(\d{1,3}))?(?![\w-])`, 'g');
const found = new Map();
for (const dir of SOURCES) {
    for (const file of files(join(root, dir))) {
        for (const m of readFileSync(file, 'utf8').matchAll(pattern)) {
            found.set(m[0], m);
        }
    }
}

const escape = (cls) => cls.replace(/[:/.[\]!#%]/g, (c) => '\\' + c);
const color = (name, shade, alpha) => {
    const base = name === 'white' ? 'var(--dark-surface)' : `var(--color-${name}-${shade})`;
    return alpha ? `color-mix(in oklab, ${base} ${alpha}%, transparent)` : base;
};

function darkValue(prop, name, shade, alpha) {
    if (name === 'white') {
        // Solo los fondos blancos (opacos o casi): los blancos translúcidos son brillos sobre fondos oscuros.
        if (!['bg', 'via'].includes(prop) || (alpha && Number(alpha) < 50)) return null;
        return color('white', null, alpha);
    }
    const n = Number(shade);
    if (!n) return null;
    if (prop === 'text' || prop === 'placeholder') return TEXT[n] !== n ? color(name, TEXT[n], alpha) : null;
    if (['bg', 'from', 'via', 'to'].includes(prop)) return FILL[n] ? color(name, FILL[n], alpha) : null;
    return LINE[n] ? color(name, LINE[n], alpha) : null;
}

const rules = { '': [] };
const gradientProp = { from: '--tw-gradient-from', via: '--tw-gradient-via', to: '--tw-gradient-to' };
for (const [cls, m] of [...found].sort(([a], [b]) => a.localeCompare(b))) {
    const [, prefix, prop, name, shade, alpha] = m;
    const value = darkValue(prop, name, shade, alpha);
    if (!value) continue;

    let selector = '.' + escape(cls);
    let media = '';
    let supported = true;
    for (const variant of prefix.split(':').filter(Boolean)) {
        if (MEDIA[variant]) media = MEDIA[variant];
        else if (VARIANTS[variant]) selector = VARIANTS[variant](selector);
        else supported = false;
    }
    if (!supported) continue;
    if (prop === 'divide') selector = `${selector} > :not(:last-child)`;

    const scoped = selector.includes('::')
        ? selector.replace('::', ':not(.keep-light, .keep-light *)::')
        : `${selector}:not(.keep-light, .keep-light *)`;
    const decl = gradientProp[prop] ? `${PROPS[prop]}: ${value};` : `${PROPS[prop]}: ${value};`;
    (rules[media] ??= []).push(`  html.dark ${scoped} { ${decl} }`);
}

let css = `/* Generado por scripts/dark-css.mjs: no lo edites a mano. ${found.size} clases revisadas. */\n@layer utilities {\n`;
css += rules[''].join('\n') + '\n';
for (const [media, list] of Object.entries(rules)) {
    if (media && list.length) css += `  @media (width >= ${media}) {\n  ${list.join('\n  ')}\n  }\n`;
}
css += '}\n';
writeFileSync(join(root, OUT), css);
console.log(`dark.css: ${Object.values(rules).flat().length} reglas a partir de ${found.size} clases.`);
