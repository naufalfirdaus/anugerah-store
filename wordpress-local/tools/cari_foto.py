#!/usr/bin/env python3
"""Cari kandidat foto CC0/domain publik dari Openverse untuk tiap SKU, lalu buat contact sheet untuk dipilih.
Pemakaian: python3 cari_foto.py <folder_kerja>"""
import json, os, sys, urllib.parse, urllib.request, io, time
from PIL import Image, ImageDraw

W = sys.argv[1]
os.makedirs(W, exist_ok=True)
UA = {"User-Agent": "toko-rohani-script/1.0"}
Q = {
 "ALK-001": "holy bible closed book", "ALK-002": "leather bible", "ALK-003": "small pocket bible",
 "ALK-004": "open bible reading", "ALK-005": "children reading bible", "ALK-006": "bible journaling pen notes",
 "BKU-001": "devotional book coffee morning", "BKU-002": "prayer book praying hands", "BKU-003": "hymn book hymnal",
 "BKU-004": "coloring book crayons child",
 "PRH-001": "cross necklace silver", "PRH-002": "cross ring jewelry", "PRH-003": "prayer bracelet beads",
 "PRH-004": "dove pendant necklace",
 "MRC-001": "white t-shirt", "MRC-002": "canvas tote bag", "MRC-003": "ceramic coffee mug",
 "MRC-004": "stainless steel tumbler", "MRC-005": "stickers sheet", "MRC-006": "notebook journal pen",
 "MRC-007": "greeting cards stack",
 "DKR-001": "wooden sign wall decor", "DKR-002": "wooden cross wall", "DKR-003": "desk calendar",
 "PKT-001": "gift box ribbon", "PKT-002": "gift box present", "PKT-003": "wedding gift box",
}
def get(url):
    for i in range(3):
        try:
            return urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=30).read()
        except Exception as e:
            err = e; time.sleep(1.5)
    raise err
res = {}
for sku, q in Q.items():
    url = "https://api.openverse.org/v1/images/?" + urllib.parse.urlencode({
        "q": q, "license": "cc0,pdm", "category": "photograph", "size": "large", "page_size": 6, "mature": "false"})
    try:
        data = json.loads(get(url))
    except Exception as e:
        print(sku, "gagal cari:", e); continue
    res[sku] = [{"id": r["id"], "url": r["url"], "w": r["width"], "h": r["height"], "lic": r["license"],
                 "src": r["source"], "page": r.get("foreign_landing_url"), "title": r.get("title")} for r in data["results"]]
    sheet = Image.new("RGB", (6 * 260, 230), "white"); d = ImageDraw.Draw(sheet)
    for i, r in enumerate(data["results"]):
        try:
            im = Image.open(io.BytesIO(get("https://api.openverse.org/v1/images/%s/thumb/" % r["id"]))).convert("RGB")
            im.thumbnail((250, 200)); sheet.paste(im, (i * 260 + 5, 25))
        except Exception:
            pass
        d.text((i * 260 + 8, 6), "%s #%d %dx%d" % (sku, i, r["width"], r["height"]), fill="black")
    sheet.save(os.path.join(W, sku + ".jpg"), quality=80)
    print(sku, len(res[sku]), "kandidat")
json.dump(res, open(os.path.join(W, "kandidat.json"), "w"), indent=1, ensure_ascii=False)
