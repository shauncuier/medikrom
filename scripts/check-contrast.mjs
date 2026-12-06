// Verifies WCAG contrast for design-token pairs in :root and .dark.
// Usage: node scripts/check-contrast.mjs [cssPath]
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const cssPath =
    process.argv[2] ??
    resolve(
        dirname(fileURLToPath(import.meta.url)),
        '../resources/css/app.css',
    );

const text = [
    'background/foreground',
    'card/card-foreground',
    'muted/muted-foreground',
    'background/muted-foreground',
    'primary/primary-foreground',
    'secondary/secondary-foreground',
    'accent/accent-foreground',
    'destructive/destructive-foreground',
    'success/success-foreground',
    'warning/warning-foreground',
    'info/info-foreground',
    'sidebar/sidebar-foreground',
];

const pairs = [
    ...text.map((p) => ({
        bg: p.split('/')[0],
        fg: p.split('/')[1],
        min: 4.5,
    })),
    ...['background', 'card'].flatMap((bg) =>
        ['primary', 'success', 'info', 'destructive-text', 'warning-text'].map(
            (fg) => ({ bg, fg, min: 4.5 }),
        ),
    ),
    { bg: 'background', fg: 'ring', min: 3 },
    { bg: 'background', fg: 'input', min: 0, report: true },
];

function block(css, selector) {
    const start = css.search(
        new RegExp(`(^|\\n)\\s*${selector.replace('.', '\\.')}\\s*\\{`),
    );
    if (start < 0)
        throw new Error(`Selector ${selector} not found in ${cssPath}`);
    const body = css.slice(css.indexOf('{', start) + 1);
    const vars = {};
    for (const m of body
        .slice(0, body.indexOf('}'))
        .matchAll(/--([\w-]+)\s*:\s*([^;]+);/g))
        vars[m[1]] = m[2].trim();
    return vars;
}

function toLuminance(value) {
    const m = value.match(
        /^oklch\(\s*([\d.]+)(%?)\s+([\d.]+)\s+([\d.]+)(?:deg)?\s*(?:\/\s*[\d.%]+)?\s*\)$/,
    );
    if (!m) throw new Error(`Unsupported colour: ${value}`);
    const L = parseFloat(m[1]) / (m[2] ? 100 : 1);
    const C = parseFloat(m[3]);
    const h = (parseFloat(m[4]) * Math.PI) / 180;
    const a = C * Math.cos(h);
    const b = C * Math.sin(h);
    const l = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3;
    const mm = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3;
    const s = (L - 0.0894841775 * a - 1.291485548 * b) ** 3;
    const rgb = [
        4.0767416621 * l - 3.3077115913 * mm + 0.2309699292 * s,
        -1.2684380046 * l + 2.6097574011 * mm - 0.3413193965 * s,
        -0.0041960863 * l - 0.7034186147 * mm + 1.707614701 * s,
    ].map((v) => Math.min(1, Math.max(0, v)));
    return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
}

const ratio = (a, b) => {
    const [hi, lo] = [toLuminance(a), toLuminance(b)].sort((x, y) => y - x);
    return (hi + 0.05) / (lo + 0.05);
};

const css = readFileSync(cssPath, 'utf8').replace(/\/\*[\s\S]*?\*\//g, '');
let failed = 0;

for (const [theme, selector] of [
    ['light', ':root'],
    ['dark', '.dark'],
]) {
    const vars = block(css, selector);
    console.log(`\n${theme}`);
    for (const { bg, fg, min, report } of pairs) {
        if (!vars[bg] || !vars[fg]) {
            console.log(`  FAIL  ${bg} / ${fg}: token missing`);
            failed++;
            continue;
        }
        const r = ratio(vars[bg], vars[fg]);
        const ok = report || r >= min;
        if (!ok) failed++;
        console.log(
            `  ${report ? 'info' : ok ? 'ok  ' : 'FAIL'}  ${bg.padEnd(11)} / ${fg.padEnd(22)} ${r.toFixed(2).padStart(5)}:1  (min ${report ? 'n/a' : min})`,
        );
    }
}

if (failed) {
    console.error(`\n${failed} contrast pair(s) failed`);
    process.exit(1);
}
console.log('\nAll contrast pairs pass');
