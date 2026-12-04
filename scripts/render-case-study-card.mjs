#!/usr/bin/env node
/**
 * Re-render docs/screenshots/case-study-card.png.
 *
 * The card's three figures are read from the repository, so a run after the
 * suite grows or the demo catalog changes needs no image editing:
 *
 *   tests        README.md badge (`tests-<n>%20passing`)
 *   permissions  unique permission names in database/seeders/RolePermissionSeeder.php
 *   variants     unique SOD-* SKUs in database/seeders/DemoCatalogSeeder.php
 *
 * Any figure can be overridden, e.g. while a test run is still in flight:
 *
 *   npm run card -- --tests 492
 *   node scripts/render-case-study-card.mjs --out /tmp/card.png
 */

import { readFile, writeFile, mkdir } from 'node:fs/promises';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from '@playwright/test';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

// 1200×627 at 2× is the 2400×1254 PNG Dev.to and LinkedIn expect.
const WIDTH = 1200;
const HEIGHT = 627;
const SCALE = 2;

const args = parseArgs(process.argv.slice(2));

const counts = {
    tests: args.tests ?? (await readTestCount()),
    permissions: args.permissions ?? (await readPermissionCount()),
    variants: args.variants ?? (await readVariantCount()),
};

for (const [name, value] of Object.entries(counts)) {
    if (!Number.isInteger(value) || value < 1) {
        throw new Error(`Could not determine a ${name} count (got ${value}); pass --${name} <number>.`);
    }
}

const out = path.resolve(root, args.out ?? 'docs/screenshots/case-study-card.png');

await mkdir(path.dirname(out), { recursive: true });

const browser = await chromium.launch();
const page = await browser.newPage({
    viewport: { width: WIDTH, height: HEIGHT },
    deviceScaleFactor: SCALE,
});

await page.setContent(cardHtml(counts), { waitUntil: 'load' });
await page.evaluate(() => document.fonts.ready);
await page.waitForTimeout(150);

const png = await page.screenshot({ type: 'png', clip: { x: 0, y: 0, width: WIDTH, height: HEIGHT } });
await browser.close();

await writeFile(out, png);

// Playwright writes an 8-bit truecolour PNG; its IHDR carries the dimensions.
const width = png.readUInt32BE(16);
const height = png.readUInt32BE(20);

console.log(
    `Wrote ${path.relative(root, out)} — ${counts.tests} tests, ` +
    `${counts.permissions} permissions, ${counts.variants} variants ` +
    `(${width}×${height}, ${(png.length / 1024).toFixed(0)} KB)`,
);

function parseArgs(argv) {
    const parsed = {};

    for (let i = 0; i < argv.length; i++) {
        const arg = argv[i];
        const match = /^--(tests|permissions|variants|out)(?:=(.*))?$/.exec(arg);

        if (!match) {
            throw new Error(`Unknown argument: ${arg}`);
        }

        const [, key, inline] = match;
        const value = inline ?? argv[++i];

        if (value === undefined || value === '') {
            throw new Error(`--${key} needs a value`);
        }

        parsed[key] = key === 'out' ? value : Number(value);
    }

    return parsed;
}

async function readTestCount() {
    const readme = await readFile(path.join(root, 'README.md'), 'utf8');
    const match = /tests-(\d+)%20passing/.exec(readme);

    return match ? Number(match[1]) : NaN;
}

async function readPermissionCount() {
    const seeder = await readFile(path.join(root, 'database/seeders/RolePermissionSeeder.php'), 'utf8');
    const names = seeder.match(/'[a-z][a-z-]*\.[a-z][a-z-]*'/g) ?? [];

    return new Set(names.map((name) => name.slice(1, -1))).size;
}

async function readVariantCount() {
    const seeder = await readFile(path.join(root, 'database/seeders/DemoCatalogSeeder.php'), 'utf8');
    const skus = seeder.match(/SOD-[A-Z0-9-]+/g) ?? [];

    return new Set(skus).size;
}

// Images are inlined because setContent() gives the page an about:blank
// origin, where Chromium refuses to load file:// subresources.
function asset(relativePath) {
    const file = path.join(root, relativePath);
    const mime = path.extname(file) === '.png' ? 'image/png' : 'image/webp';

    return `data:${mime};base64,${readFileSync(file).toString('base64')}`;
}

