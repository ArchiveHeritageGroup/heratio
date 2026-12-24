#!/usr/bin/env python3
"""
heratio#1834: stamp a text watermark on every page of a PDF.

Usage: pdf_watermark.py <input.pdf> <output.pdf> <text>

Each page gets the text twice: large and pale across the middle, and small
and solid along the bottom edge, so a cropped page still carries it.
Uses PyMuPDF, the same library the redactor uses.
"""
import sys

import fitz  # PyMuPDF


def stamp(src, dst, text):
    doc = fitz.open(src)
    for page in doc:
        r = page.rect
        size = max(12, min(r.width, r.height) / 18)
        width = fitz.get_text_length(text, fontname="helv", fontsize=size)
        if width > r.width * 1.2:
            size = size * (r.width * 1.2) / width
            width = fitz.get_text_length(text, fontname="helv", fontsize=size)
        centre = fitz.Point(r.width / 2, r.height / 2)
        start = fitz.Point(centre.x - width / 2, centre.y + size / 3)
        page.insert_text(start, text, fontsize=size, fontname="helv",
                         color=(0.5, 0.5, 0.5), fill_opacity=0.3,
                         morph=(centre, fitz.Matrix(-30)), overlay=True)
        page.insert_text(fitz.Point(18, r.height - 12), text, fontsize=8,
                         fontname="helv", color=(0.2, 0.2, 0.2), overlay=True)
    doc.save(dst, garbage=3, deflate=True)
    doc.close()


if __name__ == "__main__":
    if len(sys.argv) != 4:
        sys.stderr.write("usage: pdf_watermark.py <in> <out> <text>\n")
        sys.exit(2)
    stamp(sys.argv[1], sys.argv[2], sys.argv[3])
