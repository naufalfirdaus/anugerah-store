#!/usr/bin/env python3
"""Cari kandidat foto domain publik / CC0 dari Wikimedia Commons untuk tiap SKU, buat contact sheet.
Pemakaian: python3 cari_commons.py <folder_kerja> [SKU ...]"""
import json, os, sys, urllib.parse, urllib.request, io, time, re
from PIL import Image, ImageDraw

W = sys.argv[1]; ONLY = sys.argv[2:]
os.makedirs(W, exist_ok=True)
UA = {"User-Agent": "toko-rohani-foto/1.0 (skrip lokal pencarian foto berlisensi terbuka)"}
Q = {
 "ALK-001": "Bible closed book cover", "ALK-002": "leather Bible", "ALK-003": "pocket New Testament",
 "ALK-004": "open Bible", "ALK-005": "children Bible", "ALK-006": "Bible notes pen",
 "BKU-001": "devotional book", "BKU-002": "prayer book", "BKU-003": "hymnal hymn book",
 "BKU-004": "coloring book crayons",
 "PRH-001": "cross pendant necklace", "PRH-002": "cross ring", "PRH-003": "prayer bracelet",
 "PRH-004": "dove pendant",
 "MRC-001": "t-shirt plain", "MRC-002": "tote bag", "MRC-003": "ceramic mug",
 "MRC-004": "tumbler stainless", "MRC-005": "stickers", "MRC-006": "notebook pen",
 "MRC-007": "greeting cards",
 "DKR-001": "wooden sign", "DKR-002": "wooden cross", "DKR-003": "desk calendar",
 "PKT-001": "gift box", "PKT-002": "gift present ribbon", "PKT-003": "wedding gift",
}
OK = re.compile(r"(cc0|cc[- ]?zero|public domain|pd[- ]|no restrictions)", re.I)
def get(url):
    err = None
    for i in range(3):
        try:
            return urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=40).read()
        except Exception as e:
            err = e; time.sleep(2)
    raise err
res = {}
for sku, q in Q.items():
    if ONLY and sku not in ONLY: continue
    params = {"action": "query", "format": "json", "generator": "search", "gsrnamespace": 6,
              "gsrsearch": q + " filetype:bitmap", "gsrlimit": 30, "prop": "imageinfo",
              "iiprop": "url|size|mime|extmetadata", "iiurlwidth": 1400}
    try:
        data = json.loads(get("https://commons.wikimedia.org/w/api.php?" + urllib.parse.urlencode(params)))
    except Exception as e:
        print(sku, "gagal:", e); continue
    cands = []
    for p in (data.get("query", {}).get("pages", {}) or {}).values():
        ii = (p.get("imageinfo") or [{}])[0]
        md = ii.get("extmetadata", {})
        lic = md.get("LicenseShortName", {}).get("value", "")
        if not OK.search(lic): continue
        if ii.get("mime") not in ("image/jpeg", "image/png"): continue
        if ii.get("width", 0) < 1400 or ii.get("height", 0) < 900: continue
        cands.append({"title": p["title"], "lic": lic, "w": ii["width"], "h": ii["height"],
                      "thumb": ii["thumburl"], "page": ii["descriptionurl"],
                      "artist": re.sub("<[^>]+>", "", md.get("Artist", {}).get("value", ""))[:80]})
    cands = cands[:6]; res[sku] = cands
    sheet = Image.new("RGB", (6 * 260, 230), "white"); d = ImageDraw.Draw(sheet)
    for i, c in enumerate(cands):
        try:
            im = Image.open(io.BytesIO(get(c["thumb"]))).convert("RGB"); im.thumbnail((250, 200)); sheet.paste(im, (i * 260 + 5, 25))
        except Exception: pass
        d.text((i * 260 + 8, 6), "%s #%d %dx%d %s" % (sku, i, c["w"], c["h"], c["lic"][:14]), fill="black")
    sheet.save(os.path.join(W, sku + ".jpg"), quality=80)
    print(sku, len(cands), "kandidat"); time.sleep(1)
old = {}
p = os.path.join(W, "commons.json")
if os.path.exists(p): old = json.load(open(p))
old.update(res); json.dump(old, open(p, "w"), indent=1, ensure_ascii=False)
