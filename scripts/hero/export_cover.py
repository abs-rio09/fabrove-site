#!/usr/bin/env python3
"""Compose the hero artwork ("Orna & Beli") into one static, self-contained SVG.

Reads the live markup (fabrove-child/template-parts/hero-silk.html) so the export always matches the site,
and lays it out like the desktop hero: art on the right, calm space on the left.

usage: export_cover.py <hero-silk.html> <out.svg> [width height]   (default 1640x624, Facebook cover @2x)
"""
import re
import sys

src, out = sys.argv[1], sys.argv[2]
W, H = (int(sys.argv[3]), int(sys.argv[4])) if len(sys.argv) > 4 else (1640, 624)
html = open(src).read()


def block(cls):
    m = re.search(r'<svg class="%s"[^>]*>(.*?)</svg>' % re.escape(cls), html, re.S)
    return re.sub(r"<!--.*?-->", "", m.group(1), flags=re.S).strip()


# ribbons keep their drawn-in gold edge (no clip animation in a static file)
waves = [block("fr-silk__wave fr-silk__wave--%d" % i) for i in (1, 2, 3)]
waves[0] = re.sub(r'<clipPath id="frOrnaReveal">.*?</clipPath>', "", waves[0], flags=re.S).replace(' clip-path="url(#frOrnaReveal)"', "")
STITCH = 'fill="none" stroke="#39243F" stroke-opacity=".25" stroke-dasharray="5 7" stroke-linecap="round" vector-effect="non-scaling-stroke"'
waves = [w.replace('class="fr-orna__stitch"', STITCH).replace(' class="fr-orna__gold"', "") for w in waves]
motif = block("fr-silk__motif")

m = round(H * 560 / 760)                     # motif size relative to the 760 px desktop hero
# right side, but inside Facebook's mobile crop (the app shows roughly the middle 68% of the cover width)
mx, my = round(W * .84) - m - 10, (H - m) // 2
kantha = ("<pattern id='k' width='120' height='120' patternUnits='userSpaceOnUse'>"
          "<g fill='none' stroke='#39243F' stroke-width='1.3' stroke-linecap='round'>"
          "<path d='M0 60h120' stroke-dasharray='6 7'/><path d='M0 0l120 120M120 0L0 120' stroke-dasharray='2 10' stroke-opacity='.6'/>"
          + "".join("<g transform='translate(%d %d)'><circle r='2.6'/><path d='M0-5v-6M0 5v6M-5 0h-6M5 0h6'/></g>" % p for p in ((60, 30), (0, 90), (120, 90)))
          + "</g></pattern>")
sparks = [(.34, .18, 2.5), (.09, .30, 2.5), (.40, .62, 2.5), (.14, .76, 2.5), (.58, .12, 2), (.26, .48, 1.5), (.52, .86, 1.5)]  # (right, top, r) as in the CSS

svg = f'''<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="{W}" height="{H}" viewBox="0 0 {W} {H}">
<title>FabRove — Orna &amp; Beli</title>
<style>.m path,.m circle{{vector-effect:non-scaling-stroke}}</style>
<defs>
<linearGradient id="bg" x1="0" y1="0" x2="1" y2=".45"><stop offset="0" stop-color="#F7F3EF"/><stop offset=".3" stop-color="#F7F3EF"/><stop offset=".64" stop-color="#EED5DA"/><stop offset="1" stop-color="#CDB4D1"/></linearGradient>
<radialGradient id="oL"><stop offset="0" stop-color="#BE9EC6" stop-opacity=".75"/><stop offset="1" stop-color="#CDB4D1" stop-opacity="0"/></radialGradient>
<radialGradient id="oB"><stop offset="0" stop-color="#EABAC8" stop-opacity=".8"/><stop offset="1" stop-color="#EED5DA" stop-opacity="0"/></radialGradient>
<radialGradient id="oG"><stop offset="0" stop-color="#D2B07A" stop-opacity=".3"/><stop offset="1" stop-color="#D2B07A" stop-opacity="0"/></radialGradient>
<radialGradient id="sp"><stop offset=".35" stop-color="#D9B97F"/><stop offset="1" stop-color="#D2B07A" stop-opacity="0"/></radialGradient>
<linearGradient id="km" x1="0" y1="0" x2="1" y2=".18"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".45" stop-color="#fff"/></linearGradient>
<mask id="kmask"><rect width="{W}" height="{H}" fill="url(#km)"/></mask>
{kantha}
</defs>
<rect width="{W}" height="{H}" fill="url(#bg)"/>
<circle cx="{W - 200}" cy="120" r="320" fill="url(#oL)"/>
<circle cx="{round(W * .22 + 260)}" cy="{H - 40}" r="260" fill="url(#oB)"/>
<circle cx="{round(W * .82 - 190)}" cy="{round(H * .3 + 190)}" r="190" fill="url(#oG)"/>
<rect width="{W}" height="{H}" fill="url(#k)" opacity=".08" mask="url(#kmask)"/>
''' + "".join(f'<svg x="{-W * .1:.0f}" y="0" width="{W * 1.2:.0f}" height="{H}" viewBox="0 0 1600 800" preserveAspectRatio="none">{w}</svg>\n' for w in waves) + f'''<svg x="{mx}" y="{my}" width="{m}" height="{m}" viewBox="-300 -300 600 600" opacity=".85" class="m">{motif}</svg>
''' + "".join(f'<circle cx="{W * (1 - x):.0f}" cy="{H * y:.0f}" r="{r * 3.6:.1f}" fill="url(#sp)" opacity=".8"/>' for x, y, r in sparks) + "\n</svg>\n"

# <use href> -> also xlink:href for older SVG viewers
svg = re.sub(r'<use href="', '<use xlink:href="', svg)
open(out, "w").write(svg)
print(out, W, H, len(svg), "bytes")
