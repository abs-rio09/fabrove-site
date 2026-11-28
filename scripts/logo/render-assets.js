#!/usr/bin/env node
/*
 * Render the FabRove logo PNGs from the path-based SVGs (headless Chromium via Playwright).
 *
 *   node render-assets.js <logo-dir> <dm-sans.woff2> <out-dir>
 *
 * <logo-dir>  fabrove-child/assets/logo (mark-dark.svg, favicon.svg, wordmark-light.svg)
 * <dm-sans>   DM Sans latin woff2 (Kadence self-hosts it in wp-content/fonts/dm-sans/)
 * Writes: favicon-32.png, apple-touch-icon-180.png (opaque, iOS fills transparency with black),
 *         icon-192.png, icon-512.png, og-image-1200x630.png, profile-picture.png (800x800).
 */
const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');

const [logoDir, dmSans, outDir] = process.argv.slice(2).map((p) => path.resolve(p));
const PLUM = '#39243F';
const uri = (f) => 'data:image/svg+xml;base64,' + fs.readFileSync(path.join(logoDir, f)).toString('base64');
const font = 'data:font/woff2;base64,' + fs.readFileSync(dmSans).toString('base64');

const page = (w, h, bg, body) => `<!doctype html><html><head><style>
@font-face{font-family:"DM Sans";font-weight:100 1000;src:url(${font}) format("woff2")}
html,body{margin:0;width:${w}px;height:${h}px;background:${bg};overflow:hidden}
body{display:flex;flex-direction:column;align-items:center;justify-content:center}
img{display:block}
</style></head><body>${body}</body></html>`;

const jobs = [
	['favicon-32.png', 32, 32, 'transparent', `<img src="${uri('favicon.svg')}" width="32" height="32">`],
	['icon-192.png', 192, 192, 'transparent', `<img src="${uri('favicon.svg')}" width="192" height="192">`],
	['icon-512.png', 512, 512, 'transparent', `<img src="${uri('favicon.svg')}" width="512" height="512">`],
	['apple-touch-icon-180.png', 180, 180, PLUM, `<img src="${uri('favicon.svg')}" width="180" height="180">`],
	['profile-picture.png', 800, 800, PLUM, `<img src="${uri('mark-dark.svg')}" width="720" height="720">`],
	['og-image-1200x630.png', 1200, 630, PLUM,
		`<img src="${uri('mark-dark.svg')}" width="210" height="210">
		 <img src="${uri('wordmark-light.svg')}" style="height:84px;width:auto;margin-top:10px">
		 <p style="margin:22px 0 0;font:400 27px/1.2 'DM Sans',sans-serif;letter-spacing:.04em;color:#D8C8D9">Trendy &amp; comfortable women's wear</p>`],
];

(async () => {
	fs.mkdirSync(outDir, { recursive: true });
	const browser = await chromium.launch();
	for (const [name, w, h, bg, body] of jobs) {
		const p = await browser.newPage({ viewport: { width: w, height: h }, deviceScaleFactor: 1 });
		await p.setContent(page(w, h, bg, body), { waitUntil: 'load' });
		await p.evaluate(() => document.fonts.ready);
		await p.screenshot({ path: path.join(outDir, name), omitBackground: bg === 'transparent' });
		await p.close();
		console.log(name, `${w}x${h}`);
	}
	await browser.close();
})();
