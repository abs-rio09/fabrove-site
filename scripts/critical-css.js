// Critical CSS extractor for the FabRove homepage.
// For every theme stylesheet (<link id="HANDLE-css">) keep only the rules that match an element in the first
// screen (mobile 412x823 and desktop 1350x940), plus the @keyframes they use (never @font-face).
// Writes one file per handle: fabrove-child/assets/css/critical/<handle>.css
// Run through scripts/critical-css.sh (it sets NODE_PATH and redeploys).
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const PAGE = process.argv[2] || 'https://fabrove.com/';
const OUT = process.argv[3] || path.join(__dirname, '../fabrove-child/assets/css/critical');
const HANDLES = ['kadence-global', 'kadence-header', 'kadence-content', 'kadence-woocommerce', 'kadence-footer', 'fabrove-child'];
const VIEWPORTS = [
  { width: 412, height: 823, isMobile: true, hasTouch: true },
  { width: 1350, height: 940, isMobile: false, hasTouch: false },
];

// Runs in the page: returns { handle: { path: cssText } } for rules used above the fold.
function collect(handles) {
  const fold = window.innerHeight;
  const out = {};
  const W = window.innerWidth;
  const onScreen = (el) => {
    if (!el || el === document.documentElement || el === document.body || el.tagName === 'HEAD') return !!el;
    const r = el.getBoundingClientRect();
    return r.width > 0 && r.height > 0 && r.top < fold && r.bottom > 0 && r.left < W && r.right > 0;
  };
  const used = (sel) => {
    // Drop pseudo-classes/elements so ":hover", "::before" etc. still match their element (over-inclusion is fine).
    const s = sel.replace(/::?[a-zA-Z-]+(\((?:[^()]|\([^()]*\))*\))?/g, '').trim() || '*';
    let els;
    try { els = document.querySelectorAll(s); } catch (e) { return true; } // unknown syntax: keep
    for (let i = 0; i < els.length && i < 400; i++) {
      // An element counts if it, or its parent, is visible in the first screen. Keeping the parent case keeps
      // the rules that hide/position a drawer, modal or popup (so nothing flashes), but not its contents.
      if (onScreen(els[i]) || onScreen(els[i].parentElement)) return true;
    }
    return false;
  };
  const walk = (rules, prefix, acc) => {
    [...rules].forEach((rule, i) => {
      const key = prefix + i;
      if (rule instanceof CSSStyleRule) {
        if (rule.selectorText.split(',').some(used)) acc[key] = rule.cssText;
      } else if (rule instanceof CSSMediaRule || rule instanceof CSSSupportsRule) {
        const inner = {};
        walk(rule.cssRules, key + '.', inner);
        Object.assign(acc, inner);
        if (Object.keys(inner).length) acc[key] = (rule instanceof CSSMediaRule ? '@media ' + rule.conditionText : '@supports ' + rule.conditionText);
      } else if (rule instanceof CSSFontFaceRule) {
        // never inline @font-face: a second copy (inline + full CSS) makes fonts swap again → layout shift.
        // Theme fonts are declared once in assets/css/fonts.css (printed inline on every page).
      } else if (rule instanceof CSSKeyframesRule) {
        acc[key] = '@keyframes:' + rule.name + '\u0000' + rule.cssText;
      }
    });
  };
  for (const sheet of document.styleSheets) {
    const id = sheet.ownerNode && sheet.ownerNode.id;
    const h = id && id.replace(/-css$/, '');
    if (!h || !handles.includes(h)) continue;
    out[h] = {};
    walk(sheet.cssRules, '', out[h]);
  }
  return out;
}

(async () => {
  const browser = await chromium.launch();
  const merged = {};
  for (const vp of VIEWPORTS) {
    const ctx = await browser.newContext({ viewport: { width: vp.width, height: vp.height }, isMobile: vp.isMobile, hasTouch: vp.hasTouch });
    const page = await ctx.newPage();
    await page.goto(PAGE + (PAGE.includes('?') ? '&' : '?') + 'fr_critical=' + Date.now(), { waitUntil: 'load' }); // unique query string → bypasses Cloudflare + Cache Enabler, all CSS as normal <link>s
    await page.waitForTimeout(500);
    const res = await page.evaluate(collect, HANDLES);
    for (const h of Object.keys(res)) Object.assign((merged[h] = merged[h] || {}), res[h]);
    await ctx.close();
  }
  await browser.close();

  fs.mkdirSync(OUT, { recursive: true });
  const order = (a, b) => { const x = a.split('.').map(Number), y = b.split('.').map(Number); for (let i = 0; i < Math.max(x.length, y.length); i++) { if (x[i] === undefined) return -1; if (y[i] === undefined) return 1; if (x[i] !== y[i]) return x[i] - y[i]; } return 0; };
  let total = 0;
  for (const h of HANDLES) {
    const rules = merged[h];
    if (!rules) { console.log(`  ${h}: not on page (skipped)`); continue; }
    const keys = Object.keys(rules).sort(order);
    const kept = keys.map((k) => rules[k]).filter((t) => !t.startsWith('@keyframes:')).join('\n');
    let css = '';
    const top = keys.filter((k) => !k.includes('.'));
    for (const k of top) {
      const t = rules[k];
      if (t.startsWith('@keyframes:')) {
        const [name, text] = t.slice(11).split('\u0000');
        if (new RegExp('animation[^;{}]*\\b' + name.replace(/[-]/g, '\\-') + '\\b').test(kept)) css += text + '\n';
      } else if (t.startsWith('@media') || t.startsWith('@supports')) {
        const kids = keys.filter((c) => c.startsWith(k + '.') && c.split('.').length === 2).map((c) => rules[c]);
        if (kids.length) css += t + '{' + kids.join('') + '}\n';
      } else css += t + '\n';
    }
    css = css.replace(/\s*\n\s*/g, '').replace(/\s*([{};,>])\s*/g, '$1').replace(/;}/g, '}')
      .replace(/([{;][-a-zA-Z]+):\s+/g, '$1:') // "color: red" → "color:red" (only right after a property name)
      .replace(/\b0px\b/g, '0');
    // Theme-relative url(...) must stay valid once the CSS is inlined in the HTML document.
    const base = h === 'fabrove-child' ? '/wp-content/themes/fabrove-child/assets/css/' : '/wp-content/themes/kadence/assets/css/';
    css = css.replace(/url\((["']?)(?!data:|https?:|\/)([^"')]+)\1\)/g, (m, q, u) => `url(${q}${new URL(u, 'https://fabrove.com' + base).pathname}${q})`);
    fs.writeFileSync(path.join(OUT, h + '.css'), css);
    total += css.length;
    console.log(`  ${h}: ${keys.length} rules → ${(css.length / 1024).toFixed(1)} KB`);
  }
  console.log(`  total critical CSS: ${(total / 1024).toFixed(1)} KB`);
})();
