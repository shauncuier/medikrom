// Renders public/favicon.svg to public/apple-touch-icon.png and public/favicon.ico.
// Usage: node scripts/build-icons.mjs
import { writeFileSync } from 'node:fs';
import { chromium } from 'playwright';

const fill = '#0E6B64';
const mark = (stroke, inset = 0) => {
    const scale = 1 - inset * 2;
    const offset = 24 * inset * 2;

    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="100%" height="100%">
<rect width="48" height="48" ${inset ? '' : 'rx="12"'} fill="${fill}"/>
<g transform="translate(${offset} ${offset}) scale(${scale})"><path d="M8 26h8l4-10 5 17 4-12 3 5h8" fill="none" stroke="#fff" stroke-width="${stroke}" stroke-linecap="round" stroke-linejoin="round"/></g></svg>`;
};

const browser = await chromium.launch();
const page = await browser.newPage();

async function render(size, html) {
    await page.setViewportSize({ width: size, height: size });
    await page.setContent(
        `<body style="margin:0;background:transparent">${html}</body>`,
    );

    return page.screenshot({ omitBackground: true });
}

// Apple touch icon: full-bleed square (iOS rounds it) with ~12% safe padding.
const touch = await render(180, mark(4, 0.12));
writeFileSync('public/apple-touch-icon.png', touch);

// ICO: PNG-compressed images; stroke widens as the size shrinks.
const sizes = [
    [16, 6],
    [32, 4],
    [48, 3.5],
];
const images = [];
for (const [size, stroke] of sizes) {
    images.push(await render(size, mark(stroke)));
}
await browser.close();

const header = Buffer.alloc(6);
header.writeUInt16LE(1, 2);
header.writeUInt16LE(images.length, 4);
let offset = 6 + 16 * images.length;
const entries = images.map((png, i) => {
    const entry = Buffer.alloc(16);
    entry.writeUInt8(sizes[i][0], 0);
    entry.writeUInt8(sizes[i][0], 1);
    entry.writeUInt16LE(1, 4);
    entry.writeUInt16LE(32, 6);
    entry.writeUInt32LE(png.length, 8);
    entry.writeUInt32LE(offset, 12);
    offset += png.length;

    return entry;
});
writeFileSync(
    'public/favicon.ico',
    Buffer.concat([header, ...entries, ...images]),
);
