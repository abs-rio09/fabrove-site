#!/usr/bin/env python3
"""Build the FabRove "Stitch Seal" logo SVGs with text converted to paths.

The SVGs render identically everywhere (no font needed). Glyph outlines come
from Cormorant Garamond 600 / 600 italic (SIL OFL 1.1).

usage: build_logo.py <regular.woff2|ttf> <italic.woff2|ttf> <out_dir>
"""
import sys
from pathlib import Path

from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont

PLUM, PEARL, GOLD, GOLD_DEEP = "#39243F", "#F7F3EF", "#D2B07A", "#A8854F"


class Face:
    def __init__(self, path):
        self.font = TTFont(path)
        self.gs = self.font.getGlyphSet()
        self.cmap = self.font.getBestCmap()
        self.upm = self.font["head"].unitsPerEm

    def advance(self, ch, size):
        return self.font["hmtx"][self.cmap[ord(ch)]][0] * size / self.upm

    def path(self, ch, x, y, size):
        s = size / self.upm
        pen = SVGPathPen(self.gs, ntos=lambda v: f"{v:.2f}".rstrip("0").rstrip("."))
        self.gs[self.cmap[ord(ch)]].draw(TransformPen(pen, (s, 0, 0, -s, x, y)))
        return pen.getCommands()


def run(spans, cx, y, size, anchor="middle"):
    """spans: list of (text, face, fill, dx). Returns <path> elements laid out
    like an SVG <text> with text-anchor (dx applied before each span)."""
    total = sum(dx + sum(f.advance(c, size) for c in t) for t, f, _, dx in spans)
    x = cx - total / 2 if anchor == "middle" else cx
    out = []
    for text, face, fill, dx in spans:
        x += dx
        d = ""
        for ch in text:
            d += face.path(ch, x, y, size)
            x += face.advance(ch, size)
        out.append(f'<path fill="{fill}" d="{d}"/>')
    return "".join(out), total


def svg(view_w, view_h, body, title):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {view_w} {view_h}" '
            f'role="img" aria-label="{title}"><title>{title}</title>{body}</svg>\n')


def main(reg_path, ita_path, out):
    reg, ita = Face(reg_path), Face(ita_path)
    out = Path(out)
    out.mkdir(parents=True, exist_ok=True)

    # mark-dark.svg — spec geometry, <text> converted to paths
    fr, _ = run([("F", reg, PEARL, 0), ("R", ita, GOLD, -4)], 100, 127, 86)
    mark = (f'<circle cx="100" cy="100" r="94" fill="{PLUM}"/>'
            f'<circle cx="100" cy="100" r="88" fill="none" stroke="{GOLD}" stroke-width="2"/>'
            f'<circle cx="100" cy="100" r="79" fill="none" stroke="{GOLD}" stroke-width="1.4" '
            f'stroke-dasharray="3 5" stroke-linecap="round"/>{fr}'
            f'<path d="M64 146 C 86 157, 114 157, 136 146" stroke="{GOLD}" stroke-width="1.6" '
            f'fill="none" stroke-linecap="round"/>')
    (out / "mark-dark.svg").write_text(svg(200, 200, mark, "FabRove"))

    # favicon.svg
    fr, _ = run([("F", reg, PEARL, 0), ("R", ita, GOLD, -4)], 100, 132, 104)
    (out / "favicon.svg").write_text(
        svg(200, 200, f'<circle cx="100" cy="100" r="100" fill="{PLUM}"/>{fr}', "FabRove"))

    # wordmarks "Fab R ove" (italic R) — for OG image / brand kit. Height = 1 em box.
    size = 100
    asc = 92  # tight box: cap height ~62.5 + descender room
    for name, base, accent in (("wordmark.svg", PLUM, GOLD_DEEP), ("wordmark-light.svg", PEARL, GOLD)):
        body, w = run([("Fab", reg, base, 0), ("R", ita, accent, 0), ("ove", reg, base, 0)], 0, asc, size, anchor="start")
        (out / name).write_text(svg(round(w + 2), 112, body, "FabRove"))


if __name__ == "__main__":
    main(*sys.argv[1:4])
