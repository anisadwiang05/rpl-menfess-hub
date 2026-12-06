#!/usr/bin/env python3
"""Menggambar flow graph white box dari hasil/whitebox.json menjadi berkas PNG."""
import json
import math
import os

from PIL import Image, ImageDraw, ImageFont

DI = os.path.dirname(os.path.abspath(__file__))
SX, SY, R, TEPI, K = 150, 82, 21, 55, 2
huruf = '/System/Library/Fonts/Supplemental/Arial.ttf'
F = ImageFont.truetype(huruf, 19 * K)
KECIL = ImageFont.truetype(huruf, 14 * K)

data = json.load(open(os.path.join(DI, 'hasil', 'whitebox.json')))
for kode, g in data['fungsi'].items():
    simpul = {int(k): v for k, v in g['simpul'].items()} if isinstance(g['simpul'], dict) else {i + 1: v for i, v in enumerate(g['simpul'])}
    titik = [(s[0], s[1]) for s in simpul.values()]
    for e in g['sisi']:
        titik += [tuple(p) for p in (e[3] if len(e) > 3 else [])]
    minx, maxx = min(p[0] for p in titik), max(p[0] for p in titik)
    maxy = max(p[1] for p in titik)
    lebar = int((maxx - minx) * SX + 2 * TEPI)
    tinggi = int(maxy * SY + 2 * TEPI)
    img = Image.new('RGB', (lebar * K, tinggi * K), 'white')
    d = ImageDraw.Draw(img)
    xy = lambda p: ((TEPI + (p[0] - minx) * SX) * K, (TEPI + p[1] * SY) * K)
    keluar = {}
    for e in g['sisi']:
        keluar[e[0]] = keluar.get(e[0], 0) + 1
    label = []
    for e in g['sisi']:
        asal, tujuan, teks = e[0], e[1], e[2]
        pts = [xy(simpul[asal][:2])] + [xy(p) for p in (e[3] if len(e) > 3 else [])] + [xy(simpul[tujuan][:2])]

        def potong(a, b):
            jarak = math.dist(a, b) or 1
            return (a[0] + (b[0] - a[0]) * R * K / jarak, a[1] + (b[1] - a[1]) * R * K / jarak)

        pts[0] = potong(pts[0], pts[1])
        pts[-1] = potong(pts[-1], pts[-2])
        d.line(pts, fill='#333333', width=int(1.6 * K), joint='curve')
        (x0, y0), (x1, y1) = pts[-2], pts[-1]
        s = math.atan2(y1 - y0, x1 - x0)
        d.polygon([(x1, y1)] + [(x1 - 11 * K * math.cos(s + a), y1 - 11 * K * math.sin(s + a)) for a in (0.4, -0.4)], fill='#333333')
        if teks:
            a, b = pts[0], pts[1]
            jarak = math.dist(a, b) or 1
            t = min(22 * K, jarak / 2) / jarak
            label.append(((a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t), 'Y' if teks == 'Ya' else 'T'))
    for pos, teks in label:
        kotak = d.textbbox(pos, teks, font=KECIL, anchor='mm')
        d.rectangle([kotak[0] - 3, kotak[1] - 3, kotak[2] + 3, kotak[3] + 3], fill='white')
        d.text(pos, teks, font=KECIL, fill='#0b5cad', anchor='mm')
    for no, s in simpul.items():
        x, y = xy(s[:2])
        d.ellipse([x - R * K, y - R * K, x + R * K, y + R * K], fill='#ffe9a8' if keluar.get(no) == 2 else '#eef2f6', outline='#222222', width=int(1.8 * K))
        d.text((x, y), str(no), font=F, fill='black', anchor='mm')
    img.save(os.path.join(DI, 'hasil', f'graf-{kode}.png'))
    print(kode, img.size)