function cardHtml({ tests, permissions, variants }) {
    return `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    html, body {
        width: ${WIDTH}px;
        height: ${HEIGHT}px;
        overflow: hidden;
    }

    body {
        font-family: "Segoe UI", "Selawik", system-ui, -apple-system, sans-serif;
        -webkit-font-smoothing: antialiased;
        color: #fff;
    }

    .card {
        position: relative;
        width: ${WIDTH}px;
        height: ${HEIGHT}px;
        background:
            radial-gradient(circle 470px at 0% 0%, #1f452c 0%, #10452c 64%, #01392c 100%);
        background-color: #01392c;
        overflow: hidden;
    }

    /* Grain, so the large flat areas match the original card's texture. */
    .card::after {
        content: "";
        position: absolute;
        inset: 0;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='3'/%3E%3C/filter%3E%3Crect width='160' height='160' filter='url(%23n)' opacity='0.55'/%3E%3C/svg%3E");
        opacity: 0.055;
        mix-blend-mode: overlay;
        pointer-events: none;
    }

    .pane {
        position: absolute;
        top: 0;
        bottom: 0;
        right: 0;
        width: ${WIDTH - 600}px;
        background: linear-gradient(160deg, #104536 0%, #0b3f31 45%, #00382b 100%);
    }

    .accent {
        position: absolute;
        left: 616px;
        top: 92px;
        width: 3px;
        height: 408px;
        background: linear-gradient(180deg, #b98d3e 0%, #d9b25c 55%, #c79c45 100%);
    }

    .window {
        position: absolute;
        left: 633px;
        top: 99px;
        width: ${WIDTH - 633 + 24}px;
        height: 408px;
        border-radius: 10px;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 22px 60px rgba(0, 0, 0, 0.28);
    }

    .window img {
        display: block;
        width: 659px;
        height: auto;
    }

    .copy {
        position: absolute;
        left: 64px;
        top: 102px;
        width: 520px;
    }

    .logo {
        display: block;
        height: 40px;
        width: auto;
    }

    .eyebrow {
        margin-top: 46.5px;
        font-size: 10.9px;
        font-weight: 600;
        letter-spacing: 4px;
        text-transform: uppercase;
        color: #c9a04c;
    }

    h1 {
        margin-top: 14px;
        font-size: 56px;
        line-height: 1.04;
        font-weight: 600;
        letter-spacing: -1.5px;
    }

    .subtitle {
        margin-top: 25px;
        width: 470px;
        font-size: 19px;
        line-height: 1.42;
        font-weight: 400;
        color: #bac8c3;
    }

    .rule {
        margin-top: 30.5px;
        width: 55px;
        height: 3px;
        background: #c9a04c;
    }

    .stats {
        margin-top: 21px;
        display: flex;
        align-items: baseline;
        gap: 27px;
    }

    .stat {
        display: flex;
        align-items: baseline;
        gap: 7px;
        white-space: nowrap;
    }

    .stat b {
        font-size: 18px;
        font-weight: 600;
        letter-spacing: -0.1px;
    }

    .stat span {
        font-size: 13px;
        font-weight: 400;
        color: #97aea9;
    }

    .footer {
        position: absolute;
        left: 64px;
        bottom: 47px;
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 11.5px;
        color: #8fa8a2;
    }

    .footer i {
        width: 5px;
        height: 5px;
        background: #c9a04c;
        transform: rotate(45deg);
    }

    .stack {
        position: absolute;
        right: 46px;
        bottom: 47px;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: 2.6px;
        text-transform: uppercase;
        color: #608179;
    }
</style>
</head>
<body>
    <div class="card">
        <div class="pane"></div>
        <div class="accent"></div>

        <div class="window">
            <img src="${asset('docs/screenshots/storefront-home.png')}" alt="">
        </div>

        <div class="copy">
            <img class="logo" src="${asset('public/images/logo-sodai-white.png')}" alt="Sodai">
            <p class="eyebrow">Case Study &middot; Laravel 13</p>
            <h1>Building Sodai</h1>
            <p class="subtitle">An e-commerce platform where the boring parts are the interesting ones.</p>
            <div class="rule"></div>
            <div class="stats">
                <div class="stat"><b>${tests}</b><span>tests</span></div>
                <div class="stat"><b>${permissions}</b><span>permissions</span></div>
                <div class="stat"><b>${variants}</b><span>variants</span></div>
            </div>
        </div>

        <div class="footer"><i></i>github.com/yenHunter/Sodai</div>
        <div class="stack">Laravel &middot; PHP 8.3</div>
    </div>
</body>
</html>`;
}
