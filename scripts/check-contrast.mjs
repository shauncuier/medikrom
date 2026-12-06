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
    'sidebar-primary/sidebar-primary-foreground',
    'sidebar-accent/sidebar-accent-foreground',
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
    // Soft badge text on its own tint (alphas match components/ui/badge.tsx).
    ...['background', 'card'].flatMap((bg) =>
        [
            ['info', 'info'],
            ['success', 'success'],
            ['warning', 'warning-text'],
            ['destructive', 'destructive-text'],
        ].map(([tint, fg]) => ({
            bg,
            fg,
            tint,
            alpha: { light: 0.12, dark: 0.2 },
            min: 4.5,
        })),
    ),
    // Destructive menu item focus tint (components/ui/dropdown-menu.tsx).
    {
        bg: 'popover',
        fg: 'destructive-text',
        tint: 'destructive',
        alpha: { light: 0.1, dark: 0.2 },
        min: 4.5,
    },
    { bg: 'background', fg: 'ring', min: 3 },
    // WCAG 1.4.11: an input's boundary must reach 3:1 against what it sits on.
    { bg: 'background', fg: 'input', min: 3 },
    { bg: 'card', fg: 'input', min: 3 },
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

function toLinear(value) {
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
    return rgb;
}

const luminance = (rgb) => 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
const toLuminance = (value) => luminance(toLinear(value));
const encode = (v) =>
    v <= 0.0031308 ? 12.92 * v : 1.055 * v ** (1 / 2.4) - 0.055;
const decode = (v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4);

// Soft badges paint `bg-{token}/{alpha}` over the page. Browsers composite in gamma-encoded
// sRGB, so blend there, then return linear RGB for the luminance maths.
const blend = (tint, base, alpha) =>
    toLinear(base).map((b, i) =>
        decode(encode(toLinear(tint)[i]) * alpha + encode(b) * (1 - alpha)),
    );

const ratio = (a, b) => {
    const [hi, lo] = [a, b].sort((x, y) => y - x);
    return (hi + 0.05) / (lo + 0.05);
};

// Blank quoted strings first: a glob such as '../views/*.blade.php' would otherwise open a "comment".
const css = readFileSync(cssPath, 'utf8')
    .replace(/'[^'\n]*'|"[^"\n]*"/g, "''")
    .replace(/\/\*[\s\S]*?\*\//g, '');
let failed = 0;

for (const [theme, selector] of [
    ['light', ':root'],
    ['dark', '.dark'],
]) {
    const vars = block(css, selector);
    console.log(`\n${theme}`);
    for (const { bg, fg, min, report, tint, alpha } of pairs) {
        if (!vars[bg] || !vars[fg]) {
            console.log(`  FAIL  ${bg} / ${fg}: token missing`);
            failed++;
            continue;
        }
        if (tint && !vars[tint]) {
            console.log(`  FAIL  ${tint}: token missing`);
            failed++;
            continue;
        }
        const bgLum = tint
            ? luminance(blend(vars[tint], vars[bg], alpha[theme]))
            : toLuminance(vars[bg]);
        const r = ratio(bgLum, toLuminance(vars[fg]));
        const ok = report || r >= min;
        if (!ok) failed++;
        console.log(
            `  ${report ? 'info' : ok ? 'ok  ' : 'FAIL'}  ${(tint ? `${bg}+${tint}/${alpha[theme] * 100}` : bg).padEnd(11)} / ${fg.padEnd(22)} ${r.toFixed(2).padStart(5)}:1  (min ${report ? 'n/a' : min})`,
        );
    }
}

if (failed) {
    console.error(`\n${failed} contrast pair(s) failed`);
    process.exit(1);
}
console.log('\nAll contrast pairs pass');
